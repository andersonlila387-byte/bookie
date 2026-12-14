<?php
/* The page builder: the media library (who uploaded which picture) and past versions of pages. */
return function (): void {
    db()->exec('CREATE TABLE IF NOT EXISTS media (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NOT NULL,
        path VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY (tenant_id, path),
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    db()->exec('CREATE TABLE IF NOT EXISTS page_revisions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NOT NULL,
        page_id INT UNSIGNED NOT NULL,
        data MEDIUMTEXT NOT NULL,
        created_at DATETIME NOT NULL,
        KEY (page_id, id),
        FOREIGN KEY (page_id) REFERENCES site_pages(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
};
