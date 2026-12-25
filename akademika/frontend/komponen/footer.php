<?php

declare(strict_types=1);

$adaUserFooter = !empty($_SESSION['user_id']) || !empty($_SESSION['id_user']) || !empty($_SESSION['username']);
$durasiFooterDetik = defined('DURASI_LOGIN_DETIK') ? max(1, (int) DURASI_LOGIN_DETIK) : 300;
?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($adaUserFooter): ?>
<script>
(() => {
  const batasIdleMs = <?= (int) ($durasiFooterDetik * 1000); ?>;
  let timerIdle;

  const resetTimer = () => {
    clearTimeout(timerIdle);
    timerIdle = setTimeout(() => {
      window.location.href = 'login.php?timeout=1';
    }, batasIdleMs);
  };

  ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
    window.addEventListener(evt, resetTimer, { passive: true });
  });

  resetTimer();
})();
</script>
<?php endif; ?>
</body>
</html>