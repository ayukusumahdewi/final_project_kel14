document.addEventListener('DOMContentLoaded', () => {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Animasi muncul bertahap (stagger reveal) pada elemen berkelas .ak-reveal atau kartu utama
  const targets = Array.from(
    document.querySelectorAll('.ak-reveal, .card, .alert')
  );

  targets.forEach((el, idx) => {
    if (!el.classList.contains('ak-reveal')) {
      el.classList.add('ak-reveal');
    }
    el.style.transitionDelay = `${Math.min(idx * 45, 270)}ms`;
  });

  if (prefersReduced || !('IntersectionObserver' in window)) {
    targets.forEach((el) => el.classList.add('ak-visible'));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('ak-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.06 }
    );

    targets.forEach((el) => observer.observe(el));

    // Pastikan elemen di viewport awal langsung terlihat
    requestAnimationFrame(() => {
      targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.96) {
          el.classList.add('ak-visible');
          observer.unobserve(el);
        }
      });
    });
  }

  // 2. Efek hover halus pada kartu dashboard & item fitur login
  document.querySelectorAll('.akademika-card, .login-feature-item').forEach((card) => {
    card.classList.add('ak-hover-lift');
  });

  // 3. Interaksi halaman Login (pilihan peran & toggle password)
  const radios = document.querySelectorAll('.role-pill-input');
  const jalurInput = document.getElementById('jalurLogin');
  const kelompokInput = document.getElementById('loginSebagai');
  const labelId = document.getElementById('labelIdentifier');
  const inputId = document.getElementById('username');
  const btnTogglePass = document.getElementById('btnTogglePassword');
  const inputPass = document.getElementById('password');
  const ikonPass = document.getElementById('ikonTogglePassword');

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

  if (btnTogglePass && inputPass && ikonPass) {
    btnTogglePass.addEventListener('click', () => {
      const tersembunyi = inputPass.type === 'password';
      inputPass.type = tersembunyi ? 'text' : 'password';
      ikonPass.classList.toggle('bi-eye', !tersembunyi);
      ikonPass.classList.toggle('bi-eye-slash', tersembunyi);
    });
  }

  // 4. Toggle Sidebar & Timer Auto-Logout 5 Menit pada Dashboard
  const btnToggleSidebar = document.getElementById('btnToggleSidebar');
  if (btnToggleSidebar) {
    btnToggleSidebar.addEventListener('click', () => {
      document.body.classList.toggle('sidebar-tertutup');
    });
  }

  const sisaDetikRaw = Number(document.body.dataset.sisaDetik || 0);
  if (Number.isFinite(sisaDetikRaw) && sisaDetikRaw > 0) {
    setTimeout(() => {
      window.location.href = 'login.php?timeout=1';
    }, sisaDetikRaw * 1000);
  }
});