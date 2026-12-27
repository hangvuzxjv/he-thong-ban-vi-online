-- TV STORE V3. Back up first. Existing V2 schema + anti-fraud required.
SET NAMES utf8mb4;
SET @tv_old_mode=@@SESSION.sql_mode;
SET SESSION sql_mode=CONCAT_WS(',',NULLIF(@tv_old_mode,''),'STRICT_ALL_TABLES');
ALTER TABLE orders
 MODIFY status ENUM('pending','confirmed','completed','cancelled','packing','shipping','delivered','delivery_failed','returning','returned') NOT NULL DEFAULT 'pending',
 MODIFY payment_status ENUM('unpaid','paid','refunded','refund_pending','failed','awaiting') NOT NULL DEFAULT 'unpaid';
CREATE TABLE IF NOT EXISTS order_workflow (
 order_id INT NOT NULL PRIMARY KEY, revision INT UNSIGNED NOT NULL DEFAULT 0,
 cancellation VARCHAR(500) DEFAULT NULL, engraving VARCHAR(16) NOT NULL DEFAULT '',
 attempts INT UNSIGNED NOT NULL DEFAULT 0, carrier VARCHAR(100), tracking VARCHAR(100), eta DATE,
 failure VARCHAR(100), CONSTRAINT fk_tv_work_order FOREIGN KEY(order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS order_workflow_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, actor INT NULL,
 previous_state VARCHAR(32) NOT NULL, next_state VARCHAR(32) NOT NULL,
 label VARCHAR(255) NOT NULL, internal_data TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_tv_events(order_id,id), CONSTRAINT fk_tv_event_order FOREIGN KEY(order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SET SESSION sql_mode=@tv_old_mode;
