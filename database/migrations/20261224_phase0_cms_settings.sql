CREATE TABLE cms_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(191) NOT NULL,
    setting_group VARCHAR(100) NOT NULL,
    value_type VARCHAR(20) NOT NULL,
    value_json LONGTEXT NOT NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cms_settings_setting_key (setting_key),
    KEY idx_cms_settings_group_public (setting_group, is_public),
    KEY idx_cms_settings_updated_by (updated_by),
    CONSTRAINT chk_cms_settings_is_public
        CHECK (is_public IN (0, 1)),
    CONSTRAINT chk_cms_settings_value_type
        CHECK (value_type IN ('string', 'integer', 'decimal', 'boolean', 'json')),
    CONSTRAINT chk_cms_settings_value_json
        CHECK (JSON_VALID(value_json)),
    CONSTRAINT fk_cms_settings_updated_by
        FOREIGN KEY (updated_by) REFERENCES admins (id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cms_setting_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_id BIGINT UNSIGNED NULL,
    setting_key VARCHAR(191) NOT NULL,
    action_type VARCHAR(20) NOT NULL,
    old_value_json LONGTEXT NULL,
    new_value_json LONGTEXT NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_cms_setting_history_setting_created
        (setting_id, created_at),
    KEY idx_cms_setting_history_key_created
        (setting_key, created_at),
    KEY idx_cms_setting_history_changed_by (changed_by),
    CONSTRAINT chk_cms_setting_history_action
        CHECK (action_type IN ('create', 'update')),
    CONSTRAINT chk_cms_setting_history_old_json
        CHECK (old_value_json IS NULL OR JSON_VALID(old_value_json)),
    CONSTRAINT chk_cms_setting_history_new_json
        CHECK (JSON_VALID(new_value_json)),
    CONSTRAINT fk_cms_setting_history_setting
        FOREIGN KEY (setting_id) REFERENCES cms_settings (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_cms_setting_history_changed_by
        FOREIGN KEY (changed_by) REFERENCES admins (id)
        ON DELETE SET NULL
) ENGINE=InnoDB;
