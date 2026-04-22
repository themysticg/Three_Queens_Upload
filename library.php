<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (empty($_SESSION['discord_id'])) {
    header('Location: index.php');
    exit;
}

$discordId = $_SESSION['discord_id'];
$username  = htmlspecialchars($_SESSION['discord_user'] ?? '');
$avatarUrl = htmlspecialchars($_SESSION['discord_avatar'] ?? '');
$isAdmin   = in_array($discordId, ADMIN_DISCORD_IDS, true);

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    $filename = deleteUpload($deleteId, $discordId);
    if ($filename) {
        $path = __DIR__ . '/uploads/' . $filename;
        if (file_exists($path)) unlink($path);
    }
    header('Location: library.php');
    exit;
}

$uploads = getUserUploads($discordId);
$stats   = getUserUploadStats($discordId);

$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
             (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl   = $scheme . '://' . $host . $scriptDir . '/uploads/';

function fmtBytes(int $b): string {
    if ($b < 1024) return $b . ' B';
    if ($b < 1048576) return number_format($b / 1024, 1) . ' KB';
    return number_format($b / 1048576, 1) . ' MB';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>My Library — Three Queens</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<main class="wrap">
  <header class="site-header">
    <div class="site-title">
      <h1>Three Queens <span>Library</span></h1>
    </div>
    <nav class="site-nav">
      <a href="index.php" class="btn">Upload</a>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="btn admin-link">Admin</a>
      <?php endif; ?>
      <div class="user-chip">
        <img src="<?= $avatarUrl ?>" alt="" class="avatar" width="28" height="28">
        <span><?= $username ?></span>
      </div>
      <a href="logout.php" class="btn">Logout</a>
    </nav>
  </header>

  <div class="lib-stats">
    <span><?= (int)$stats['total'] ?> file<?= $stats['total'] != 1 ? 's' : '' ?></span>
    <span class="muted">&middot;</span>
    <span class="muted"><?= fmtBytes((int)$stats['total_bytes']) ?> total</span>
  </div>

  <?php if (empty($uploads)): ?>
    <div class="empty-state">
      <p>You haven't uploaded anything yet.</p>
      <a href="index.php" class="discord-login-btn" style="display:inline-flex;width:auto;max-width:200px;margin:0 auto;">Upload now</a>
    </div>
  <?php else: ?>
    <ul class="lib-grid">
      <?php foreach ($uploads as $up):
        $url  = $baseUrl . rawurlencode($up['filename']);
        $ext  = strtolower(pathinfo($up['filename'], PATHINFO_EXTENSION));
        $safe = htmlspecialchars($up['original_name']);
        $safeUrl = htmlspecialchars($url);
        $date = date('d M Y, H:i', strtotime($up['uploaded_at']));
      ?>
      <li class="lib-card">
        <div class="lib-thumb">
          <?php if (in_array($ext, ['png','webp','gif'])): ?>
            <img src="<?= $safeUrl ?>" alt="<?= $safe ?>" loading="lazy">
          <?php else: ?>
            <span class="ext-badge"><?= strtoupper($ext) ?></span>
          <?php endif; ?>
        </div>
        <div class="lib-meta">
          <span class="lib-name" title="<?= $safe ?>"><?= $safe ?></span>
          <span class="lib-date muted"><?= $date ?></span>
          <span class="muted" style="font-size:12px"><?= fmtBytes((int)$up['size_bytes']) ?></span>
        </div>
        <div class="lib-actions">
          <button type="button" class="btn primary copy-btn" data-url="<?= $safeUrl ?>">Copy URL</button>
          <a href="<?= $safeUrl ?>" target="_blank" rel="noopener" class="btn">Open</a>
          <form method="post" onsubmit="return confirm('Delete this file permanently?')">
            <input type="hidden" name="delete_id" value="<?= (int)$up['id'] ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
          </form>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <footer>
    <p>&copy; Three Queens</p>
  </footer>
</main>
<script>
document.querySelectorAll('.copy-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(btn.dataset.url);
      const orig = btn.textContent;
      btn.textContent = 'Copied!';
      setTimeout(() => btn.textContent = orig, 1200);
    } catch { btn.textContent = 'Error'; }
  });
});
</script>
</body>
</html>
