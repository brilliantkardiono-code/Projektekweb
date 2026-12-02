CREATE TABLE IF NOT EXISTS password_reset_codes (
    user_id INT PRIMARY KEY,
    code_hash CHAR(64) NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_password_reset_admin
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE = InnoDB;
