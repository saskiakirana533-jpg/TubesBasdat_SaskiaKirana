document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // Restore sidebar collapse state on desktop/tablet
  const body = document.body;
  if (window.innerWidth > 768 && localStorage.getItem('simpati_sidebar_collapsed') === '1') {
    body.classList.add('sidebar-collapsed');
  }

  const toggleBtn = document.getElementById('sidebarToggleBtn');
  const overlay = document.getElementById('sidebarOverlay');

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth <= 768) {
        body.classList.toggle('sidebar-mobile-open');
      } else {
        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(
          'simpati_sidebar_collapsed',
          body.classList.contains('sidebar-collapsed') ? '1' : '0'
        );
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', () => {
      body.classList.remove('sidebar-mobile-open');
    });
  }

  // Notification dropdown
  const notifBtn = document.getElementById('notifToggleBtn');
  const notifDropdown = document.getElementById('notifDropdown');
  if (notifBtn && notifDropdown) {
    notifBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      notifDropdown.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (!notifDropdown.contains(e.target) && e.target !== notifBtn) {
        notifDropdown.classList.remove('open');
      }
    });
  }

  // Loading state on form submit
  document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.classList.add('is-loading');
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = 'Memproses...';
      }
    });
  });

  // Auto-hide flash alert after 6 seconds
  const flashAlert = document.getElementById('flashAlert');
  if (flashAlert) {
    setTimeout(() => {
      flashAlert.style.opacity = '0';
      flashAlert.style.transition = 'opacity 0.4s';
      setTimeout(() => flashAlert.remove(), 400);
    }, 6000);
  }
});

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('open');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('open');
  }
}

function confirmDelete(formId, itemName) {
  const label = document.getElementById('deleteConfirmText');
  const confirmBtn = document.getElementById('deleteConfirmBtn');
  if (label) {
    label.textContent = 'Apakah Anda yakin ingin menghapus "' + itemName + '"? Data terkait yang bergantung pada entitas ini juga dapat terpengaruh.';
  }
  if (confirmBtn) {
    confirmBtn.onclick = () => {
      const form = document.getElementById(formId);
      if (form) form.submit();
    };
  }
  openModal('deleteConfirmModal');
}

function previewPdfModal(fileUrl, title) {
  const frame = document.getElementById('pdfPreviewFrame');
  const heading = document.getElementById('pdfPreviewTitle');
  const dlBtn = document.getElementById('pdfDownloadBtn');
  if (heading) heading.textContent = 'Pratinjau Dokumen: ' + title;
  if (frame) frame.src = fileUrl;
  if (dlBtn) dlBtn.href = fileUrl;
  openModal('pdfPreviewModal');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-backdrop.open').forEach((m) => m.classList.remove('open'));
  }
});
