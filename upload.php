<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function fail(int $status, string $msg): void {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Auth guard ─────────────────────────────────────────────────────────────
if (empty($_SESSION['discord_id'])) {
    fail(401, 'You must be logged in to upload.');
}

$discordId   = $_SESSION['discord_id'];
$discordUser = $_SESSION['discord_user'] ?? $discordId;
$avatarUrl   = $_SESSION['discord_avatar'] ?? '';

// ── Check ban ─────────────────────────────────────────────────────────────
$dbUser = getUser($discordId);
if (!$dbUser || (bool)$dbUser['banned']) {
    webhookBlocked($discordUser, $discordId, 'Banned user attempted upload');
    fail(403, 'Your account has been banned.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    fail(405, 'Method not allowed');
}

if (!isset($_FILES['file'])) {
    fail(400, 'No file field');
}

$f = $_FILES['file'];
if (!is_array($f) || !isset($f['error'], $f['tmp_name'], $f['name'], $f['size'])) {
    fail(400, 'Malformed upload');
}

switch ((int)$f['error']) {
    case UPLOAD_ERR_OK:         break;
    case UPLOAD_ERR_INI_SIZE:
    case UPLOAD_ERR_FORM_SIZE:  fail(400, 'File exceeds server size limit');
    case UPLOAD_ERR_PARTIAL:    fail(400, 'Partial upload');
    case UPLOAD_ERR_NO_FILE:    fail(400, 'No file sent');
    default:                    fail(400, 'Upload error');
}

// ── Size ──────────────────────────────────────────────────────────────────
$size = (int)$f['size'];
if ($size <= 0 || $size > MAX_FILE_BYTES) {
    $mbMax = number_format(MAX_FILE_BYTES / 1048576, 0);
    webhookBlocked($discordUser, $discordId, "File too large (" . number_format($size / 1048576, 2) . " MB)", $f['name']);
    fail(400, "File must be between 1 byte and {$mbMax} MB");
}

if (!is_uploaded_file($f['tmp_name'])) {
    fail(400, 'Not a valid upload');
}

// ── Extension ─────────────────────────────────────────────────────────────
$ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXT, true)) {
    webhookBlocked($discordUser, $discordId, "Unsupported extension .{$ext}", $f['name']);
    fail(400, "Unsupported extension .{$ext}");
}

// ── MIME (authoritative) ──────────────────────────────────────────────────
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($f['tmp_name']) ?: '';
if (!isset(MIME_MAP[$mime]) || MIME_MAP[$mime] !== $ext) {
    webhookBlocked($discordUser, $discordId, "MIME mismatch: got {$mime} for .{$ext}", $f['name']);
    fail(400, 'File content does not match its extension');
}

// ── Rate limit ────────────────────────────────────────────────────────────
if (isRateLimited($discordId)) {
    $count = getRateLimitCount($discordId);
    webhookBlocked($discordUser, $discordId, "Rate limited ({$count}/" . RATE_LIMIT_MAX . " in " . RATE_LIMIT_SECONDS . "s)", $f['name']);
    fail(429, 'Too many uploads. Please wait a moment before uploading again.');
}

// ── Save file ─────────────────────────────────────────────────────────────
$dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    fail(500, 'Upload directory unavailable');
}
if (!is_writable($dir)) {
    fail(500, 'Upload directory not writable');
}

try {
    $basename = bin2hex(random_bytes(12)) . '.' . $ext;
} catch (Throwable) {
    fail(500, 'RNG failure');
}

$target = $dir . DIRECTORY_SEPARATOR . $basename;
if (!move_uploaded_file($f['tmp_name'], $target)) {
    fail(500, 'Failed to save file');
}

// ── Build public URL ──────────────────────────────────────────────────────
$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
             || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                 ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$url       = $scheme . '://' . $host . $scriptDir . '/uploads/' . rawurlencode($basename);

// ── Persist & notify ──────────────────────────────────────────────────────
logUpload($discordId, $basename, (string)$f['name'], $mime, $size);
webhookUpload($discordUser, $avatarUrl, $discordId, (string)$f['name'], $mime, $size, $url);

echo json_encode(['ok' => true, 'url' => $url], JSON_UNESCAPED_SLASHES);
