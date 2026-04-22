-- Three Queens Image Uploader — MySQL schema
-- Import this in phpMyAdmin: select your DB, then Import > choose this file.

CREATE TABLE IF NOT EXISTS `users` (
    `discord_id`    VARCHAR(20)  NOT NULL,
    `username`      VARCHAR(100) NOT NULL,
    `avatar_url`    VARCHAR(255) NOT NULL DEFAULT '',
    `banned`        TINYINT(1)   NOT NULL DEFAULT 0,
    `ban_reason`    VARCHAR(255)          DEFAULT NULL,
    `banned_at`     DATETIME              DEFAULT NULL,
    `banned_by_id`  VARCHAR(20)           DEFAULT NULL,
    `banned_by_name` VARCHAR(100)         DEFAULT NULL,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_login`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`discord_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `uploads` (
    `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `discord_id`    VARCHAR(20)   NOT NULL,
    `filename`      VARCHAR(100)  NOT NULL,
    `original_name` VARCHAR(255)  NOT NULL,
    `mime_type`     VARCHAR(50)   NOT NULL,
    `size_bytes`    INT UNSIGNED  NOT NULL,
    `uploaded_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_discord`  (`discord_id`),
    INDEX `idx_uploaded` (`uploaded_at`),
    CONSTRAINT `fk_uploads_user`
        FOREIGN KEY (`discord_id`) REFERENCES `users` (`discord_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
