<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

$loggedIn   = !empty($_SESSION['discord_id']);
$username   = htmlspecialchars($_SESSION['discord_user']   ?? '');
$avatarUrl  = htmlspecialchars($_SESSION['discord_avatar'] ?? '');
$discordId  = $_SESSION['discord_id'] ?? '';
$isAdmin    = $loggedIn && in_array($discordId, ADMIN_DISCORD_IDS, true);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Three Queens - Image Uploader</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<main class="wrap">
  <header class="site-header">
    <div class="site-title">
      <h1>Three Queens <span>Image Uploader</span></h1>
    </div>
    <nav class="site-nav">
      <?php if ($loggedIn): ?>
        <a href="library.php" class="btn">My Library</a>
        <?php if ($isAdmin): ?>
          <a href="admin.php" class="btn admin-link">Admin</a>
        <?php endif; ?>
        <div class="user-chip">
          <img src="<?= $avatarUrl ?>" alt="" class="avatar" width="28" height="28">
          <span><?= $username ?></span>
        </div>
        <a href="logout.php" class="btn">Logout</a>
      <?php endif; ?>
    </nav>
  </header>

<?php if (!$loggedIn): ?>
  <div class="login-gate">
    <div class="login-card">
      <svg viewBox="0 0 71 55" width="52" height="40" fill="none" aria-hidden="true">
        <path d="M60.1 4.9A58.6 58.6 0 0 0 45.6.7a.2.2 0 0 0-.2.1 40.8 40.8 0 0 0-1.8 3.7 54.1 54.1 0 0 0-16.2 0A37.3 37.3 0 0 0 25.5.8a.2.2 0 0 0-.2-.1A58.4 58.4 0 0 0 10.8 4.9a.2.2 0 0 0-.1.1C1.6 18.7-.9 32.1.3 45.4a.2.2 0 0 0 .1.2 58.8 58.8 0 0 0 17.7 8.9.2.2 0 0 0 .2-.1 42 42 0 0 0 3.6-5.9.2.2 0 0 0-.1-.3 38.7 38.7 0 0 1-5.5-2.6.2.2 0 0 1 0-.4l1.1-.8a.2.2 0 0 1 .2 0c11.6 5.3 24.1 5.3 35.5 0a.2.2 0 0 1 .2 0l1.1.8a.2.2 0 0 1 0 .4 36 36 0 0 1-5.5 2.6.2.2 0 0 0-.1.3 47 47 0 0 0 3.6 5.9.2.2 0 0 0 .2.1 58.6 58.6 0 0 0 17.7-8.9.2.2 0 0 0 .1-.2c1.5-15.3-2.5-28.6-10.5-40.4a.2.2 0 0 0-.1-.1ZM23.7 37.3c-3.5 0-6.4-3.2-6.4-7.1s2.8-7.1 6.4-7.1 6.5 3.2 6.4 7.1c0 3.9-2.8 7.1-6.4 7.1Zm23.6 0c-3.5 0-6.4-3.2-6.4-7.1s2.8-7.1 6.4-7.1 6.5 3.2 6.4 7.1c0 3.9-2.8 7.1-6.4 7.1Z" fill="#5865F2"/>
      </svg>
      <h2>Login to upload</h2>
      <p>Sign in with your Discord account to access the uploader and manage your files.</p>
      <a href="auth.php?action=login" class="discord-login-btn">
        <svg viewBox="0 0 71 55" width="20" height="16" fill="none" aria-hidden="true">
          <path d="M60.1 4.9A58.6 58.6 0 0 0 45.6.7a.2.2 0 0 0-.2.1 40.8 40.8 0 0 0-1.8 3.7 54.1 54.1 0 0 0-16.2 0A37.3 37.3 0 0 0 25.5.8a.2.2 0 0 0-.2-.1A58.4 58.4 0 0 0 10.8 4.9a.2.2 0 0 0-.1.1C1.6 18.7-.9 32.1.3 45.4a.2.2 0 0 0 .1.2 58.8 58.8 0 0 0 17.7 8.9.2.2 0 0 0 .2-.1 42 42 0 0 0 3.6-5.9.2.2 0 0 0-.1-.3 38.7 38.7 0 0 1-5.5-2.6.2.2 0 0 1 0-.4l1.1-.8a.2.2 0 0 1 .2 0c11.6 5.3 24.1 5.3 35.5 0a.2.2 0 0 1 .2 0l1.1.8a.2.2 0 0 1 0 .4 36 36 0 0 1-5.5 2.6.2.2 0 0 0-.1.3 47 47 0 0 0 3.6 5.9.2.2 0 0 0 .2.1 58.6 58.6 0 0 0 17.7-8.9.2.2 0 0 0 .1-.2c1.5-15.3-2.5-28.6-10.5-40.4a.2.2 0 0 0-.1-.1ZM23.7 37.3c-3.5 0-6.4-3.2-6.4-7.1s2.8-7.1 6.4-7.1 6.5 3.2 6.4 7.1c0 3.9-2.8 7.1-6.4 7.1Zm23.6 0c-3.5 0-6.4-3.2-6.4-7.1s2.8-7.1 6.4-7.1 6.5 3.2 6.4 7.1c0 3.9-2.8 7.1-6.4 7.1Z" fill="currentColor"/>
        </svg>
        Login with Discord
      </a>
      <p class="hint">PNG &middot; WEBP &middot; GIF &middot; WEBM &middot; max 2 MB each</p>
    </div>
  </div>
<?php else: ?>
  <p class="sub">Drop files below to upload. You'll get a public URL for each one. Max 2 MB &mdash; PNG, WEBP, GIF, WEBM.</p>

  <section id="drop" class="drop" tabindex="0" aria-label="Upload drop zone">
    <div class="drop-inner">
      <svg viewBox="0 0 24 24" width="42" height="42" aria-hidden="true"><path fill="currentColor" d="M12 3l4 4h-3v6h-2V7H8l4-4zm-7 14h14v2H5v-2z"/></svg>
      <p><strong>Drag &amp; drop files here</strong> or <button type="button" id="browse" class="linklike">click to select</button></p>
      <p class="hint">PNG &middot; WEBP &middot; GIF &middot; WEBM &middot; max 2 MB each</p>
      <input type="file" id="file" multiple accept=".png,.webp,.gif,.webm,image/png,image/webp,image/gif,video/webm" hidden>
    </div>
  </section>

  <ul id="results" class="results" aria-live="polite"></ul>
<?php endif; ?>

  <footer>
    <p>&copy; Three Queens &mdash; files served from <code>/uploads/</code></p>
  </footer>
</main>
<?php if ($loggedIn): ?>
<script src="app.js"></script>
<?php endif; ?>
</body>
</html>
