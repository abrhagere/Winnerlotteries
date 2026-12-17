-- Winner Lottery tables. The site creates these on the first visit
-- and copies writable/store/*.json into them once.
-- Import this in phpMyAdmin only if you want the empty tables first.

CREATE TABLE IF NOT EXISTS records (
    bucket VARCHAR(32) NOT NULL,
    row_id INT UNSIGNED NOT NULL,
    body LONGTEXT NOT NULL,
    PRIMARY KEY (bucket, row_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
    name VARCHAR(32) NOT NULL,
    body LONGTEXT NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS store_meta (
    name VARCHAR(64) NOT NULL,
    value VARCHAR(255) NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
