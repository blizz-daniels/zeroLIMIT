CREATE TABLE IF NOT EXISTS promotions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    message VARCHAR(300) NOT NULL DEFAULT '',
    discount_bps SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    delivery_offer ENUM('none','code','automatic') NOT NULL DEFAULT 'none',
    starts_on DATE NULL,
    ends_on DATE NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    announced TINYINT(1) NOT NULL DEFAULT 1,
    seed_key VARCHAR(40) NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_purchase_options (
    product_id INT UNSIGNED PRIMARY KEY,
    delivery_mode ENUM('free','paid','pickup') NOT NULL DEFAULT 'free',
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    coupons_enabled TINYINT(1) NOT NULL DEFAULT 1,
    coupon_id INT UNSIGNED NULL,
    CONSTRAINT fk_options_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_options_coupon FOREIGN KEY (coupon_id) REFERENCES promotions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_purchase_details (
    order_id INT UNSIGNED PRIMARY KEY,
    coupon_code VARCHAR(32) NULL,
    coupon_discount DECIMAL(10,2) NOT NULL DEFAULT 0,
    fulfillment ENUM('delivery','pickup','mixed') NOT NULL DEFAULT 'delivery',
    pickup_items JSON NULL,
    CONSTRAINT fk_purchase_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO promotions
    (code,title,discount_bps,delivery_offer,starts_on,ends_on,seed_key)
VALUES ('DECEMBER20','December at JOAM',2000,'automatic','2026-12-01','2026-12-31','december-2026');
