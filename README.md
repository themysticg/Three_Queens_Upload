# Three Queens — Image Uploader

A self-hosted media upload service for the Three Queens FiveM community. Users log in with Discord, upload images or short clips, and receive a permanent public URL they can paste directly into scripts or share anywhere.

---

## Features

- **Discord OAuth login** — no passwords, no accounts to create
- **Per-user library** — every user sees only their own uploads with copy/open/delete
- **Rate limiting** — 5 uploads per 60 seconds per user, enforced server-side
- **Discord webhook logging** — logins, uploads, blocked attempts and admin actions all post to your channel
- **Admin panel** — ban or unban any user by Discord ID with a reason, protected by your Discord ID
- **Secure uploads** — real MIME sniffing (not browser-supplied type), random filenames, PHP execution blocked inside the uploads folder
- **Supported formats** — PNG, WEBP, GIF, WEBM (max 2 MB each)

---

## Requirements

| Software | Version |
|---|---|
| XAMPP | 8.x (Apache + PHP 8.2+ + MariaDB) |
| PHP extensions | `pdo_mysql`, `fileinfo`, `curl`, `openssl` — all enabled by default in XAMPP |

---

## Installation

### 1. Clone or download the repository

```bash
git clone https://github.com/Three-Queens/Three_Queens_Upload.git
```

Copy the folder into your XAMPP htdocs directory:
```
C:\xampp\htdocs\Three_Queens_Upload\
```

### 2. Create `config.php`

**This file is not included in the repository** (it contains secrets). Create it manually:

```
C:\xampp\htdocs\Three_Queens_Upload\config.php
```

Paste in the following template and fill in every value:

```php
<?php
// ─── Discord OAuth ────────────────────────────────────────────────────────────
define('DISCORD_CLIENT_ID',     'YOUR_CLIENT_ID_HERE');
define('DISCORD_CLIENT_SECRET', 'YOUR_CLIENT_SECRET_HERE');
define('DISCORD_REDIRECT_URI',  'https://your-domain.com/auth.php');

// ─── Discord Webhook ──────────────────────────────────────────────────────────
define('DISCORD_WEBHOOK_URL', 'https://discord.com/api/webhooks/YOUR_WEBHOOK_HERE');

// ─── Admin Discord IDs ────────────────────────────────────────────────────────
// Add your Discord user ID (18-digit number) — right-click your name in Discord > Copy User ID
define('ADMIN_DISCORD_IDS', [
    'YOUR_DISCORD_USER_ID_HERE',
]);

// ─── MySQL ────────────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'three_queens_upload');
define('DB_USER', 'root');
define('DB_PASS', '');  // your MariaDB password

// ─── Upload limits ────────────────────────────────────────────────────────────
define('MAX_FILE_BYTES',     2 * 1024 * 1024);
define('RATE_LIMIT_MAX',     5);
define('RATE_LIMIT_SECONDS', 60);

define('ALLOWED_EXT', ['png', 'webp', 'gif', 'webm']);
define('MIME_MAP', [
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    'video/webm' => 'webm',
]);
```

### 3. Create a Discord Application

1. Go to [discord.com/developers/applications](https://discord.com/developers/applications)
2. Click **New Application** — give it a name (e.g. "Three Queens Media")
3. Go to **OAuth2 → General**
4. Copy the **Client ID** and **Client Secret** → paste into `config.php`
5. Under **Redirects**, click **Add Redirect** and enter exactly:
   ```
   https://your-domain.com/auth.php
   ```
6. Save changes

### 4. Create a Discord Webhook

1. Open your Discord server → **Server Settings → Integrations → Webhooks**
2. Click **New Webhook**, choose a channel (e.g. `#upload-logs`), give it a name
3. Click **Copy Webhook URL** → paste into `config.php` as `DISCORD_WEBHOOK_URL`

### 5. Get your Discord Admin ID

1. In Discord: **User Settings → Advanced → Enable Developer Mode**
2. Right-click your own username → **Copy User ID**
3. Paste it into `ADMIN_DISCORD_IDS` in `config.php`

### 6. Create the MySQL database

1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Click **New** in the left sidebar
3. Name the database `three_queens_upload`, collation `utf8mb4_unicode_ci` → **Create**
4. Select the new database → click **Import** at the top
5. Choose `schema.sql` from the project folder → **Go**

### 7. Configure Apache VirtualHost

Open `C:\xampp\apache\conf\extra\httpd-vhosts.conf` and add:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot "C:/xampp/htdocs/Three_Queens_Upload"
    <Directory "C:/xampp/htdocs/Three_Queens_Upload">
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

<VirtualHost *:443>
    ServerName your-domain.com
    DocumentRoot "C:/xampp/htdocs/Three_Queens_Upload"
    <Directory "C:/xampp/htdocs/Three_Queens_Upload">
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
    SSLEngine on
    SSLCertificateFile    "C:/xampp/apache/conf/ssl.crt/server.crt"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl.key/server.key"
</VirtualHost>
```

Make sure the vhosts include line is **uncommented** in `httpd.conf`:
```apache
Include conf/extra/httpd-vhosts.conf
```

Restart Apache from the XAMPP Control Panel.

### 8. Create the uploads folder

The `uploads/` folder must exist and be writable. It is included in the repo with only a `.htaccess` security file inside. If it's missing, create it manually:
```
C:\xampp\htdocs\Three_Queens_Upload\uploads\
```

---

## File structure

```
Three_Queens_Upload/
├── config.php          ← YOU CREATE THIS (not in git)
├── index.php           ← Main upload page (login gate)
├── auth.php            ← Discord OAuth callback
├── logout.php          ← Destroys session
├── library.php         ← Per-user upload gallery
├── admin.php           ← Admin ban/unban panel
├── upload.php          ← Upload endpoint (auth + rate limit + DB + webhook)
├── db.php              ← Database queries + webhook helpers
├── schema.sql          ← Import this in phpMyAdmin
├── styles.css
├── app.js
├── .htaccess           ← PHP upload limits
└── uploads/
    └── .htaccess       ← Blocks script execution inside uploads folder
```

---

## Admin panel

Visit `https://your-domain.com/admin.php` while logged in with a Discord account whose ID is in `ADMIN_DISCORD_IDS`.

From the panel you can:
- See all registered users, their upload count, and last login
- **Ban** a user with a reason — they are blocked at login and at upload time
- **Unban** a user — access is restored immediately
- All ban/unban actions are posted to your Discord webhook

---

## Updating

```bash
git pull
```

Then manually copy `config.php` back into `C:\xampp\htdocs\Three_Queens_Upload\` — it is never overwritten by git pulls since it's in `.gitignore`.

---

## Security notes

- `config.php` is in `.gitignore` — **never commit it**
- `uploads/.htaccess` disables PHP execution inside the uploads folder — even if a malicious file slipped through validation, it cannot run
- Filenames are randomised (`bin2hex(random_bytes(12))`) — no collisions, no path traversal
- All validation is server-side authoritative: extension allowlist + real MIME sniffing via `finfo`

---

## License

MIT — see `LICENSE`.
