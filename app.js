// ============================================================
// EVENTEASE — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

  // ── Sidebar Toggle ──────────────────────────────────────
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar       = document.getElementById('sidebar');
  const body          = document.body;

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => {
      if (window.innerWidth <= 768) {
        sidebar.classList.toggle('open');
      } else {
        body.classList.toggle('sidebar-collapsed');
      }
    });
  }

  // ── Modal System ────────────────────────────────────────
  const overlay = document.getElementById('modalOverlay');

  window.openModal = function(id) {
    const m = document.getElementById(id);
    if (!m) return;
    overlay && overlay.classList.add('active');
    m.classList.add('active');
    document.body.style.overflow = 'hidden';
  };

  window.closeModal = function(id) {
    const m = document.getElementById(id);
    if (!m) return;
    overlay && overlay.classList.remove('active');
    m.classList.remove('active');
    document.body.style.overflow = '';
  };

  // Close modal on overlay click
  overlay && overlay.addEventListener('click', () => {
    document.querySelectorAll('.modal.active').forEach(m => {
      overlay.classList.remove('active');
      m.classList.remove('active');
      document.body.style.overflow = '';
    });
  });

  // Close buttons inside modals
  document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal');
      if (modal) window.closeModal(modal.id);
    });
  });

  // ── Toast Notification System ───────────────────────────
  window.showToast = function(message, type = 'info', duration = 3500) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = {
      success: 'fa-check-circle',
      error:   'fa-times-circle',
      warning: 'fa-exclamation-triangle',
      info:    'fa-info-circle'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <i class="fas ${icons[type] || icons.info} toast-icon"></i>
      <span>${message}</span>
    `;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(100%)';
      toast.style.transition = '0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  };

  // ── Table Search Filter ──────────────────────────────────
  document.querySelectorAll('[data-search]').forEach(input => {
    const tableId = input.getAttribute('data-search');
    const table   = document.getElementById(tableId);
    if (!table) return;

    input.addEventListener('input', () => {
      const q = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
      });
    });
  });

  // ── Table Column Filter ──────────────────────────────────
  document.querySelectorAll('[data-filter]').forEach(select => {
    const tableId = select.getAttribute('data-filter');
    const col     = parseInt(select.getAttribute('data-col') || '0');
    const table   = document.getElementById(tableId);
    if (!table) return;

    select.addEventListener('change', () => {
      const v = select.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(row => {
        const cell = row.cells[col];
        if (!cell) return;
        row.style.display = (!v || cell.textContent.toLowerCase().includes(v)) ? '' : 'none';
      });
    });
  });

  // ── Confirm Delete ───────────────────────────────────────
  window.confirmDelete = function(url, name) {
    const confirmed = confirm(`Are you sure you want to delete "${name}"?\nThis action cannot be undone.`);
    if (confirmed) window.location.href = url;
  };

  // ── Form Validation ──────────────────────────────────────
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let valid = true;
      form.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
          field.style.borderColor = 'var(--danger)';
          valid = false;
        } else {
          field.style.borderColor = '';
        }
      });
      if (!valid) {
        e.preventDefault();
        showToast('Please fill in all required fields.', 'error');
      }
    });
  });

  // ── Auto-hide alerts ─────────────────────────────────────
  document.querySelectorAll('.alert[data-autohide]').forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transition = '0.4s ease';
      setTimeout(() => alert.remove(), 400);
    }, 3000);
  });

  // ── Animate stat values ──────────────────────────────────
  document.querySelectorAll('.stat-value[data-target]').forEach(el => {
    const target = parseInt(el.getAttribute('data-target'));
    const isFloat = el.classList.contains('float');
    let start = 0;
    const duration = 1200;
    const step = (timestamp) => {
      if (!start) start = timestamp;
      const progress = Math.min((timestamp - start) / duration, 1);
      const current = Math.floor(progress * target);
      el.textContent = isFloat
        ? 'KES ' + current.toLocaleString()
        : current.toLocaleString();
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });

  // ── Progress bar animation ───────────────────────────────
  document.querySelectorAll('.progress-bar[data-width]').forEach(bar => {
    const w = bar.getAttribute('data-width');
    setTimeout(() => { bar.style.width = w + '%'; }, 200);
  });

  // ── Edit row pre-fill ────────────────────────────────────
  window.editRow = function(modalId, data) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    Object.entries(data).forEach(([key, val]) => {
      const field = modal.querySelector(`[name="${key}"]`);
      if (field) field.value = val;
    });
    openModal(modalId);
  };

  // ── Print receipt ────────────────────────────────────────
  window.printElement = function(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const win = window.open('', '_blank');
    win.document.write(`
      <html><head><title>Receipt</title>
      <style>
        body { font-family: Arial, sans-serif; padding: 24px; color: #222; }
        table { width:100%; border-collapse:collapse; }
        td, th { padding: 8px 12px; border: 1px solid #ddd; font-size:13px; }
        th { background:#f5f5f5; }
        h2 { color:#FF6B35; }
      </style></head>
      <body>${el.innerHTML}</body></html>
    `);
    win.document.close();
    win.print();
  };

  // ── Notification panel (placeholder) ────────────────────
  const notifBtn = document.getElementById('notifBtn');
  if (notifBtn) {
    notifBtn.addEventListener('click', () => {
      showToast('3 new notifications: 2 pending bookings, 1 payment due.', 'info');
    });
  }

});
