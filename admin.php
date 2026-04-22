<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (empty($_SESSION['discord_id']) || !in_array($_SESSION['discord_id'], ADMIN_DISCORD_IDS, true)) {
    http_response_code(403);
    die('<p style="font-family:sans-serif;color:#e8ecef;background:#0d0f12;padding:40px;text-align:center">Access denied.</p>');
}

$adminId   = $_SESSION['discord_id'];
$adminName = $_SESSION['discord_user'] ?? 'Admin';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = trim($_POST['target_id'] ?? '');
    $action   = $_POST['action'] ?? '';

    if ($targetId && preg_match('/^\d{17,20}$/', $targetId)) {
        $target = getUser($targetId);
        if ($target) {
            if ($action === 'ban') {
                $reason = trim($_POST['reason'] ?? 'Banned by admin');
                if ($reason === '') $reason = 'Banned by admin';
                banUser($targetId, $reason, $adminId, $adminName);
                webhookBan($target['username'], $targetId, $reason, $adminName);
                $message = "User <strong>" . htmlspecialchars($target['username']) . "</strong> has been banned.";
            } elseif ($action === 'unban') {
                unbanUser($targetId);
                webhookUnban($target['username'], $targetId, $adminName);
                $message = "User <strong>" . htmlspecialchars($target['username']) . "</strong> has been unbanned.";
            }
        } else {
            $message = '<span style="color:var(--err)">User not found.</span>';
        }
    }
}

$users = getAllUsers();

$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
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
<title>Admin Panel — Three Queens</title>
<link rel="stylesheet" href="styles.css">
<style>
.admin-table { width:100%; border-collapse:collapse; font-size:13px; }
.admin-table th { text-align:left; padding:10px 12px; color:var(--muted); border-bottom:1px solid var(--line); font-weight:500; }
.admin-table td { padding:10px 12px; border-bottom:1px solid var(--line); vertical-align:middle; }
.admin-table tr:last-child td { border-bottom:0; }
.admin-table tr:hover td { background:rgba(255,255,255,.02); }
.user-row.banned td { background:rgba(74,31,31,.15); }
.ban-badge { background:#4a1f1f; color:#ff5a5a; padding:2px 8px; border-radius:20px; font-size:11px; }
.ok-badge  { background:#1a3a2a; color:#3fbf6f; padding:2px 8px; border-radius:20px; font-size:11px; }
.ban-form  { display:flex; gap:6px; align-items:center; }
.ban-form input[type=text] { background:var(--panel-2); border:1px solid var(--line); color:var(--text);
  padding:5px 10px; border-radius:8px; font-size:12px; flex:1; min-width:0; }
.ban-form input[type=text]:focus { outline:none; border-color:var(--accent); }
.stats-row { display:flex; gap:24px; margin-bottom:28px; flex-wrap:wrap; }
.stat-box { background:var(--panel); border:1px solid var(--line); border-radius:12px; padding:16px 22px; }
.stat-box .num { font-size:28px; font-weight:700; color:var(--accent-2); }
.stat-box .lbl { color:var(--muted); font-size:12px; margin-top:2px; }
.msg { background:var(--panel); border:1px solid var(--line); border-radius:10px;
  padding:10px 16px; margin-bottom:20px; color:var(--ok); }
.avatar-sm { width:30px; height:30px; border-radius:50%; vertical-align:middle; margin-right:8px; }
</style>
</head>
<body>
<main class="wrap">
  <header class="site-header">
    <div class="site-title">
      <h1>Three Queens <span>Admin</span></h1>
    </div>
    <nav class="site-nav">
      <a href="index.php" class="btn">Uploader</a>
      <a href="library.php" class="btn">Library</a>
      <div class="user-chip">
        <img src="<?= htmlspecialchars($_SESSION['discord_avatar'] ?? '') ?>" alt="" class="avatar" width="28" height="28">
        <span><?= htmlspecialchars($adminName) ?></span>
      </div>
      <a href="logout.php" class="btn">Logout</a>
    </nav>
  </header>

  <?php if ($message): ?>
    <div class="msg"><?= $message ?></div>
  <?php endif; ?>

  <?php
    $totalUsers   = count($users);
    $bannedCount  = count(array_filter($users, fn($u) => $u['banned']));
    $totalUploads = array_sum(array_column($users, 'upload_count'));
  ?>
  <div class="stats-row">
    <div class="stat-box"><div class="num"><?= $totalUsers ?></div><div class="lbl">Total Users</div></div>
    <div class="stat-box"><div class="num"><?= $totalUploads ?></div><div class="lbl">Total Uploads</div></div>
    <div class="stat-box"><div class="num" style="color:var(--err)"><?= $bannedCount ?></div><div class="lbl">Banned</div></div>
  </div>

  <div class="panel" style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden">
    <table class="admin-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Discord ID</th>
          <th>Uploads</th>
          <th>Last Login</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u):
          $uid      = htmlspecialchars($u['discord_id']);
          $uname    = htmlspecialchars($u['username']);
          $uavatar  = htmlspecialchars($u['avatar_url']);
          $isBanned = (bool)$u['banned'];
          $banReason = htmlspecialchars($u['ban_reason'] ?? '');
          $lastLogin = $u['last_login'] ? date('d M Y H:i', strtotime($u['last_login'])) : '—';
        ?>
        <tr class="user-row <?= $isBanned ? 'banned' : '' ?>">
          <td>
            <img src="<?= $uavatar ?>" alt="" class="avatar-sm">
            <?= $uname ?>
          </td>
          <td><code style="font-size:11px;color:var(--muted)"><?= $uid ?></code></td>
          <td><?= (int)$u['upload_count'] ?></td>
          <td style="color:var(--muted);font-size:12px"><?= $lastLogin ?></td>
          <td>
            <?php if ($isBanned): ?>
              <span class="ban-badge" title="<?= $banReason ?>">Banned</span>
            <?php else: ?>
              <span class="ok-badge">Active</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($isBanned): ?>
              <form method="post" class="ban-form" onsubmit="return confirm('Unban <?= $uname ?>?')">
                <input type="hidden" name="target_id" value="<?= $uid ?>">
                <input type="hidden" name="action"    value="unban">
                <button type="submit" class="btn primary" style="font-size:12px">Unban</button>
              </form>
            <?php elseif ($u['discord_id'] !== $adminId): ?>
              <form method="post" class="ban-form" onsubmit="return confirm('Ban <?= $uname ?>?')">
                <input type="hidden" name="target_id" value="<?= $uid ?>">
                <input type="hidden" name="action"    value="ban">
                <input type="text" name="reason" placeholder="Ban reason…" required>
                <button type="submit" class="btn btn-danger" style="font-size:12px">Ban</button>
              </form>
            <?php else: ?>
              <span style="color:var(--muted);font-size:12px">You</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <footer><p>&copy; Three Queens Admin Panel</p></footer>
</main>
</body>
</html>
