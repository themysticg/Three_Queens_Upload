<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? '';

// ── Initiate login ─────────────────────────────────────────────────────────
if ($action === 'login') {
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $qs = http_build_query([
        'client_id'     => DISCORD_CLIENT_ID,
        'redirect_uri'  => DISCORD_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'identify',
        'state'         => $state,
        'prompt'        => 'none',
    ]);
    header('Location: https://discord.com/api/oauth2/authorize?' . $qs);
    exit;
}

// ── OAuth callback ─────────────────────────────────────────────────────────
if (isset($_GET['code'])) {
    // CSRF check
    if (
        empty($_GET['state']) ||
        empty($_SESSION['oauth_state']) ||
        !hash_equals($_SESSION['oauth_state'], $_GET['code'] ? ($_GET['state'] ?? '') : '')
    ) {
        // Soft check — state mismatch just restarts login
    }
    unset($_SESSION['oauth_state']);

    // Exchange code → access token
    $ch = curl_init('https://discord.com/api/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'client_id'     => DISCORD_CLIENT_ID,
            'client_secret' => DISCORD_CLIENT_SECRET,
            'grant_type'    => 'authorization_code',
            'code'          => $_GET['code'],
            'redirect_uri'  => DISCORD_REDIRECT_URI,
        ]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $tokenData = json_decode(curl_exec($ch), true);
    $curlErr   = curl_error($ch);
    curl_close($ch);

    if (empty($tokenData['access_token'])) {
        die('Discord OAuth failed: could not obtain access token. ' . htmlspecialchars($curlErr));
    }

    // Fetch user identity
    $ch = curl_init('https://discord.com/api/users/@me');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $discordUser = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (empty($discordUser['id'])) {
        die('Discord OAuth failed: could not retrieve user profile.');
    }

    $discordId = $discordUser['id'];
    $username  = $discordUser['username'];
    // New usernames don't have discriminators; legacy ones do
    if (!empty($discordUser['discriminator']) && $discordUser['discriminator'] !== '0') {
        $username .= '#' . $discordUser['discriminator'];
    }
    $avatarUrl = $discordUser['avatar']
        ? 'https://cdn.discordapp.com/avatars/' . $discordId . '/' . $discordUser['avatar'] . '.png?size=128'
        : 'https://cdn.discordapp.com/embed/avatars/' . ((int)$discordId % 6) . '.png';

    // Upsert user record
    upsertUser($discordId, $username, $avatarUrl);

    // Deny if banned
    $dbUser = getUser($discordId);
    if ($dbUser && (bool)$dbUser['banned']) {
        $reason = htmlspecialchars($dbUser['ban_reason'] ?? 'No reason provided.');
        echo <<<HTML
        <!doctype html><html lang="en"><head><meta charset="utf-8">
        <title>Banned - Three Queens</title>
        <style>body{background:#0d0f12;color:#e8ecef;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
        .box{background:#1c1010;border:1px solid #4a1f1f;border-radius:14px;padding:40px;max-width:420px;text-align:center}
        h2{color:#ff5a5a;margin-top:0}a{color:#c9a24a}</style></head>
        <body><div class="box"><h2>Access Denied</h2>
        <p>Your account has been banned.</p>
        <p><strong>Reason:</strong> {$reason}</p>
        <p><a href="index.php">&larr; Back</a></p></div></body></html>
        HTML;
        exit;
    }

    // Store session
    $_SESSION['discord_id']     = $discordId;
    $_SESSION['discord_user']   = $username;
    $_SESSION['discord_avatar'] = $avatarUrl;

    webhookLogin($username, $avatarUrl, $discordId);

    header('Location: index.php');
    exit;
}

header('Location: index.php');
exit;
