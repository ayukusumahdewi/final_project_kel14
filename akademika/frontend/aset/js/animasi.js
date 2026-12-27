(() => {
  const SVG_MATA_BUKA =
    '<svg class="ikon-mata-buka" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  const SVG_MATA_TUTUP =
    '<svg class="ikon-mata-tutup" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  const renderCharts = () => {
    if (typeof Chart === 'undefined') return;

    const ctxKelas = document.getElementById('diagramPerKelas');
    if (ctxKelas && ctxKelas.dataset.chartInitialized !== '1') {
      ctxKelas.dataset.chartInitialized = '1';
      let dataKelas = [0, 0, 0, 0, 0, 0];
      try {
        const parsed = JSON.parse(ctxKelas.dataset.perKelas || '[]');
        if (Array.isArray(parsed) && parsed.length > 0) {
          dataKelas = parsed.map((n) => Number(n) || 0);
        }
      } catch (_) {
        // biarkan default
      }

      new Chart(ctxKelas, {
        type: 'bar',
        data: {
          labels: ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'],
          datasets: [{
            label: 'Data Siswa',
            data: dataKelas,
            backgroundColor: [
              'rgba(255, 198, 162, 0.85)',
              'rgba(214, 198, 250, 0.85)',
              'rgba(185, 208, 255, 0.85)',
              'rgba(255, 214, 188, 0.85)',
              'rgba(198, 185, 250, 0.85)',
              'rgba(170, 198, 255, 0.85)'
            ],
            borderColor: '#7b68ee',
            borderWidth: 1,
            borderRadius: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              ticks: { precision: 0 }
            }
          }
        }
      });
    }

    const ctxProporsi = document.getElementById('diagramProporsi');
    if (ctxProporsi && ctxProporsi.dataset.chartInitialized !== '1') {
      ctxProporsi.dataset.chartInitialized = '1';
      const totalSiswa = Number(ctxProporsi.dataset.totalSiswa || 0);
      const totalGuru = Number(ctxProporsi.dataset.totalGuru || 0);

      new Chart(ctxProporsi, {
        type: 'doughnut',
        data: {
          labels: ['Total Siswa', 'Total Guru'],
          datasets: [{
            label: 'Jumlah Data',
            data: [totalSiswa, totalGuru],
            backgroundColor: [
              'rgba(139, 120, 246, 0.82)',
              'rgba(255, 186, 148, 0.88)'
            ],
            borderColor: '#ffffff',
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'bottom' }
          }
        }
      });
    }
  };

  const sinkronIkonTombolForm = (btn, sedangTerlihat) => {
    if (!btn) return;
    const ikon = btn.querySelector('i');
    if (ikon) {
      ikon.classList.toggle('bi-eye', !sedangTerlihat);
      ikon.classList.toggle('bi-eye-slash', sedangTerlihat);
      return;
    }
    btn.innerHTML = sedangTerlihat ? SVG_MATA_TUTUP : SVG_MATA_BUKA;
  };

  const togglePasswordElemen = (btn, inputEl, iconEl) => {
    if (!inputEl) return;
    const isPw = inputEl.type === 'password';
    inputEl.type = isPw ? 'text' : 'password';
    const ikon = iconEl || (btn ? btn.querySelector('i') : null);
    if (ikon) {
      ikon.classList.toggle('bi-eye', !isPw);
      ikon.classList.toggle('bi-eye-slash', isPw);
    }
  };

  const pasangToggleSidebar = () => {
    const btn = document.getElementById('btnToggleSidebar');
    const sidebar = document.getElementById('sidebarUtama') || document.querySelector('.akademika-sidebar');

    if (window.innerWidth < 992 && !document.body.dataset.sidebarInit) {
      document.body.dataset.sidebarInit = '1';
      document.body.classList.add('sidebar-tertutup');
    }

    if (btn) {
      btn.onclick = (e) => {
        e.preventDefault();
        e.stopPropagation();
        document.body.classList.toggle('sidebar-tertutup');
      };
    }

    if (sidebar && !sidebar.dataset.navBound) {
      sidebar.dataset.navBound = '1';
      sidebar.querySelectorAll('a.nav-link').forEach((link) => {
        link.addEventListener('click', () => {
          if (window.innerWidth < 992) {
            document.body.classList.add('sidebar-tertutup');
          }
        });
      });
    }
  };

  document.addEventListener('click', (e) => {
    const targetEl = e.target instanceof Element ? e.target : null;
    if (!targetEl) return;

    const btnForm = targetEl.closest('.toggle-pw-form');
    if (btnForm) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      const targetId = btnForm.getAttribute('data-target');
      let inputEl = targetId ? document.getElementById(targetId) : null;
      if (!inputEl) {
        const grp = btnForm.closest('.input-group');
        inputEl = grp ? grp.querySelector('input') : null;
      }
      if (!inputEl) return;

      const sedangTersembunyi = inputEl.type === 'password';
      inputEl.type = sedangTersembunyi ? 'text' : 'password';
      sinkronIkonTombolForm(btnForm, sedangTersembunyi);
      return;
    }

    const btnLogin = targetEl.closest('#btnTogglePassword');
    if (btnLogin) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      const inputPass = document.getElementById('password');
      const ikonPass = document.getElementById('ikonMataLogin') || document.getElementById('ikonTogglePassword') || btnLogin.querySelector('i');
      togglePasswordElemen(btnLogin, inputPass, ikonPass);
      return;
    }

    const btn = targetEl.closest('#btnToggleSidebar');
    if (btn) {
      e.preventDefault();
      e.stopPropagation();
      document.body.classList.toggle('sidebar-tertutup');
      return;
    }

    if (window.innerWidth < 992 && !document.body.classList.contains('sidebar-tertutup')) {
      const klikSidebar = targetEl.closest('#sidebarUtama, .akademika-sidebar');
      if (!klikSidebar) {
        document.body.classList.add('sidebar-tertutup');
      }
    }
  }, true);

  document.addEventListener('DOMContentLoaded', () => {
    const revealEls = Array.from(document.querySelectorAll('.ak-reveal, main .card, main .alert'));
    revealEls.forEach((el, idx) => {
      if (!el.classList.contains('ak-reveal')) {
        el.classList.add('ak-reveal');
      }
      el.style.transitionDelay = `${Math.min(idx * 45, 240)}ms`;
      requestAnimationFrame(() => {
        el.classList.add('ak-visible');
      });
    });

    document.querySelectorAll('.akademika-card, .login-feature-item').forEach((card) => {
      card.classList.add('ak-hover-lift');
    });

    const radios = document.querySelectorAll('.role-pill-input');
    const jalurInput = document.getElementById('jalurLogin');
    const kelompokInput = document.getElementById('loginSebagai');
    const labelId = document.getElementById('labelIdentifier');
    const inputId = document.getElementById('username');

    const sinkronPeran = (radio) => {
      if (!radio) return;
      const jalur = radio.getAttribute('data-jalur');
      const kelompok = radio.getAttribute('data-kelompok');
      const teksLabel = radio.getAttribute('data-label-id');
      const teksPlaceholder = radio.getAttribute('data-placeholder-id');

      if (jalurInput && jalur) jalurInput.value = jalur;
      if (kelompokInput && kelompok) kelompokInput.value = kelompok;
      if (labelId && teksLabel) labelId.textContent = teksLabel;
      if (inputId && teksPlaceholder) inputId.placeholder = teksPlaceholder;
    };

    if (radios.length > 0) {
      radios.forEach((radio) => {
        radio.addEventListener('change', () => sinkronPeran(radio));
        if (radio.checked) sinkronPeran(radio);
      });
    }

    pasangToggleSidebar();

    window.addEventListener('resize', () => {
      if (window.innerWidth >= 992) {
        document.body.classList.remove('sidebar-tertutup');
      } else {
        document.body.classList.add('sidebar-tertutup');
      }
    });

    const sisaDetikRaw = Number(document.body.dataset.sisaDetik || 0);
    if (Number.isFinite(sisaDetikRaw) && sisaDetikRaw > 0) {
      setTimeout(() => {
        window.location.href = 'login.php?timeout=1';
      }, sisaDetikRaw * 1000);
    }

    renderCharts();
  });

  window.addEventListener('load', () => {
    pasangToggleSidebar();
    renderCharts();
  });
})();