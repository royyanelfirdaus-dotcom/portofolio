/**
 * Interaktivitas Website Personal Royyan
 * - Toggle navigasi mobile
 * - Switch mode About Me (Lari 21K vs Roadbike)
 * - Filter Statistik & Milestones + Filter Galeri Foto
 * - Counter statistik, transisi tab, lightbox, dan dialog detail
 */

document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  initAboutModeSwitch();
  initCategoryFilter('[data-stats-filter]', '#statsGrid .stat-card, #milestonesGrid .milestone-card');
  initCategoryFilter('[data-gallery-filter]', '#galleryGrid .gallery-card');
  initStatCounters();
  initGalleryLightbox();
  initDetailDialog();
});

/**
 * Menu hamburger untuk tampilan mobile.
 */
function initMobileNav() {
  const toggleBtn = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');
  if (!toggleBtn || !navMenu) return;

  toggleBtn.addEventListener('click', () => {
    const isOpen = navMenu.classList.toggle('is-open');
    toggleBtn.setAttribute('aria-expanded', String(isOpen));
  });

  navMenu.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      navMenu.classList.remove('is-open');
      toggleBtn.setAttribute('aria-expanded', 'false');
    });
  });
}

/**
 * Tombol switch interaktif antara mode "Lari (21K & Podium)" dan "Sepeda (Roadbike)".
 */
function initAboutModeSwitch() {
  const buttons = document.querySelectorAll('.mode-btn[data-mode]');
  const panels = document.querySelectorAll('.about-card[data-panel]');
  if (!buttons.length || !panels.length) return;

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetMode = btn.dataset.mode;

      buttons.forEach((item) => {
        const active = item === btn;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
      });

      panels.forEach((panel) => {
        const isMatch = panel.dataset.panel === targetMode;
        panel.classList.toggle('is-active', isMatch);
        panel.hidden = !isMatch;

        if (isMatch) {
          panel.classList.remove('is-entering');
          void panel.offsetWidth;
          panel.classList.add('is-entering');
          panel.addEventListener('animationend', () => {
            panel.classList.remove('is-entering');
          }, { once: true });
        }
      });
    });
  });
}

/**
 * Filter kartu berdasarkan kategori atau status podium.
 */
function initCategoryFilter(buttonSelector, itemSelector) {
  const filterButtons = document.querySelectorAll(buttonSelector);
  const items = document.querySelectorAll(itemSelector);
  if (!filterButtons.length || !items.length) return;

  filterButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const filterValue = btn.dataset.statsFilter || btn.dataset.galleryFilter || 'all';

      filterButtons.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');

      items.forEach((card) => {
        const cardCat = card.dataset.category;
        const visible = filterValue === 'podium'
          ? !card.classList.contains('milestone-card') || card.dataset.podium === 'true'
          : filterValue === 'all' || cardCat === filterValue;
        card.classList.toggle('is-filtered-out', !visible);
      });
    });
  });
}

function initStatCounters() {
  const counters = document.querySelectorAll('.stat-value[data-counter]');
  if (!counters.length) return;

  const animateCounter = (counter) => {
    const target = Number(counter.dataset.counter);
    const decimals = Number(counter.dataset.decimals || 0);
    const duration = 1100;
    const formatValue = (value) => {
      const fixedValue = value.toFixed(decimals);
      const [integerPart, fractionalPart] = fixedValue.split('.');
      const formattedInteger = counter.dataset.grouped === 'true'
        ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(integerPart))
        : integerPart;
      const fraction = fractionalPart === undefined ? '' : `.${fractionalPart}`;
      return `${formattedInteger}${fraction}${counter.dataset.suffix || ''}`;
    };

    if (!Number.isFinite(target) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      counter.textContent = formatValue(target);
      return;
    }

    const startTime = performance.now();
    const step = (now) => {
      const progress = Math.min((now - startTime) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      counter.textContent = formatValue(target * eased);
      if (progress < 1) requestAnimationFrame(step);
    };

    requestAnimationFrame(step);
  };

  const statsGrid = document.getElementById('statsGrid');
  if (!statsGrid || !('IntersectionObserver' in window)) {
    counters.forEach(animateCounter);
    return;
  }

  const observer = new IntersectionObserver((entries, currentObserver) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      counters.forEach(animateCounter);
      currentObserver.disconnect();
    });
  }, { threshold: 0.1 });

  observer.observe(statsGrid);
}

