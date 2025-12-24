-- Add user_addresses table to store pincode-based address details
-- Run this SQL to add address support for users

CREATE TABLE IF NOT EXISTS user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    post_office_name VARCHAR(255) NOT NULL,
    branch_type VARCHAR(50),
    delivery_status VARCHAR(50),
    circle VARCHAR(100),
    district VARCHAR(100),
    division VARCHAR(100),
    region VARCHAR(100),
    block VARCHAR(100),
    state VARCHAR(100),
    country VARCHAR(100) DEFAULT 'India',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_pincode (pincode),
    INDEX idx_district (district),
    INDEX idx_state (state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

