<?php
declare(strict_types=1);

/**
 * Scheduling, dynamic time-slot generation, schedule/room validation,
 * transactional serial allocation (doctor_daily_counters), and status transitions.
 */

const ALLOWED_STATUS_TRANSITIONS = [
    'Waiting' => ['In Progress', 'Completed', 'Cancelled', 'No-Show'],
    'In Progress' => ['Completed', 'Cancelled', 'No-Show'],
    'Completed' => [],
    'Cancelled' => [],
    'No-Show' => ['Waiting'],
];

function validate_room_belongs_to_floor_dept(PDO $pdo, int $roomId, int $floorId, ?int $departmentId = null): array
{
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND floor_id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$roomId, $floorId]);
    $room = $stmt->fetch();
    if (!$room) {
        throw new RuntimeException('Selected consultation room does not belong to the specified floor.');
    }
    if ($departmentId !== null && (int) $room['department_id'] !== $departmentId) {
        throw new RuntimeException('Selected consultation room does not belong to the selected department.');
    }
    return $room;
}

function validate_doctor_schedule_no_overlap(
    PDO $pdo,
    int $doctorId,
    int $dayOfWeek,
    string $startTime,
    string $endTime,
    ?int $excludeScheduleId = null
): void {
    $start = date('H:i:s', strtotime($startTime));
    $end = date('H:i:s', strtotime($endTime));
    if (strtotime($end) <= strtotime($start)) {
        throw new RuntimeException('Schedule end time must be after start time.');
    }

    $sql = '
        SELECT ds.id, f.floor_number, ds.start_time, ds.end_time
        FROM doctor_schedules ds
        JOIN floors f ON f.id = ds.floor_id
        WHERE ds.doctor_id = ?
          AND ds.day_of_week = ?
          AND ds.is_active = 1
          AND ds.start_time < ?
          AND ds.end_time > ?
    ';
    $params = [$doctorId, $dayOfWeek, $end, $start];
    if ($excludeScheduleId !== null) {
        $sql .= ' AND ds.id <> ?';
        $params[] = $excludeScheduleId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $conflict = $stmt->fetch();
    if ($conflict) {
        throw new RuntimeException(
            "Schedule overlaps with existing Floor {$conflict['floor_number']} shift ("
            . format_time_12($conflict['start_time']) . ' - ' . format_time_12($conflict['end_time']) . ').'
        );
    }
}

function get_doctor_schedules_for_date(PDO $pdo, int $doctorId, string $date, ?int $floorId = null): array
{
    $dayOfWeek = (int) date('w', strtotime($date));
    $sql = '
        SELECT ds.*, f.floor_number, f.name AS floor_name, r.room_number, r.room_label
        FROM doctor_schedules ds
        JOIN floors f ON f.id = ds.floor_id
        JOIN rooms r ON r.id = ds.room_id
        WHERE ds.doctor_id = ?
          AND ds.day_of_week = ?
          AND ds.is_active = 1
    ';
    $params = [$doctorId, $dayOfWeek];
    if ($floorId !== null) {
        $sql .= ' AND ds.floor_id = ?';
        $params[] = $floorId;
    }
    $sql .= ' ORDER BY ds.start_time ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Generate real-time appointment slots from doctor_schedules, coordinated
 * with active (non-Cancelled) online & walk-in appointments.
 */
function generate_doctor_slots(PDO $pdo, int $doctorId, string $date, ?int $floorId = null): array
{
    $schedules = get_doctor_schedules_for_date($pdo, $doctorId, $date, $floorId);
    if (!$schedules) {
        return [];
    }

    $apptStmt = $pdo->prepare('
        SELECT a.id, a.floor_id, a.room_id, a.slot_time, a.serial_number, a.booking_source,
               a.visit_type, a.status, p.patient_code, p.full_name AS patient_name
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        WHERE a.doctor_id = ?
          AND a.appointment_date = ?
          AND a.status <> "Cancelled"
    ');
    $apptStmt->execute([$doctorId, $date]);
    $existingByTime = [];
    foreach ($apptStmt->fetchAll() as $row) {
        $key = substr((string) $row['slot_time'], 0, 5);
        $existingByTime[$key] = $row;
    }

    $slots = [];
    foreach ($schedules as $sched) {
        $startTs = strtotime($date . ' ' . $sched['start_time']);
        $endTs = strtotime($date . ' ' . $sched['end_time']);
        $stepSec = max(10, (int) $sched['slot_duration_minutes']) * 60;

        for ($ts = $startTs; $ts < $endTs; $ts += $stepSec) {
            $hhmm = date('H:i', $ts);
            $timeFull = date('H:i:s', $ts);
            $booked = $existingByTime[$hhmm] ?? null;

            $slots[] = [
                'schedule_id' => (int) $sched['id'],
                'floor_id' => (int) $sched['floor_id'],
                'floor_number' => (int) $sched['floor_number'],
                'floor_name' => $sched['floor_name'],
                'room_id' => (int) $sched['room_id'],
                'room_number' => $sched['room_number'],
                'slot_time' => $timeFull,
                'slot_hhmm' => $hhmm,
                'slot_label' => date('h:i A', $ts),
                'is_booked' => $booked !== null,
                'appointment' => $booked,
            ];
        }
    }

    return $slots;
}

/**
 * Book an Online or Walk-in appointment atomically:
 * - Locks doctor_daily_counters (FOR UPDATE) for unique cross-floor serials
 * - Checks doctor daily_capacity
 * - Enforces active slot uniqueness (both in app logic & DB active_slot_key)
 * - Creates the appointment AND a pending payment record atomically
 */
function book_appointment(PDO $pdo, array $data): array
{
    $patientId = (int) ($data['patient_id'] ?? 0);
    $doctorId = (int) ($data['doctor_id'] ?? 0);
    $floorId = (int) ($data['floor_id'] ?? 0);
    $appointmentDate = (string) ($data['appointment_date'] ?? date('Y-m-d'));
    $slotTimeRaw = (string) ($data['slot_time'] ?? '');
    $bookingSource = ($data['booking_source'] ?? 'Online') === 'Walk-in' ? 'Walk-in' : 'Online';
    $visitType = trim((string) ($data['visit_type'] ?? 'Consultation')) ?: 'Consultation';
    $reason = trim((string) ($data['reason'] ?? ''));
    $createdBy = isset($data['created_by']) ? (int) $data['created_by'] : null;

    if ($patientId <= 0 || $doctorId <= 0 || $floorId <= 0 || $slotTimeRaw === '') {
        throw new RuntimeException('Missing required appointment fields.');
    }

    $slotTime = date('H:i:s', strtotime($slotTimeRaw));
    $slotHhmm = substr($slotTime, 0, 5);

    $pdo->beginTransaction();
    try {
        $docStmt = $pdo->prepare('SELECT id, consultation_fee, daily_capacity FROM doctors WHERE id = ? FOR UPDATE');
        $docStmt->execute([$doctorId]);
        $doctorRow = $docLock = $docStmt->fetch();
        if (!$doctorRow) {
            throw new RuntimeException('Selected doctor was not found.');
        }

        // Check daily capacity across all floors
        $capStmt = $pdo->prepare('
            SELECT COUNT(*) FROM appointments
            WHERE doctor_id = ? AND appointment_date = ? AND status <> "Cancelled"
        ');
        $capStmt->execute([$doctorId, $appointmentDate]);
        if ((int) $capStmt->fetchColumn() >= (int) $doctorRow['daily_capacity']) {
            throw new RuntimeException('Doctor has reached daily appointment capacity for this date.');
        }

        // Validate slot against active schedule on this floor
        $slots = generate_doctor_slots($pdo, $doctorId, $appointmentDate, $floorId);
        $matchedSlot = null;
        foreach ($slots as $s) {
            if ($s['slot_hhmm'] === $slotHhmm) {
                $matchedSlot = $s;
                break;
            }
        }

        if (!$matchedSlot) {
            throw new RuntimeException('Selected time slot does not match the doctor\'s active floor schedule.');
        }
        if ($matchedSlot['is_booked']) {
            throw new RuntimeException('This time slot is already booked. Please choose another available slot.');
        }

        // Lock or initialize doctor_daily_counters row for (doctor_id, appointment_date)
        $pdo->prepare('
            INSERT INTO doctor_daily_counters (doctor_id, appointment_date, last_serial)
            VALUES (?, ?, 0)
            ON DUPLICATE KEY UPDATE doctor_id = doctor_id
        ')->execute([$doctorId, $appointmentDate]);

        $cntStmt = $pdo->prepare('
            SELECT last_serial FROM doctor_daily_counters
            WHERE doctor_id = ? AND appointment_date = ?
            FOR UPDATE
        ');
        $cntStmt->execute([$doctorId, $appointmentDate]);
        $nextSerial = (int) $cntStmt->fetchColumn() + 1;

        $pdo->prepare('
            UPDATE doctor_daily_counters SET last_serial = ?
            WHERE doctor_id = ? AND appointment_date = ?
        ')->execute([$nextSerial, $doctorId, $appointmentDate]);

        $checkedInAt = $bookingSource === 'Walk-in' ? date('Y-m-d H:i:s') : null;

        $ins = $pdo->prepare('
            INSERT INTO appointments (
                patient_id, doctor_id, floor_id, room_id, schedule_id,
                appointment_date, slot_time, serial_number, booking_source,
                visit_type, reason, status, checked_in_at, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Waiting", ?, ?)
        ');
        $ins->execute([
            $patientId,
            $doctorId,
            $floorId,
            $matchedSlot['room_id'],
            $matchedSlot['schedule_id'],
            $appointmentDate,
            $slotTime,
            $nextSerial,
            $bookingSource,
            $visitType,
            $reason !== '' ? $reason : $visitType,
            $checkedInAt,
            $createdBy,
        ]);
        $appointmentId = (int) $pdo->lastInsertId();

        // Atomically create pending payment record
        $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string) $appointmentId, 4, '0', STR_PAD_LEFT);
        $pdo->prepare('
            INSERT INTO payments (appointment_id, patient_id, amount, payment_method, payment_status, receipt_number)
            VALUES (?, ?, ?, ?, "Pending", ?)
        ')->execute([
            $appointmentId,
            $patientId,
            $doctorRow['consultation_fee'],
            $bookingSource === 'Online' ? 'Online' : 'Cash',
            $invoiceNo,
        ]);

        audit_log($pdo, $createdBy, 'BOOK_APPOINTMENT', 'appointments', $appointmentId, [
            'doctor_id' => $doctorId,
            'floor_id' => $floorId,
            'serial_number' => $nextSerial,
            'source' => $bookingSource,
            'date' => $appointmentDate,
            'slot' => $slotHhmm,
        ]);

        $pdo->commit();

        return [
            'appointment_id' => $appointmentId,
            'serial_number' => $nextSerial,
            'slot_time' => $slotTime,
            'slot_label' => $matchedSlot['slot_label'],
            'room_number' => $matchedSlot['room_number'],
            'floor_id' => $floorId,
            'consultation_fee' => (float) $doctorRow['consultation_fee'],
            'receipt_number' => $invoiceNo,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
    }
}

/**
 * Update appointment status with strict canonical status, transition, and scope validation.
 */
function update_appointment_status(
    PDO $pdo,
    int $appointmentId,
    string $newStatus,
    ?int $restrictFloorId = null,
    ?int $restrictDoctorId = null,
    ?int $actorUserId = null
): bool {
    if (!in_array($newStatus, allowed_appointment_statuses(), true)) {
        throw new RuntimeException('Unsupported appointment status.');
    }

    $stmt = $pdo->prepare('SELECT id, floor_id, doctor_id, status, checked_in_at FROM appointments WHERE id = ? LIMIT 1');
    $stmt->execute([$appointmentId]);
    $appt = $stmt->fetch();
    if (!$appt) {
        throw new RuntimeException('Appointment not found.');
    }

    if ($restrictFloorId !== null && (int) $appt['floor_id'] !== $restrictFloorId) {
        throw new RuntimeException('Floor isolation violation: appointment belongs to another floor.');
    }
    if ($restrictDoctorId !== null && (int) $appt['doctor_id'] !== $restrictDoctorId) {
        throw new RuntimeException('Access denied: appointment belongs to another doctor.');
    }

    $currentStatus = $appt['status'];
    if ($currentStatus === $newStatus) {
        return true;
    }

    $allowedNext = ALLOWED_STATUS_TRANSITIONS[$currentStatus] ?? [];
    if (!in_array($newStatus, $allowedNext, true)) {
        throw new RuntimeException("Invalid status transition from '{$currentStatus}' to '{$newStatus}'.");
    }

    $checkedInAt = $appt['checked_in_at'];
    if ($newStatus === 'In Progress' && !$checkedInAt) {
        $checkedInAt = date('Y-m-d H:i:s');
    }

    $upd = $pdo->prepare('UPDATE appointments SET status = ?, checked_in_at = ? WHERE id = ?');
    $ok = $upd->execute([$newStatus, $checkedInAt, $appointmentId]);

    audit_log($pdo, $actorUserId, 'STATUS_CHANGE', 'appointments', $appointmentId, [
        'from' => $currentStatus,
        'to' => $newStatus,
    ]);

    return $ok;
}
