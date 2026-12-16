<?php

declare(strict_types=1);
?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
  const batasIdleMs = 5 * 60 * 1000; // 5 menit; ubah sesuai kebutuhan (misal 10 * 60 * 1000 untuk 10 menit)
  let timerIdle;

  const resetTimer = () => {
    clearTimeout(timerIdle);
    timerIdle = setTimeout(() => {
      window.location.href = 'backend/pengolahan/autentikasi/logout.php?timeout=1';
    }, batasIdleMs);
  };

  ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
    window.addEventListener(evt, resetTimer, { passive: true });
  });

  resetTimer();
})();
</script>
</body>
</html>