function initGalleryLightbox() {
  const dialog = document.getElementById('galleryLightbox');
  const image = dialog && dialog.querySelector('.lightbox-image');
  const caption = dialog && dialog.querySelector('.lightbox-caption');
  const closeButton = dialog && dialog.querySelector('.lightbox-close');
  const gallery = document.getElementById('galleryGrid');
  if (!dialog || !image || !caption || !closeButton || !gallery) return;

  let lastFocusedElement = null;

  gallery.addEventListener('click', (event) => {
    const thumbnail = event.target.closest('.gallery-media img');
    if (!thumbnail) return;

    const card = thumbnail.closest('.gallery-card');
    const title = card.querySelector('.gallery-title');
    const description = card.querySelector('.gallery-caption');
    image.src = thumbnail.currentSrc || thumbnail.src;
    image.alt = thumbnail.alt;
    caption.textContent = [title && title.textContent, description && description.textContent]
      .filter(Boolean)
      .join(' — ');
    lastFocusedElement = thumbnail;
    if (typeof dialog.showModal === 'function') {
      dialog.showModal();
    } else {
      dialog.setAttribute('open', '');
    }
    closeButton.focus();
  });

  closeButton.addEventListener('click', () => {
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
  });

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      if (typeof dialog.close === 'function') dialog.close();
      else dialog.removeAttribute('open');
    }
  });

  dialog.addEventListener('close', () => {
    if (lastFocusedElement) lastFocusedElement.focus();
  });
}

/**
 * Dialog ringkas untuk detail statistik dan milestone.
 */
function initDetailDialog() {
  const dialog = document.getElementById('detailDialog');
  const title = dialog && dialog.querySelector('.detail-dialog-title');
  const grid = dialog && dialog.querySelector('.detail-dialog-grid');
  const note = dialog && dialog.querySelector('.detail-dialog-note');
  const closeButton = dialog && dialog.querySelector('.detail-dialog-close');
  if (!dialog || !title || !grid || !note || !closeButton) return;

  let lastFocusedElement = null;

  const closeDialog = () => {
    if (typeof dialog.close === 'function') {
      dialog.close();
    } else {
      dialog.removeAttribute('open');
      if (lastFocusedElement) lastFocusedElement.focus();
    }
  };

  const createField = (label, value) => {
    const field = document.createElement('dl');
    const fieldLabel = document.createElement('dt');
    const fieldValue = document.createElement('dd');
    field.className = 'detail-field';
    fieldLabel.textContent = label;
    fieldValue.textContent = value || '-';
    field.append(fieldLabel, fieldValue);
    return field;
  };

  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('.detail-btn');
    if (!trigger) return;

    const data = trigger.dataset;
    const fields = data.detailType === 'stat'
      ? [
          ['Kategori', data.detailCategory],
          ['Nilai', data.detailValue],
          ['Satuan', data.detailUnit],
          ['Deskripsi', data.detailDescription],
        ]
      : [
          ['Kategori', data.detailCategory],
          ['Tanggal', data.detailDate],
          ['Lokasi', data.detailLocation],
          ['Jarak', data.detailDistance],
          ['Pencapaian', data.detailAchievement],
          ['Podium', data.detailPodium],
        ];

    title.textContent = data.detailTitle || 'Detail';
    grid.replaceChildren(...fields.map(([label, value]) => createField(label, value)));

    if (data.detailType === 'milestone' && data.detailNotes) {
      note.textContent = data.detailNotes;
      note.hidden = false;
    } else {
      note.textContent = '';
      note.hidden = true;
    }

    lastFocusedElement = trigger;
    if (typeof dialog.showModal === 'function') {
      dialog.showModal();
    } else {
      dialog.setAttribute('open', '');
    }
    closeButton.focus();
  });

  closeButton.addEventListener('click', closeDialog);

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) closeDialog();
  });

  dialog.addEventListener('close', () => {
    if (lastFocusedElement) lastFocusedElement.focus();
  });
}
