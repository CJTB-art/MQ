-- Admin-managed chamber problems table
CREATE TABLE IF NOT EXISTS chamber_problems (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chamber ENUM('Music','Nature','Fire','Water','Space') NOT NULL,
    level_order INT NOT NULL DEFAULT 1,
    level_name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 1,
    problem_text TEXT NOT NULL,
    choices_json LONGTEXT NOT NULL,
    correct_answer VARCHAR(255) NOT NULL,
    hints_json LONGTEXT NULL,
    concept VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    updated_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cp_chamber_level (chamber, level_order, sort_order, id),
    INDEX idx_cp_active (is_active),
    CONSTRAINT fk_cp_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_cp_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
