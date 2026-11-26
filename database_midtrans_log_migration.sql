CREATE TABLE IF NOT EXISTS midtrans_log (
    log_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    order_id VARCHAR(255) NULL,
    transaction_id VARCHAR(100) NULL,
    transaction_status VARCHAR(50) NULL,
    payment_type VARCHAR(50) NULL,
    signature_valid TINYINT(1) NULL,
    matched_order_id INT NULL,
    outcome ENUM('success', 'error') NOT NULL,
    http_status SMALLINT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    PRIMARY KEY (log_id),
    KEY idx_midtrans_log_order_id (order_id),
    KEY idx_midtrans_log_received_at (received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
