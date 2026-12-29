-- MediCare+ Hospital Appointment System Seed Data
-- Demo Password for all accounts: password123

USE `medicare_hospital`;

INSERT INTO `hospital_settings` (`setting_key`, `setting_value`) VALUES
('hospital_name', 'MediCare+ Hospital'),
('hospital_tagline', 'Better Care. Healthier Tomorrow.'),
('default_slot_minutes', '20'),
('clinic_open_time', '09:00'),
('clinic_close_time', '17:00'),
('support_phone', '+880-1700-000100'),
('support_email', 'support@medicareplus.local');

INSERT INTO `floors` (`id`, `floor_number`, `name`, `description`) VALUES
(1, 1, 'Floor 1 — Outpatient & General Care', 'Walk-in Triage, General Medicine, Orthopedics & Morning Specialty OPD'),
(2, 2, 'Floor 2 — Cardiac & Neuro Center', 'Cardiology, Neurology, ECG & Afternoon Specialty Clinics'),
(3, 3, 'Floor 3 — Pediatrics & Diagnostics', 'Pediatrics, Child Wellness & Follow-up Clinics');

INSERT INTO `departments` (`id`, `name`, `floor_id`, `color_hex`, `description`) VALUES
(1, 'Cardiology', 2, '#4A90E2', 'Heart, hypertension, ECG and cardiovascular consultations'),
(2, 'Neurology', 2, '#FFC107', 'Neurological evaluation, migraine and nerve care'),
(3, 'Pediatrics', 3, '#28A745', 'Infant, child and adolescent healthcare'),
(4, 'General Medicine', 1, '#534AB7', 'Primary care, general checkups and internal medicine'),
(5, 'Orthopedics', 1, '#1D9E75', 'Bone, joint, sports injury and musculoskeletal care');

