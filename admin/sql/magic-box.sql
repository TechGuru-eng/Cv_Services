-- Additive migration: existing HireMe MySQL database, MySQL 8 / MariaDB.
CREATE TABLE IF NOT EXISTS magic_box_editions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 month_key CHAR(7) NOT NULL UNIQUE,
 name VARCHAR(120) NOT NULL,
 price INT UNSIGNED NOT NULL DEFAULT 5000,
 capacity INT UNSIGNED NOT NULL DEFAULT 10,
 status ENUM('draft','open','closed') NOT NULL DEFAULT 'draft',
 product_id VARCHAR(80) NOT NULL DEFAULT '',
 whatsapp VARCHAR(20) NOT NULL DEFAULT '',
 rights_confirmed TINYINT NOT NULL DEFAULT 0,
 copy TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS magic_box_customers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(254) NOT NULL UNIQUE,
 name VARCHAR(110) NOT NULL,
 phone VARCHAR(20) NOT NULL,
 country CHAR(2) NOT NULL,
 marketing_consent TINYINT NOT NULL DEFAULT 0,
 consent_at DATETIME NOT NULL,
 marketing_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS magic_box_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reference VARCHAR(40) NOT NULL UNIQUE,
 customer_id BIGINT UNSIGNED NOT NULL,
 edition_id BIGINT UNSIGNED NOT NULL,
 access_hash CHAR(64) NOT NULL,
 idempotency_key CHAR(64) NOT NULL UNIQUE,
 amount INT UNSIGNED NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'XAF',
 product_id VARCHAR(80) NOT NULL,
 payment_status ENUM('reserved','initiating','pending','paid','failed','review') NOT NULL DEFAULT 'reserved',
 provider_state VARCHAR(30) NULL,
 sale_id VARCHAR(80) NULL UNIQUE,
 checkout_url TEXT NULL,
 verified_at DATETIME NULL,
 checked_at DATETIME NULL,
 fulfillment ENUM('pending','whatsapp_contacted','products_delivered','completed') NOT NULL DEFAULT 'pending',
 delivered_at DATETIME NULL,
 premium_at DATETIME NULL,
 premium_expires_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY customer_edition(customer_id,edition_id),
 KEY edition_status(edition_id,payment_status),
 FOREIGN KEY(customer_id) REFERENCES magic_box_customers(id),
 FOREIGN KEY(edition_id) REFERENCES magic_box_editions(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS magic_box_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 visitor CHAR(64) NOT NULL,
 event VARCHAR(40) NOT NULL,
 order_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY event_date(event,created_at), KEY visitor_date(visitor,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS magic_box_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 action VARCHAR(60) NOT NULL,
 actor VARCHAR(120) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES magic_box_orders(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS magic_box_products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 edition_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(200) NOT NULL,
 price INT UNSIGNED NOT NULL,
 image VARCHAR(1000) NOT NULL,
 description TEXT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 active TINYINT NOT NULL DEFAULT 1,
 FOREIGN KEY(edition_id) REFERENCES magic_box_editions(id)
) ENGINE=InnoDB;
