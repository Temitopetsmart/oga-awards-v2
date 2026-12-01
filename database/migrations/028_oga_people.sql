
CREATE TABLE oga_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edition_id BIGINT UNSIGNED NULL,

    slug VARCHAR(120) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    title VARCHAR(120) NOT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'Representative',

    photo_path VARCHAR(255) NULL,
    excerpt VARCHAR(500) NULL,
    biography LONGTEXT NULL,
    message LONGTEXT NULL,

    meta_title VARCHAR(180) NULL,
    meta_description VARCHAR(300) NULL,

    featured TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,

    status ENUM('draft', 'published', 'hidden')
        NOT NULL DEFAULT 'draft',

    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_oga_profiles_slug (slug),
    KEY ix_oga_profiles_public (status, sort_order),
    KEY ix_oga_profiles_edition (edition_id),

    CONSTRAINT fk_oga_profiles_edition
        FOREIGN KEY (edition_id) REFERENCES editions(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_oga_profiles_created_by
        FOREIGN KEY (created_by) REFERENCES people(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_oga_profiles_updated_by
        FOREIGN KEY (updated_by) REFERENCES people(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;
