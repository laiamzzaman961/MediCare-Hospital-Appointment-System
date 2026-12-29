/**
 * Shared UI helpers for MediCare+
 */
(function () {
  window.MedicareUI = {
    openModal(id) {
      const el = document.getElementById(id);
      if (el) el.classList.add('open');
    },
    closeModal(id) {
      const el = document.getElementById(id);
      if (el) el.classList.remove('open');
    },
    toggleSidebar() {
      const sb = document.getElementById('appSidebar');
      if (sb) sb.classList.toggle('open');
    },
    filterTable(inputId, tableId) {
      const input = document.getElementById(inputId);
      const table = document.getElementById(tableId);
      if (!input || !table) return;
      const q = input.value.trim().toLowerCase();
      table.querySelectorAll('tbody tr').forEach((row) => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
      });
    },
    async postJson(url, payload) {
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
          'X-CSRF-Token': csrf,
        },
        body: new URLSearchParams({ ...payload, csrf_token: csrf }),
      });
      return res.json();
    }
  };

  document.addEventListener('click', (e) => {
    const backdrop = e.target.closest('.modal-backdrop');
    if (backdrop && e.target === backdrop) {
      backdrop.classList.remove('open');
    }
  });
})();
