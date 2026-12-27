-- Event photo gallery tables. Import into the aft_db database (phpMyAdmin > aft_db > Import).
CREATE TABLE IF NOT EXISTS albums (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    event_date     DATE NOT NULL,
    description    TEXT NOT NULL,
    venue          VARCHAR(200) DEFAULT NULL,
    cover_photo_id INT UNSIGNED DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_album_date (event_date, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS photos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    album_id     INT UNSIGNED NOT NULL,
    filename     VARCHAR(64) NOT NULL,
    thumb_name   VARCHAR(64) NOT NULL,
    caption      VARCHAR(300) DEFAULT NULL,
    width        SMALLINT UNSIGNED NOT NULL,
    height       SMALLINT UNSIGNED NOT NULL,
    size_bytes   INT UNSIGNED NOT NULL,
    over_target  TINYINT(1) NOT NULL DEFAULT 0,
    upload_token CHAR(36) NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_upload_token (upload_token),
    INDEX idx_photo_album (album_id, id),
    CONSTRAINT fk_photo_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Uploads the admin cancelled, so a file that arrives late is thrown away.
CREATE TABLE IF NOT EXISTS cancelled_uploads (
    upload_token CHAR(36) NOT NULL PRIMARY KEY,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
