-- Furniture Inventory and Stock Management System
-- Database schema and seed data for MariaDB 10.4+ (XAMPP) / MySQL 8.0.16+
-- All timestamps are stored in UTC. The report time zone setting only changes how they are displayed.

DROP DATABASE IF EXISTS furniture_inventory;
CREATE DATABASE furniture_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE furniture_inventory;
SET time_zone = '+00:00';

CREATE TABLE roles (
  role_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_name VARCHAR(30) NOT NULL,
  PRIMARY KEY (role_id),
  UNIQUE KEY uk_roles_name (role_name),
  CONSTRAINT ck_roles_name CHECK (role_name IN ('Administrator','Store Manager','Stock Clerk'))
) ENGINE=InnoDB;

CREATE TABLE users (
  user_id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id        BIGINT UNSIGNED NOT NULL,
  full_name      VARCHAR(120) NOT NULL,
  email          VARCHAR(254) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  password_version INT UNSIGNED NOT NULL DEFAULT 0,
  account_status VARCHAR(10) NOT NULL DEFAULT 'Active',
  failed_sign_ins INT UNSIGNED NOT NULL DEFAULT 0,  -- DEF-02: wrong passwords in a row
  sign_in_locked_until DATETIME NULL,              -- DEF-02: temporary lock end (UTC)
  PRIMARY KEY (user_id),
  UNIQUE KEY uk_users_email (email),
  KEY ix_users_role (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (role_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT ck_users_status CHECK (account_status IN ('Active','Inactive'))
) ENGINE=InnoDB;

CREATE TABLE application_settings (
  setting_id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  setting_name       VARCHAR(100) NOT NULL,
  setting_value      TEXT NOT NULL,
  updated_by_user_id BIGINT UNSIGNED NOT NULL,
  updated_at         DATETIME NOT NULL,
  PRIMARY KEY (setting_id),
  UNIQUE KEY uk_settings_name (setting_name),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE audit_records (
  audit_id    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     BIGINT UNSIGNED NOT NULL,
  action      VARCHAR(80) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id   BIGINT UNSIGNED NOT NULL,
  outcome     VARCHAR(10) NOT NULL,
  details     VARCHAR(255) NULL,
  recorded_at DATETIME NOT NULL,
  PRIMARY KEY (audit_id),
  KEY ix_audit_entity (entity_type, recorded_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT ck_audit_outcome CHECK (outcome IN ('Success','Denied'))
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name VARCHAR(100) NOT NULL,
  active        BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (category_id),
  UNIQUE KEY uk_categories_name (category_name)
) ENGINE=InnoDB;

CREATE TABLE furniture_products (
  product_id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id         BIGINT UNSIGNED NOT NULL,
  product_code        VARCHAR(50) NOT NULL,
  product_name        VARCHAR(150) NOT NULL,
  price               DECIMAL(12,2) NOT NULL,
  current_quantity    INT NOT NULL DEFAULT 0,
  minimum_stock_level INT NOT NULL DEFAULT 0,
  stock_revision      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status              VARCHAR(10) NOT NULL DEFAULT 'Active',
  PRIMARY KEY (product_id),
  UNIQUE KEY uk_products_code (product_code),
  KEY ix_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (category_id) ON DELETE RESTRICT,
  CONSTRAINT ck_products_price CHECK (price >= 0),
  CONSTRAINT ck_products_qty CHECK (current_quantity >= 0),
  CONSTRAINT ck_products_min CHECK (minimum_stock_level >= 0),
  CONSTRAINT ck_products_status CHECK (status IN ('Active','Archived'))
) ENGINE=InnoDB;

CREATE TABLE physical_counts (
  count_id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id              BIGINT UNSIGNED NOT NULL,
  submitted_by_user_id    BIGINT UNSIGNED NOT NULL,
  recorded_quantity       INT NOT NULL,
  counted_quantity        INT NOT NULL,
  recorded_stock_revision BIGINT UNSIGNED NOT NULL,
  submitted_at            DATETIME NOT NULL,
  status                  VARCHAR(20) NOT NULL DEFAULT 'Pending',
  note                    TEXT NULL,
  PRIMARY KEY (count_id),
  KEY ix_counts_status (status, submitted_at),
  KEY ix_counts_submitter (submitted_by_user_id),
  CONSTRAINT fk_counts_product FOREIGN KEY (product_id) REFERENCES furniture_products (product_id) ON DELETE RESTRICT,
  CONSTRAINT fk_counts_user FOREIGN KEY (submitted_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT ck_counts_qty CHECK (recorded_quantity >= 0 AND counted_quantity >= 0),
  CONSTRAINT ck_counts_status CHECK (status IN ('Pending','Approved','Rejected','Requires recount'))
) ENGINE=InnoDB;

CREATE TABLE count_decisions (
  decision_id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  count_id            BIGINT UNSIGNED NOT NULL,
  reviewed_by_user_id BIGINT UNSIGNED NOT NULL,
  decision_type       VARCHAR(10) NOT NULL,
  reason              TEXT NOT NULL,
  decided_at          DATETIME NOT NULL,
  PRIMARY KEY (decision_id),
  UNIQUE KEY uk_decisions_count (count_id),
  CONSTRAINT fk_decisions_count FOREIGN KEY (count_id) REFERENCES physical_counts (count_id) ON DELETE RESTRICT,
  CONSTRAINT fk_decisions_user FOREIGN KEY (reviewed_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT ck_decisions_type CHECK (decision_type IN ('Approved','Rejected'))
) ENGINE=InnoDB;

-- adjustment_requests and stock_movements reference each other, so the
-- request -> movement (original_movement_id) key is added after both exist.
CREATE TABLE adjustment_requests (
  request_id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id               BIGINT UNSIGNED NOT NULL,
  requested_by_user_id     BIGINT UNSIGNED NOT NULL,
  request_type             VARCHAR(10) NOT NULL,
  reason_code              VARCHAR(30) NOT NULL,
  original_movement_id     BIGINT UNSIGNED NULL,
  proposed_quantity_change INT NOT NULL,
  explanation              TEXT NOT NULL,
  recorded_stock_revision  BIGINT UNSIGNED NOT NULL,
  submitted_at             DATETIME NOT NULL,
  status                   VARCHAR(10) NOT NULL DEFAULT 'Pending',
  reviewed_by_user_id      BIGINT UNSIGNED NULL,
  decision_reason          TEXT NULL,
  decided_at               DATETIME NULL,
  PRIMARY KEY (request_id),
  KEY ix_requests_status (status, submitted_at),
  KEY ix_requests_requester (requested_by_user_id),
  KEY ix_requests_original (original_movement_id),
  CONSTRAINT fk_requests_product FOREIGN KEY (product_id) REFERENCES furniture_products (product_id) ON DELETE RESTRICT,
  CONSTRAINT fk_requests_requester FOREIGN KEY (requested_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_requests_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT ck_requests_type CHECK (request_type IN ('Correction','Write-off')),
  CONSTRAINT ck_requests_reason CHECK (reason_code IN ('Data Entry Error','Damaged Goods','Lost Stock')),
  CONSTRAINT ck_requests_change CHECK (proposed_quantity_change <> 0 AND (request_type <> 'Write-off' OR proposed_quantity_change < 0)),
  CONSTRAINT ck_requests_source CHECK ((request_type = 'Correction') = (original_movement_id IS NOT NULL)),
  CONSTRAINT ck_requests_status CHECK (status IN ('Pending','Approved','Rejected','Stale'))
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  movement_id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id            BIGINT UNSIGNED NOT NULL,
  recorded_by_user_id   BIGINT UNSIGNED NOT NULL,
  decision_id           BIGINT UNSIGNED NULL,
  adjustment_request_id BIGINT UNSIGNED NULL,
  movement_type         VARCHAR(10) NOT NULL,
  quantity_change       INT NOT NULL,
  transaction_date      DATETIME NOT NULL,
  recorded_at           DATETIME NOT NULL,
  reason_or_reference   VARCHAR(255) NOT NULL,
  PRIMARY KEY (movement_id),
  UNIQUE KEY uk_movements_decision (decision_id),
  UNIQUE KEY uk_movements_request (adjustment_request_id),
  KEY ix_movements_product_date (product_id, transaction_date),
  KEY ix_movements_user (recorded_by_user_id, transaction_date),
  CONSTRAINT fk_movements_product FOREIGN KEY (product_id) REFERENCES furniture_products (product_id) ON DELETE RESTRICT,
  CONSTRAINT fk_movements_user FOREIGN KEY (recorded_by_user_id) REFERENCES users (user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_movements_decision FOREIGN KEY (decision_id) REFERENCES count_decisions (decision_id) ON DELETE RESTRICT,
  CONSTRAINT fk_movements_request FOREIGN KEY (adjustment_request_id) REFERENCES adjustment_requests (request_id) ON DELETE RESTRICT,
  CONSTRAINT ck_movements_type CHECK (movement_type IN ('Incoming','Outgoing','Adjustment')),
  CONSTRAINT ck_movements_sign CHECK (
       (movement_type = 'Incoming'   AND quantity_change > 0)
    OR (movement_type = 'Outgoing'   AND quantity_change < 0)
    OR (movement_type = 'Adjustment' AND quantity_change <> 0)),
  CONSTRAINT ck_movements_source CHECK (
       (movement_type IN ('Incoming','Outgoing') AND decision_id IS NULL AND adjustment_request_id IS NULL)
    OR (movement_type = 'Adjustment' AND ((decision_id IS NULL) <> (adjustment_request_id IS NULL))))
) ENGINE=InnoDB;

ALTER TABLE adjustment_requests
  ADD CONSTRAINT fk_requests_original FOREIGN KEY (original_movement_id) REFERENCES stock_movements (movement_id) ON DELETE RESTRICT;

-- ---------------------------------------------------------------------------
-- Seed data (fictional example business). Passwords:
--   Administrator  leila@furnitureco.example   Admin123!
--   Store Manager  rana@furnitureco.example    Manager123!  (also karim@...)
--   Stock Clerk    samir@furnitureco.example   Clerk123!    (also huda@..., tariq@...)
-- Change every password after the first sign-in.
-- ---------------------------------------------------------------------------
INSERT INTO roles (role_id, role_name) VALUES (1,'Administrator'),(2,'Store Manager'),(3,'Stock Clerk');

INSERT INTO users (user_id, role_id, full_name, email, password_hash, account_status) VALUES
 (1,1,'Leila Mansour','leila@furnitureco.example','$2y$10$5xFItdt6NEb85qDowmM4LezxZtOG5yMMJSK9ORubkwCRzR0Jcpcxm','Active'),
 (2,2,'Karim Odeh','karim@furnitureco.example','$2y$10$U07ykKd9keqqdSreRQ0NTucLaqz4DxBgOKYv9Fdiy8OuhF7IeXmna','Active'),
 (3,2,'Rana Haddad','rana@furnitureco.example','$2y$10$U07ykKd9keqqdSreRQ0NTucLaqz4DxBgOKYv9Fdiy8OuhF7IeXmna','Active'),
 (4,3,'Omar Saleh','omar@furnitureco.example','$2y$10$EIAyRcBY3YqUc5qx.OPPZeEr6ga7uR.fXGyxCL.JoLQpn5NVwxLja','Inactive'),
 (5,3,'Huda Khalil','huda@furnitureco.example','$2y$10$EIAyRcBY3YqUc5qx.OPPZeEr6ga7uR.fXGyxCL.JoLQpn5NVwxLja','Active'),
 (6,3,'Tariq Amin','tariq@furnitureco.example','$2y$10$EIAyRcBY3YqUc5qx.OPPZeEr6ga7uR.fXGyxCL.JoLQpn5NVwxLja','Active'),
 (7,3,'Samir Nasser','samir@furnitureco.example','$2y$10$EIAyRcBY3YqUc5qx.OPPZeEr6ga7uR.fXGyxCL.JoLQpn5NVwxLja','Active');

INSERT INTO application_settings (setting_name, setting_value, updated_by_user_id, updated_at) VALUES
 ('business_name','Furniture Co.',1,'2026-11-01 08:00:00'),
 ('report_time_zone','Asia/Amman',1,'2026-11-01 08:00:00'),
 ('review_age_days','2',1,'2026-11-01 08:00:00'),
 ('idle_timeout_minutes','30',1,'2026-11-01 08:00:00');

INSERT INTO categories (category_id, category_name) VALUES (1,'Dining'),(2,'Living'),(3,'Office'),(4,'Bedroom'),(5,'Outdoor');

INSERT INTO furniture_products (product_id, category_id, product_code, product_name, price, minimum_stock_level, status) VALUES
 (1,1,'FUR-101','Oak dining table',210.00,5,'Active'),
 (2,1,'FUR-105','Oak sideboard',320.00,2,'Active'),
 (3,2,'FUR-204','Linen sofa',340.00,4,'Active'),
 (4,2,'FUR-210','Leather armchair',260.00,3,'Active'),
 (5,2,'FUR-215','Coffee table',95.00,4,'Active'),
 (6,3,'FUR-318','Walnut desk',275.00,3,'Active'),
 (7,3,'FUR-320','Office chair',120.00,6,'Active'),
 (8,3,'FUR-325','Bookcase',150.00,3,'Active'),
 (9,1,'FUR-422','Dining chair',45.00,6,'Active'),
 (10,4,'FUR-501','Wardrobe',480.00,2,'Active'),
 (11,4,'FUR-505','Double bed frame',390.00,2,'Active'),
 (12,4,'FUR-510','Bedside table',70.00,4,'Active'),
 (13,2,'FUR-430','Display lamp',40.00,0,'Active'),
 (14,2,'FUR-610','Rattan side table',60.00,2,'Active');

-- Opening stock is recorded as Incoming movements (FR7 rule), then November activity.
INSERT INTO stock_movements (product_id, recorded_by_user_id, movement_type, quantity_change, transaction_date, recorded_at, reason_or_reference) VALUES
 (1,5,'Incoming',12,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (2,5,'Incoming',6,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (3,5,'Incoming',5,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (4,5,'Incoming',8,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (5,5,'Incoming',9,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (6,5,'Incoming',7,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (7,5,'Incoming',15,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (8,5,'Incoming',4,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (9,5,'Incoming',24,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (10,5,'Incoming',3,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (11,5,'Incoming',5,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (12,5,'Incoming',2,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (13,5,'Incoming',2,'2026-11-02 06:00:00','2026-11-02 06:05:00','Opening stock'),
 (13,7,'Outgoing',-2,'2026-11-05 09:30:00','2026-11-05 09:31:00','Order 96 (last units)'),
 (9,7,'Outgoing',-12,'2026-11-09 10:15:00','2026-11-09 10:16:00','Order 98'),
 (3,7,'Outgoing',-1,'2026-11-12 13:40:00','2026-11-12 13:41:00','Order 99'),
 (1,5,'Outgoing',-2,'2026-11-16 08:20:00','2026-11-16 08:22:00','Order 101'),
 (7,5,'Outgoing',-4,'2026-11-18 11:00:00','2026-11-18 11:02:00','Order 102'),
 (7,7,'Incoming',5,'2026-11-20 07:45:00','2026-11-20 07:47:00','Delivery note 77'),
 (9,7,'Outgoing',-10,'2026-11-23 12:10:00','2026-11-23 12:11:00','Order 103'),
 (5,6,'Outgoing',-3,'2026-11-26 14:30:00','2026-11-26 14:31:00','Order 105'),
 (3,7,'Outgoing',-1,'2026-12-01 06:55:00','2026-12-01 06:56:00','Order 104');

-- Balances and revisions are derived from the movements so the seed is consistent.
UPDATE furniture_products p
   SET current_quantity = (SELECT COALESCE(SUM(m.quantity_change),0) FROM stock_movements m WHERE m.product_id = p.product_id),
       stock_revision   = (SELECT COUNT(*) FROM stock_movements m WHERE m.product_id = p.product_id);

-- The display lamp is discontinued: zero stock with history, so it is archived rather than deleted.
UPDATE furniture_products SET status = 'Archived' WHERE product_id = 13;

-- One request that has waited several days, so the review-ageing highlight (FR29) can be seen.
INSERT INTO adjustment_requests (product_id, requested_by_user_id, request_type, reason_code, original_movement_id, proposed_quantity_change,
  explanation, recorded_stock_revision, submitted_at, status) VALUES
 (4,6,'Write-off','Damaged Goods',NULL,-1,'Torn seat found when unpacking for display; photo kept in the stock-room folder.',1,'2026-12-07 09:20:00','Pending');

INSERT INTO audit_records (user_id, action, entity_type, entity_id, outcome, details, recorded_at) VALUES
 (1,'Create user','user',7,'Success','Samir Nasser, Stock Clerk','2026-11-01 08:10:00'),
 (1,'Deactivate user','user',4,'Success','Omar Saleh left the business','2026-11-28 09:00:00'),
 (3,'Archive product','product',13,'Success','FUR-430 Display lamp','2026-11-06 10:00:00'),
 (6,'Request write-off','request',1,'Success','FUR-210 −1, Damaged Goods','2026-12-07 09:20:00');
