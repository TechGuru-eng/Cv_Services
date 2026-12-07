CREATE TABLE IF NOT EXISTS saspay_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_type VARCHAR(30) NOT NULL,
 order_id BIGINT UNSIGNED NOT NULL,
 order_ref VARCHAR(100) NOT NULL,
 return_token CHAR(64) NOT NULL,
 checkout_session_id CHAR(36) NOT NULL,
 checkout_url VARCHAR(500) NOT NULL,
 transaction_id CHAR(36) DEFAULT NULL,
 transaction_reference VARCHAR(100) DEFAULT NULL,
 expected_amount DECIMAL(12,2) NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'XAF',
 status ENUM('PENDING','SUCCESS','FAILED','CANCELLED','REVIEW') NOT NULL DEFAULT 'PENDING',
 raw_create_response JSON DEFAULT NULL,
 raw_webhook JSON DEFAULT NULL,
 paid_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY checkout_session_id (checkout_session_id),
 UNIQUE KEY return_token (return_token),
 UNIQUE KEY transaction_id (transaction_id),
 KEY local_order (order_type,order_id),
 KEY order_ref (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saspay_webhook_deliveries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 delivery_key CHAR(64) NOT NULL,
 event_type VARCHAR(80) NOT NULL,
 body_hash CHAR(64) NOT NULL,
 processed_at DATETIME DEFAULT NULL,
 received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY delivery_key (delivery_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
