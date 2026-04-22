<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function upsertUser(string $id, string $username, string $avatarUrl): void {
    getPDO()->prepare('
        INSERT INTO users (discord_id, username, avatar_url)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE username = VALUES(username), avatar_url = VALUES(avatar_url), last_login = NOW()
    ')->execute([$id, $username, $avatarUrl]);
}

function getUser(string $id): ?array {
    $s = getPDO()->prepare('SELECT * FROM users WHERE discord_id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function getAllUsers(): array {
    return getPDO()->query('
        SELECT u.*, COUNT(up.id) AS upload_count
        FROM users u
        LEFT JOIN uploads up ON up.discord_id = u.discord_id
        GROUP BY u.discord_id
        ORDER BY u.last_login DESC
    ')->fetchAll();
}

function isRateLimited(string $id): bool {
    $s = getPDO()->prepare('
        SELECT COUNT(*) FROM uploads
        WHERE discord_id = ? AND uploaded_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ');
    $s->execute([$id, RATE_LIMIT_SECONDS]);
    return (int)$s->fetchColumn() >= RATE_LIMIT_MAX;
}

function getRateLimitCount(string $id): int {
    $s = getPDO()->prepare('
        SELECT COUNT(*) FROM uploads
        WHERE discord_id = ? AND uploaded_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ');
    $s->execute([$id, RATE_LIMIT_SECONDS]);
    return (int)$s->fetchColumn();
}

function logUpload(string $discordId, string $filename, string $origName, string $mime, int $bytes): void {
    getPDO()->prepare('
        INSERT INTO uploads (discord_id, filename, original_name, mime_type, size_bytes)
        VALUES (?, ?, ?, ?, ?)
    ')->execute([$discordId, $filename, $origName, $mime, $bytes]);
}

function getUserUploads(string $id): array {
    $s = getPDO()->prepare('
        SELECT * FROM uploads WHERE discord_id = ? ORDER BY uploaded_at DESC
    ');
    $s->execute([$id]);
    return $s->fetchAll();
}

function getUserUploadStats(string $id): array {
    $s = getPDO()->prepare('
        SELECT COUNT(*) AS total, COALESCE(SUM(size_bytes), 0) AS total_bytes
        FROM uploads WHERE discord_id = ?
    ');
    $s->execute([$id]);
    return $s->fetch();
}

function deleteUpload(int $uploadId, string $discordId): ?string {
    $s = getPDO()->prepare('SELECT filename FROM uploads WHERE id = ? AND discord_id = ?');
    $s->execute([$uploadId, $discordId]);
    $row = $s->fetch();
    if (!$row) return null;
    getPDO()->prepare('DELETE FROM uploads WHERE id = ?')->execute([$uploadId]);
    return $row['filename'];
}

function banUser(string $id, string $reason, string $bannedById, string $bannedByName): void {
    getPDO()->prepare('
        UPDATE users SET banned = 1, ban_reason = ?, banned_at = NOW(), banned_by_id = ?, banned_by_name = ?
        WHERE discord_id = ?
    ')->execute([$reason, $bannedById, $bannedByName, $id]);
}

function unbanUser(string $id): void {
    getPDO()->prepare('
        UPDATE users SET banned = 0, ban_reason = NULL, banned_at = NULL, banned_by_id = NULL, banned_by_name = NULL
        WHERE discord_id = ?
    ')->execute([$id]);
}

function sendWebhook(array $embed): void {
    if (!DISCORD_WEBHOOK_URL || str_contains(DISCORD_WEBHOOK_URL, 'YOUR_WEBHOOK')) return;
    $ch = curl_init(DISCORD_WEBHOOK_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['embeds' => [$embed]]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function webhookLogin(string $username, string $avatarUrl, string $discordId): void {
    sendWebhook([
        'title'     => '🔑 User Login',
        'description' => "**{$username}** logged in.",
        'color'     => 0x5865F2,
        'thumbnail' => ['url' => $avatarUrl],
        'footer'    => ['text' => "ID: {$discordId}"],
        'timestamp' => date('c'),
    ]);
}

function webhookUpload(string $username, string $avatarUrl, string $discordId, string $origName, string $mime, int $bytes, string $url): void {
    $kb = number_format($bytes / 1024, 1);
    sendWebhook([
        'title'       => '📤 New Upload',
        'description' => "**{$username}** uploaded `{$origName}`",
        'url'         => $url,
        'color'       => 0x57F287,
        'thumbnail'   => ['url' => $avatarUrl],
        'fields'      => [
            ['name' => 'Type',  'value' => $mime,      'inline' => true],
            ['name' => 'Size',  'value' => "{$kb} KB", 'inline' => true],
            ['name' => 'URL',   'value' => $url,       'inline' => false],
        ],
        'footer'    => ['text' => "ID: {$discordId}"],
        'timestamp' => date('c'),
    ]);
}

function webhookBlocked(string $username, string $discordId, string $reason, string $filename = ''): void {
    sendWebhook([
        'title'       => '🚫 Upload Blocked',
        'description' => "**{$username}** was blocked" . ($filename ? " uploading `{$filename}`" : '') . ".\n**Reason:** {$reason}",
        'color'       => 0xED4245,
        'footer'      => ['text' => "ID: {$discordId}"],
        'timestamp'   => date('c'),
    ]);
}

function webhookBan(string $targetName, string $targetId, string $reason, string $adminName): void {
    sendWebhook([
        'title'       => '🔨 User Banned',
        'description' => "**{$targetName}** was banned by **{$adminName}**.\n**Reason:** {$reason}",
        'color'       => 0xFEE75C,
        'footer'      => ['text' => "ID: {$targetId}"],
        'timestamp'   => date('c'),
    ]);
}

function webhookUnban(string $targetName, string $targetId, string $adminName): void {
    sendWebhook([
        'title'       => '✅ User Unbanned',
        'description' => "**{$targetName}** was unbanned by **{$adminName}**.",
        'color'       => 0x57F287,
        'footer'      => ['text' => "ID: {$targetId}"],
        'timestamp'   => date('c'),
    ]);
}
