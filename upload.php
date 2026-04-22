<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function fail(int $status, string $msg): void {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_SLASHES);
    exit;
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
    case UPLOAD_ERR_OK:
        break;
    case UPLOAD_ERR_INI_SIZE:
    case UPLOAD_ERR_FORM_SIZE:
        fail(400, 'File exceeds server size limit');
    case UPLOAD_ERR_PARTIAL:
        fail(400, 'Partial upload');
    case UPLOAD_ERR_NO_FILE:
        fail(400, 'No file sent');
    case UPLOAD_ERR_NO_TMP_DIR:
    case UPLOAD_ERR_CANT_WRITE:
        fail(500, 'Server cannot store upload');
    default:
        fail(400, 'Upload error');
}

$maxBytes = 2 * 1024 * 1024;
if ((int)$f['size'] <= 0 || (int)$f['size'] > $maxBytes) {
    fail(400, 'File must be 1 byte - 2 MB');
}

if (!is_uploaded_file($f['tmp_name'])) {
    fail(400, 'Not a valid upload');
}

$ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
$allowedExt = ['png', 'webp', 'gif', 'webm'];
if (!in_array($ext, $allowedExt, true)) {
    fail(400, 'Unsupported extension');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($f['tmp_name']) ?: '';

$mimeToExt = [
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    'video/webm' => 'webm',
];
if (!isset($mimeToExt[$mime]) || $mimeToExt[$mime] !== $ext) {
    fail(400, 'File content does not match its extension');
}

$dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($dir)) {
    if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
        fail(500, 'Upload dir missing');
    }
}
if (!is_writable($dir)) {
    fail(500, 'Upload dir not writable');
}

try {
    $rand = bin2hex(random_bytes(12));
} catch (Throwable $e) {
    fail(500, 'RNG failure');
}
$basename = $rand . '.' . $ext;
$target   = $dir . DIRECTORY_SEPARATOR . $basename;

if (!move_uploaded_file($f['tmp_name'], $target)) {
    fail(500, 'Failed to save file');
}

$scheme =
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https' : 'http';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Build a URL that points at this script's directory + /uploads/<name>.
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$url = $scheme . '://' . $host . $scriptDir . '/uploads/' . rawurlencode($basename);

echo json_encode(['ok' => true, 'url' => $url], JSON_UNESCAPED_SLASHES);
