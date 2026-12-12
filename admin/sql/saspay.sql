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

-- Site-side idempotency for repeated submissions of one checkout intent.
-- SasPay checkout sessions do not support the Idempotency-Key header.
CREATE TABLE IF NOT EXISTS saspay_checkout_intents (
 intent_key CHAR(36) NOT NULL PRIMARY KEY,
 request_hash CHAR(64) NOT NULL,
 order_ref VARCHAR(100) NOT NULL,
 checkout_url VARCHAR(500) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY intent_order_ref (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Private operational diagnostics for failed checkout creation. No customer data or credentials.
CREATE TABLE IF NOT EXISTS saspay_checkout_errors (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 incident_id CHAR(36) NOT NULL,
 phase VARCHAR(40) NOT NULL,
 error_class VARCHAR(120) NOT NULL,
 error_message VARCHAR(1000) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY checkout_error_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