INSERT INTO `rooms` (`id`, `floor_id`, `department_id`, `room_number`, `room_label`) VALUES
(1, 1, 4, 'Room 101', 'OPD Suite A'),
(2, 1, 4, 'Room 102', 'General Clinic B'),
(3, 1, 5, 'Room 103', 'Ortho & Triage'),
(4, 2, 1, 'Room 201', 'Cardiac Suite 1'),
(5, 2, 2, 'Room 202', 'Neuro Suite 1'),
(6, 2, 1, 'Room 203', 'Cardiac & ECG Room'),
(7, 3, 3, 'Room 301', 'Pediatrics Suite 1'),
(8, 3, 4, 'Room 302', 'Family Follow-up'),
(9, 3, 2, 'Room 303', 'Pediatric Neuro');

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `phone`, `assigned_floor_id`, `avatar_initials`) VALUES
(1, 'Admin User', 'admin@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'admin', '01711-000001', NULL, 'AU'),
(2, 'Sara Ahmed', 'reception1@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'receptionist', '01711-000101', 1, 'SA'),
(3, 'Tanvir Rahman', 'reception2@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'receptionist', '01711-000102', 2, 'TR'),
(4, 'Nadia Karim', 'reception3@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'receptionist', '01711-000103', 3, 'NK'),
(5, 'Dr. Ahmed Rahman', 'doctor@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'doctor', '01711-000201', NULL, 'AR'),
(6, 'Dr. Fatima Akter', 'fatima@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'doctor', '01711-000202', NULL, 'FA'),
(7, 'Dr. Hasan Mahmud', 'hasan@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'doctor', '01711-000203', NULL, 'HM'),
(8, 'Dr. Sadia Khan', 'sadia@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'doctor', '01711-000204', NULL, 'SK'),
(9, 'Dr. Imran Hossain', 'imran@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'doctor', '01711-000205', NULL, 'IH'),
(10, 'Ayesha Rahman', 'patient@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000301', NULL, 'AY'),
(11, 'Rafiq Hasan', 'rafiq@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000302', NULL, 'RH'),
(12, 'Fatima Akter', 'fatimap@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000303', NULL, 'FB'),
(13, 'Nusrat Jahan', 'nusratj@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000304', NULL, 'NJ'),
(14, 'Mehedi Hasan', 'mehedi@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000305', NULL, 'MH'),
(15, 'Tariq Islam', 'tariq@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000306', NULL, 'TI'),
(16, 'Tanvir Ahmed', 'tanvira@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000307', NULL, 'TA'),
(17, 'Jannatul Ferdoos', 'jannatul@medicare.local', '$2y$10$gIBmBsN11z1Hr9qVHWfLwuva8q3DN757c7Z3sFx/XSgSQNo4XO8MG', 'patient', '01711-000308', NULL, 'JF');

INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `qualification`, `consultation_fee`, `daily_capacity`, `availability_status`, `bio`) VALUES
(1, 5, 1, 'Senior Cardiologist', 'MBBS, MD (Cardiology)', 60.00, 24, 'Available', 'Specialist in preventive cardiology, ECG interpretation, and hypertension management.'),
(2, 6, 4, 'General Physician', 'MBBS, FCPS (Medicine)', 45.00, 24, 'In Visit', 'Primary care physician focusing on chronic disease management and family medicine.'),
(3, 7, 2, 'Consultant Neurologist', 'MBBS, MD (Neurology)', 65.00, 18, 'Available', 'Treats headache disorders, neuropathy, and stroke follow-up care.'),
(4, 8, 3, 'Consultant Pediatrician', 'MBBS, DCH, FCPS', 50.00, 20, 'Available', 'Pediatric immunization, growth monitoring, and acute childhood illness care.'),
(5, 9, 5, 'Orthopedic Surgeon', 'MBBS, MS (Ortho)', 55.00, 16, 'On Break', 'Joint care, fracture follow-up, and musculoskeletal rehabilitation.');

-- Includes 8 portal patients + 1 walk-in patient without user_id sharing Ayesha Rahman's phone number
INSERT INTO `patients` (`id`, `user_id`, `patient_code`, `full_name`, `phone`, `date_of_birth`, `gender`, `blood_group`, `address`, `emergency_contact`, `health_score`) VALUES
(1, 10, 'PT-2026-0472', 'Ayesha Rahman', '01711-000301', '1997-04-12', 'Female', 'B+', 'House 14, Dhanmondi, Dhaka', 'Karim Rahman (01711-998801)', 92),
(2, 11, 'PT-2026-0473', 'Rafiq Hasan', '01711-000302', '1988-09-23', 'Male', 'O+', 'Banani Road 11, Dhaka', 'Salma Hasan (01711-998802)', 85),
(3, 12, 'PT-2026-0474', 'Fatima Akter', '01711-000303', '1993-01-19', 'Female', 'A+', 'Uttara Sector 7, Dhaka', 'Kamal Akter (01711-998803)', 89),
(4, 13, 'PT-2026-0475', 'Nusrat Jahan', '01711-000304', '1999-11-05', 'Female', 'AB+', 'Mirpur 10, Dhaka', 'Rashed Jahan (01711-998804)', 87),
(5, 14, 'PT-2026-0476', 'Mehedi Hasan', '01711-000305', '1984-06-30', 'Male', 'O-', 'Gulshan 2, Dhaka', 'Nargis Hasan (01711-998805)', 81),
(6, 15, 'PT-2026-0477', 'Tariq Islam', '01711-000306', '1991-03-14', 'Male', 'B-', 'Mohammadpur, Dhaka', 'Farhana Islam (01711-998806)', 84),
(7, 16, 'PT-2026-0478', 'Tanvir Ahmed', '01711-000307', '1995-07-22', 'Male', 'A-', 'Bashundhara R/A, Dhaka', 'Reza Ahmed (01711-998807)', 90),
(8, 17, 'PT-2026-0479', 'Jannatul Ferdoos', '01711-000308', '2001-12-08', 'Female', 'O+', 'Motijheel, Dhaka', 'Shirin Ferdoos (01711-998808)', 94),
(9, NULL, 'PT-2026-0480', 'Zara Rahman (Walk-in)', '01711-000301', '2019-08-14', 'Female', 'B+', 'House 14, Dhanmondi, Dhaka', 'Ayesha Rahman (01711-000301)', 91);

-- Non-overlapping multi-floor schedules across days 0..6
INSERT INTO `doctor_schedules` (`doctor_id`, `floor_id`, `room_id`, `day_of_week`, `start_time`, `end_time`, `slot_duration_minutes`) VALUES
(1, 1, 1, 0, '09:00:00', '12:00:00', 20), (1, 2, 4, 0, '13:00:00', '16:00:00', 20),
(1, 1, 1, 1, '09:00:00', '12:00:00', 20), (1, 2, 4, 1, '13:00:00', '16:00:00', 20),
(1, 1, 1, 2, '09:00:00', '12:00:00', 20), (1, 2, 4, 2, '13:00:00', '16:00:00', 20),
(1, 1, 1, 3, '09:00:00', '12:00:00', 20), (1, 2, 4, 3, '13:00:00', '16:00:00', 20),
(1, 1, 1, 4, '09:00:00', '12:00:00', 20), (1, 2, 4, 4, '13:00:00', '16:00:00', 20),
(1, 1, 1, 5, '09:00:00', '12:00:00', 20), (1, 2, 4, 5, '13:00:00', '16:00:00', 20),
(1, 1, 1, 6, '09:00:00', '12:00:00', 20), (1, 2, 4, 6, '13:00:00', '16:00:00', 20),

(2, 1, 2, 0, '09:00:00', '13:00:00', 20), (2, 3, 8, 0, '14:00:00', '16:00:00', 20),
(2, 1, 2, 1, '09:00:00', '13:00:00', 20), (2, 3, 8, 1, '14:00:00', '16:00:00', 20),
(2, 1, 2, 2, '09:00:00', '13:00:00', 20), (2, 3, 8, 2, '14:00:00', '16:00:00', 20),
(2, 1, 2, 3, '09:00:00', '13:00:00', 20), (2, 3, 8, 3, '14:00:00', '16:00:00', 20),
(2, 1, 2, 4, '09:00:00', '13:00:00', 20), (2, 3, 8, 4, '14:00:00', '16:00:00', 20),
(2, 1, 2, 5, '09:00:00', '13:00:00', 20), (2, 3, 8, 5, '14:00:00', '16:00:00', 20),
(2, 1, 2, 6, '09:00:00', '13:00:00', 20), (2, 3, 8, 6, '14:00:00', '16:00:00', 20),

(3, 2, 5, 0, '09:00:00', '12:00:00', 30), (3, 3, 9, 0, '13:00:00', '16:00:00', 30),
(3, 2, 5, 1, '09:00:00', '12:00:00', 30), (3, 3, 9, 1, '13:00:00', '16:00:00', 30),
(3, 2, 5, 2, '09:00:00', '12:00:00', 30), (3, 3, 9, 2, '13:00:00', '16:00:00', 30),
(3, 2, 5, 3, '09:00:00', '12:00:00', 30), (3, 3, 9, 3, '13:00:00', '16:00:00', 30),
(3, 2, 5, 4, '09:00:00', '12:00:00', 30), (3, 3, 9, 4, '13:00:00', '16:00:00', 30),
(3, 2, 5, 5, '09:00:00', '12:00:00', 30), (3, 3, 9, 5, '13:00:00', '16:00:00', 30),
(3, 2, 5, 6, '09:00:00', '12:00:00', 30), (3, 3, 9, 6, '13:00:00', '16:00:00', 30),

(4, 3, 7, 0, '09:00:00', '13:00:00', 20),
(4, 3, 7, 1, '09:00:00', '13:00:00', 20),
(4, 3, 7, 2, '09:00:00', '13:00:00', 20),
(4, 3, 7, 3, '09:00:00', '13:00:00', 20),
(4, 3, 7, 4, '09:00:00', '13:00:00', 20),
(4, 3, 7, 5, '09:00:00', '13:00:00', 20),
(4, 3, 7, 6, '09:00:00', '13:00:00', 20),

(5, 1, 3, 0, '10:00:00', '14:00:00', 30), (5, 2, 6, 0, '15:00:00', '17:00:00', 30),
(5, 1, 3, 1, '10:00:00', '14:00:00', 30), (5, 2, 6, 1, '15:00:00', '17:00:00', 30),
(5, 1, 3, 2, '10:00:00', '14:00:00', 30), (5, 2, 6, 2, '15:00:00', '17:00:00', 30),
(5, 1, 3, 3, '10:00:00', '14:00:00', 30), (5, 2, 6, 3, '15:00:00', '17:00:00', 30),
(5, 1, 3, 4, '10:00:00', '14:00:00', 30), (5, 2, 6, 4, '15:00:00', '17:00:00', 30),
(5, 1, 3, 5, '10:00:00', '14:00:00', 30), (5, 2, 6, 5, '15:00:00', '17:00:00', 30),
(5, 1, 3, 6, '10:00:00', '14:00:00', 30), (5, 2, 6, 6, '15:00:00', '17:00:00', 30);

INSERT INTO `appointments` (`id`, `patient_id`, `doctor_id`, `floor_id`, `room_id`, `appointment_date`, `slot_time`, `serial_number`, `booking_source`, `visit_type`, `reason`, `status`, `checked_in_at`, `created_by`) VALUES
(1, 1, 1, 1, 1, CURDATE(), '09:00:00', 1, 'Online', 'Consultation', 'Blood pressure & cardiac checkup', 'In Progress', NOW(), 10),
(2, 2, 1, 1, 1, CURDATE(), '09:20:00', 2, 'Walk-in', 'Follow-up', 'Routine cardiac follow-up', 'Waiting', NOW(), 2),
(3, 4, 1, 1, 1, CURDATE(), '09:40:00', 3, 'Online', 'Consultation', 'Chest tightness evaluation', 'Waiting', NULL, 13),
(4, 5, 1, 2, 4, CURDATE(), '13:00:00', 4, 'Online', 'ECG Report', 'ECG report review', 'Waiting', NULL, 14),
(5, 6, 1, 2, 4, CURDATE(), '14:00:00', 5, 'Walk-in', 'Follow-up', 'Medication adjustment', 'Waiting', NOW(), 3),

(6, 3, 2, 1, 2, CURDATE(), '09:00:00', 1, 'Online', 'General Checkup', 'Seasonal fever & fatigue', 'Completed', NOW(), 12),
(7, 7, 2, 1, 2, CURDATE(), '09:20:00', 2, 'Walk-in', 'Consultation', 'Migraine & dizziness', 'Waiting', NOW(), 2),
(8, 8, 2, 3, 8, CURDATE(), '14:00:00', 3, 'Online', 'Follow-up', 'Thyroid lab follow-up', 'Waiting', NULL, 17),

(9, 2, 3, 2, 5, CURDATE(), '09:00:00', 1, 'Online', 'Consultation', 'Recurring tension headache', 'Completed', NOW(), 11),
(10, 5, 3, 2, 5, CURDATE(), '10:00:00', 2, 'Walk-in', 'Follow-up', 'Nerve conduction follow-up', 'In Progress', NOW(), 3),

(11, 9, 4, 3, 7, CURDATE(), '09:20:00', 1, 'Walk-in', 'General Checkup', 'Pediatric wellness check (Zara)', 'Waiting', NOW(), 4),
(12, 4, 4, 3, 7, CURDATE(), '10:00:00', 2, 'Walk-in', 'Consultation', 'Allergy rash consultation', 'Waiting', NOW(), 4),

(13, 6, 5, 1, 3, CURDATE(), '10:00:00', 1, 'Online', 'Consultation', 'Knee pain assessment', 'Completed', NOW(), 15),

(14, 1, 2, 2, 6, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', 1, 'Online', 'General Checkup', 'Routine physical & lab review', 'Waiting', NULL, 10),
(15, 2, 1, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 1, 'Online', 'Follow-up', 'Lipid profile review', 'Waiting', NULL, 11),
(16, 4, 1, 2, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '13:20:00', 1, 'Online', 'Consultation', 'Palpitations check', 'Waiting', NULL, 13),
(17, 7, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:40:00', 1, 'Online', 'Follow-up', 'Post-medication check', 'Completed', NOW(), 16),
(18, 8, 1, 2, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '14:00:00', 1, 'Walk-in', 'General Checkup', 'Annual cardiac screening', 'Completed', NOW(), 3),

(19, 1, 1, 2, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY), '13:00:00', 1, 'Online', 'Consultation', 'Cardiac screening', 'Completed', NOW(), 10),
(20, 1, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 32 DAY), '10:00:00', 1, 'Online', 'General Checkup', 'Annual physical exam', 'Completed', NOW(), 10),
(21, 1, 3, 2, 5, DATE_SUB(CURDATE(), INTERVAL 70 DAY), '09:30:00', 1, 'Online', 'Consultation', 'Headache evaluation', 'Cancelled', NULL, 10),
(22, 3, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 100 DAY), '09:00:00', 1, 'Online', 'Consultation', 'Routine check', 'Completed', NOW(), 12),
(23, 5, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 135 DAY), '11:00:00', 1, 'Walk-in', 'Follow-up', 'BP review', 'Completed', NOW(), 2),
(24, 6, 4, 3, 7, DATE_SUB(CURDATE(), INTERVAL 165 DAY), '09:40:00', 1, 'Online', 'General Checkup', 'Immunization consult', 'Completed', NOW(), 15),
(25, 2, 5, 1, 3, DATE_SUB(CURDATE(), INTERVAL 200 DAY), '10:30:00', 1, 'Online', 'Consultation', 'Shoulder pain', 'No-Show', NULL, 11);

-- Synchronize doctor_daily_counters with seeded appointments
INSERT INTO `doctor_daily_counters` (`doctor_id`, `appointment_date`, `last_serial`)
SELECT `doctor_id`, `appointment_date`, MAX(`serial_number`)
FROM `appointments`
GROUP BY `doctor_id`, `appointment_date`;

INSERT INTO `medical_records` (`id`, `patient_id`, `doctor_id`, `appointment_id`, `record_type`, `title`, `clinical_notes`, `attachment_name`, `record_date`) VALUES
(1, 1, 1, 19, 'Diagnosis', 'Cardiology Baseline Assessment', 'BP 118/76 mmHg, resting HR 72 bpm. Normal sinus rhythm on 12-lead ECG.', 'ECG_Report_Ayesha.pdf', DATE_SUB(CURDATE(), INTERVAL 14 DAY)),
(2, 1, 2, 20, 'Lab Report', 'Complete Blood Count & Lipid Panel', 'Hemoglobin 13.1 g/dL, Total Cholesterol 178 mg/dL, Fasting Glucose 92 mg/dL.', 'CBC_Lipid_Panel.pdf', DATE_SUB(CURDATE(), INTERVAL 32 DAY)),
(3, 1, NULL, NULL, 'Uploaded Document', 'Previous Immunization Card', 'Patient-uploaded vaccination record for Tetanus and Hepatitis B boosters.', 'Immunization_Scan.pdf', DATE_SUB(CURDATE(), INTERVAL 60 DAY)),
(4, 2, 1, 15, 'Diagnosis', 'Mild Dyslipidemia Follow-up', 'Advised low-saturated-fat diet and 30 min brisk walking 5 days/week.', NULL, DATE_SUB(CURDATE(), INTERVAL 5 DAY));

INSERT INTO `medical_documents` (`patient_id`, `uploaded_by_user_id`, `medical_record_id`, `original_filename`, `stored_filename`, `mime_type`, `file_size_bytes`, `sha256_hash`, `storage_path`) VALUES
(1, 10, 3, 'Immunization_Scan.pdf', 'seed_immunization_scan.pdf', 'application/pdf', 245760, REPEAT('a', 64), 'uploads/medical_documents/seed_immunization_scan.pdf');

INSERT INTO `prescriptions` (`id`, `appointment_id`, `patient_id`, `doctor_id`, `diagnosis`, `instructions`, `prescribed_date`) VALUES
(1, 19, 1, 1, 'Mild Vitamin D Deficiency & Preventive Cardiac Care', 'Take after breakfast with water. Follow up in 4 weeks.', DATE_SUB(CURDATE(), INTERVAL 14 DAY)),
(2, 20, 1, 2, 'Seasonal Allergic Rhinitis', 'Avoid dust triggers; take antihistamine at bedtime if symptoms occur.', DATE_SUB(CURDATE(), INTERVAL 32 DAY)),
(3, 6, 3, 2, 'Viral Upper Respiratory Tract Infection', 'Warm fluids, rest for 3 days, monitor temperature.', CURDATE());

INSERT INTO `prescription_items` (`prescription_id`, `medication_name`, `dosage`, `frequency`, `duration`, `notes`) VALUES
(1, 'Cholecalciferol (Vitamin D3)', '2000 IU', 'Once daily', '30 days', 'After morning meal'),
(1, 'Omega-3 Fatty Acid', '1000 mg', 'Once daily', '30 days', 'With lunch'),
(2, 'Fexofenadine', '120 mg', 'Once daily', '10 days', 'At bedtime'),
(3, 'Paracetamol', '500 mg', 'Every 8 hours PRN', '5 days', 'For fever > 100.4 F');

INSERT INTO `payments` (`appointment_id`, `patient_id`, `collected_by`, `amount`, `payment_method`, `payment_status`, `receipt_number`, `paid_at`) VALUES
(1, 1, 2, 60.00, 'Card', 'Paid', 'RCP-2026-1001', NOW()),
(2, 2, 2, 60.00, 'Cash', 'Paid', 'RCP-2026-1002', NOW()),
(3, 4, NULL, 60.00, 'Online', 'Pending', 'INV-2026-1003', NULL),
(4, 5, NULL, 60.00, 'Online', 'Pending', 'INV-2026-1004', NULL),
(6, 3, 2, 45.00, 'Cash', 'Paid', 'RCP-2026-1005', NOW()),
(9, 2, 3, 65.00, 'Card', 'Paid', 'RCP-2026-1006', NOW()),
(13, 6, 2, 55.00, 'Mobile Banking', 'Paid', 'RCP-2026-1007', NOW()),
(14, 1, NULL, 45.00, 'Online', 'Pending', 'INV-2026-1008', NULL),
(19, 1, NULL, 48.75, 'Online', 'Paid', 'RCP-2026-0988', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(20, 1, NULL, 45.00, 'Online', 'Paid', 'RCP-2026-0942', DATE_SUB(NOW(), INTERVAL 32 DAY));

INSERT INTO `notifications` (`user_id`, `title`, `message`, `category`, `is_read`) VALUES
(10, 'Appointment Confirmed', 'Your upcoming appointment with Dr. Fatima Akter in Room 203 is confirmed.', 'appointment', 0),
(10, 'Prescription Ready', 'Your prescription from Dr. Ahmed Rahman is ready for download.', 'prescription', 0),
(10, 'Payment Received', 'Payment of $48.75 received (Receipt RCP-2026-0988).', 'payment', 1),
(5, 'Floor Schedule Active', 'Today: Floor 1 Morning OPD (Room 101) & Floor 2 Afternoon Clinic (Room 201).', 'system', 0),
(2, 'Floor 1 Desk Ready', 'Floor 1 queue initialized with active bookings across Rooms 101-103.', 'system', 0),
(1, 'Monthly Report Available', 'Hospital operations summary has been updated with today\'s check-ins.', 'system', 0);

INSERT INTO `clinical_reminders` (`doctor_id`, `patient_id`, `title`, `due_label`, `severity`, `is_completed`) VALUES
(1, 2, 'Follow up for cardiac lipid panel patient', 'Today, 10:00 AM', 'amber', 0),
(1, 5, 'Review ECG results for Mehedi Hasan', 'Today, 12:00 PM', 'green', 0);

INSERT INTO `audit_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `details`, `ip_address`) VALUES
(1, 'SEED_INIT', 'system', NULL, '{"note":"Initial demonstration database seeded"}', '127.0.0.1');
