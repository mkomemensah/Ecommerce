-- =====================================================================
-- POOKIES e-commerce schema for a SHARED database (school server).
-- Every table starts with pookies_ so it cannot clash with other work in the same database.
-- Import with phpMyAdmin: select YOUR database -> Import. It does not create, drop or touch any
-- database, and it only creates tables named pookies_*.
-- Every table is created as utf8mb4 / utf8mb4_unicode_ci to match the app's connection,
-- whatever the database default is.
-- Timestamps are stored in UTC, which equals Africa/Accra (GMT, no DST).
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- users & accounts
-- ---------------------------------------------------------------------
CREATE TABLE pookies_users (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name         VARCHAR(80)  NOT NULL,
  last_name          VARCHAR(80)  NOT NULL,
  email              VARCHAR(190) NOT NULL,
  phone              VARCHAR(20)  NOT NULL COMMENT 'normalised +233XXXXXXXXX',
  password_hash      VARCHAR(255) NOT NULL,
  role               ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  status             ENUM('active','suspended') NOT NULL DEFAULT 'active',
  is_demo            TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = generated demo account, removable',
  email_verified_at  DATETIME NULL,
  terms_accepted_at  DATETIME NULL,
  last_login_at      DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_login_attempts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email       VARCHAR(190) NOT NULL,
  ip_address  VARCHAR(45)  NOT NULL,
  was_success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_email_time (email, attempted_at),
  KEY idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_email_verification_tokens (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL COMMENT 'sha256 of the emailed token',
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evt_hash (token_hash),
  KEY idx_evt_user (user_id),
  CONSTRAINT pookies_fk_evt_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_password_reset_tokens (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_prt_hash (token_hash),
  KEY idx_prt_user (user_id),
  CONSTRAINT pookies_fk_prt_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- delivery settings (addresses and orders need these)
-- ---------------------------------------------------------------------
CREATE TABLE pookies_delivery_zones (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  fee         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_zone_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_delivery_slots (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  label      VARCHAR(60) NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL,
  max_orders INT UNSIGNED NOT NULL DEFAULT 10 COMMENT 'slot capacity per day',
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slot_times (start_time, end_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_delivery_closures (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  closure_date DATE NOT NULL,
  closure_type ENUM('closure','holiday') NOT NULL DEFAULT 'closure',
  reason       VARCHAR(190) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_closure_date (closure_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_settings (
  setting_key   VARCHAR(80) NOT NULL,
  setting_value VARCHAR(500) NOT NULL,
  description   VARCHAR(255) NULL,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_customer_addresses (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NOT NULL,
  label          VARCHAR(60) NOT NULL DEFAULT 'Home',
  recipient_name VARCHAR(160) NOT NULL,
  phone          VARCHAR(20) NOT NULL,
  address_line   VARCHAR(255) NOT NULL,
  area           VARCHAR(120) NULL,
  city           VARCHAR(120) NOT NULL DEFAULT 'Accra',
  landmark       VARCHAR(190) NULL,
  zone_id        INT UNSIGNED NULL,
  is_default     TINYINT(1) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_addr_user (user_id),
  CONSTRAINT pookies_fk_addr_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_addr_zone FOREIGN KEY (zone_id) REFERENCES pookies_delivery_zones(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- catalogue
-- ---------------------------------------------------------------------
CREATE TABLE pookies_brands (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  slug        VARCHAR(140) NOT NULL,
  description TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at  DATETIME NULL COMMENT 'safe delete: hidden + restorable',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brand_slug (slug),
  UNIQUE KEY uq_brand_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL,
  slug        VARCHAR(140) NOT NULL,
  description VARCHAR(255) NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at  DATETIME NULL COMMENT 'safe delete: hidden + restorable',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_slug (slug),
  UNIQUE KEY uq_cat_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_products (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id               INT UNSIGNED NULL,
  sku                    VARCHAR(40) NOT NULL,
  name                   VARCHAR(160) NOT NULL,
  slug                   VARCHAR(180) NOT NULL,
  short_description      VARCHAR(255) NULL,
  description            TEXT NULL,
  ingredients            TEXT NULL,
  allergens              VARCHAR(255) NULL,
  flavour_notes          VARCHAR(255) NULL,
  texture_notes          VARCHAR(255) NULL,
  price                  DECIMAL(10,2) NOT NULL,
  box_surcharge          DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'extra charge when this flavour is placed in a Cookie Lab box (premium flavours)',
  stock_qty              INT NOT NULL DEFAULT 0,
  low_stock_threshold    INT NOT NULL DEFAULT 10,
  primary_image          VARCHAR(255) NULL,
  is_active              TINYINT(1) NOT NULL DEFAULT 1,
  is_featured            TINYINT(1) NOT NULL DEFAULT 0,
  is_cookie_lab_eligible TINYINT(1) NOT NULL DEFAULT 1,
  is_limited_edition     TINYINT(1) NOT NULL DEFAULT 0,
  limited_starts_at      DATETIME NULL,
  limited_ends_at        DATETIME NULL,
  limited_quantity       INT NULL COMMENT 'total limited run; NULL = unlimited',
  limited_sold           INT NOT NULL DEFAULT 0,
  deleted_at  DATETIME NULL COMMENT 'safe delete: hidden + restorable',
  created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_sku (sku),
  UNIQUE KEY uq_product_slug (slug),
  KEY idx_product_active_feat (is_active, is_featured),
  KEY idx_product_price (price),
  KEY idx_product_brand (brand_id),
  FULLTEXT KEY ft_product_search (name, short_description, description, flavour_notes),
  CONSTRAINT pookies_fk_product_brand FOREIGN KEY (brand_id) REFERENCES pookies_brands(id) ON DELETE SET NULL,
  CONSTRAINT chk_product_price CHECK (price >= 0),
  CONSTRAINT chk_product_stock CHECK (stock_qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_product_categories (
  product_id  INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, category_id),
  KEY idx_pc_category (category_id),
  CONSTRAINT pookies_fk_pc_product  FOREIGN KEY (product_id)  REFERENCES pookies_products(id)   ON DELETE CASCADE,
  CONSTRAINT pookies_fk_pc_category FOREIGN KEY (category_id) REFERENCES pookies_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_dietary_attributes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(80) NOT NULL,
  slug        VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_diet_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_product_dietary_attributes (
  product_id   INT UNSIGNED NOT NULL,
  attribute_id INT UNSIGNED NOT NULL,
  is_verified  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'only verified attributes are shown/filtered',
  PRIMARY KEY (product_id, attribute_id),
  KEY idx_pda_attr (attribute_id),
  CONSTRAINT pookies_fk_pda_product FOREIGN KEY (product_id)   REFERENCES pookies_products(id)           ON DELETE CASCADE,
  CONSTRAINT pookies_fk_pda_attr    FOREIGN KEY (attribute_id) REFERENCES pookies_dietary_attributes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_product_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text   VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_pi_product (product_id),
  CONSTRAINT pookies_fk_pi_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- one row per cookie: taste scores 0-5 for the flavour finder
CREATE TABLE pookies_flavour_attributes (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id      INT UNSIGNED NOT NULL,
  chocolate_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  chocolate_type  SET('milk','dark','white') NULL,
  fruity_level    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  nutty_level     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  classic_level   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  sweetness_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  richness_level  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  texture         ENUM('chewy','gooey','crispy','soft') NOT NULL DEFAULT 'chewy',
  PRIMARY KEY (id),
  UNIQUE KEY uq_fa_product (product_id),
  CONSTRAINT pookies_fk_fa_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_inventory_movements (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id      INT UNSIGNED NOT NULL,
  movement_type   ENUM('initial','restock','sale','adjustment','return','cancellation') NOT NULL,
  quantity_change INT NOT NULL COMMENT 'negative = stock out',
  quantity_after  INT NOT NULL,
  reference_type  VARCHAR(40) NULL,
  reference_id    INT UNSIGNED NULL,
  note            VARCHAR(255) NULL,
  created_by      INT UNSIGNED NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_im_product_time (product_id, created_at),
  KEY idx_im_reference (reference_type, reference_id),
  CONSTRAINT pookies_fk_im_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_im_user    FOREIGN KEY (created_by) REFERENCES pookies_users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cookie lab (custom boxes)
-- ---------------------------------------------------------------------
CREATE TABLE pookies_box_sizes (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quantity  INT UNSIGNED NOT NULL COMMENT 'cookies per box',
  name      VARCHAR(80) NOT NULL,
  price     DECIMAL(10,2) NOT NULL COMMENT 'fixed box price set by admin',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_box_qty (quantity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_custom_boxes (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NULL,
  session_id     VARCHAR(128) NULL,
  box_size_id    INT UNSIGNED NOT NULL,
  box_quantity   INT UNSIGNED NOT NULL COMMENT 'snapshot of capacity',
  base_price     DECIMAL(10,2) NOT NULL COMMENT 'box-size price snapshot (server calculated)',
  surcharge_total DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'sum of premium flavour surcharges',
  total_price    DECIMAL(10,2) NOT NULL,
  status         ENUM('draft','in_cart','ordered') NOT NULL DEFAULT 'draft',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cb_user (user_id),
  KEY idx_cb_size (box_size_id),
  KEY idx_cb_status_time (status, updated_at),
  CONSTRAINT pookies_fk_cb_user FOREIGN KEY (user_id)     REFERENCES pookies_users(id)     ON DELETE SET NULL,
  CONSTRAINT pookies_fk_cb_size FOREIGN KEY (box_size_id) REFERENCES pookies_box_sizes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- one row per spot in the box so we know exactly where each cookie went
CREATE TABLE pookies_custom_box_items (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  custom_box_id  INT UNSIGNED NOT NULL,
  slot_position  INT UNSIGNED NOT NULL COMMENT '1..box_quantity, left-to-right, top-to-bottom',
  product_id     INT UNSIGNED NOT NULL,
  unit_surcharge DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'surcharge snapshot',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cbi_slot (custom_box_id, slot_position),
  KEY idx_cbi_product (product_id),
  CONSTRAINT pookies_fk_cbi_box     FOREIGN KEY (custom_box_id) REFERENCES pookies_custom_boxes(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_cbi_product FOREIGN KEY (product_id)    REFERENCES pookies_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- what people pick while building a box, so analytics can tell picked
-- flavours apart from bought ones (custom_box_items on paid orders)
CREATE TABLE pookies_custom_box_events (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  custom_box_id INT UNSIGNED NULL,
  user_id       INT UNSIGNED NULL,
  session_id    VARCHAR(128) NULL,
  box_size_id   INT UNSIGNED NULL,
  product_id    INT UNSIGNED NULL,
  event_type    ENUM('box_size_selected','flavour_added','flavour_removed','flavour_changed','box_completed','added_to_cart') NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cbe_type_time (event_type, created_at),
  KEY idx_cbe_product (product_id, event_type),
  KEY idx_cbe_box (custom_box_id),
  CONSTRAINT pookies_fk_cbe_box     FOREIGN KEY (custom_box_id) REFERENCES pookies_custom_boxes(id) ON DELETE SET NULL,
  CONSTRAINT pookies_fk_cbe_user    FOREIGN KEY (user_id)       REFERENCES pookies_users(id)        ON DELETE SET NULL,
  CONSTRAINT pookies_fk_cbe_size    FOREIGN KEY (box_size_id)   REFERENCES pookies_box_sizes(id)    ON DELETE SET NULL,
  CONSTRAINT pookies_fk_cbe_product FOREIGN KEY (product_id)    REFERENCES pookies_products(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cart
-- ---------------------------------------------------------------------
CREATE TABLE pookies_carts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  session_id VARCHAR(128) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cart_user (user_id),
  KEY idx_cart_session (session_id),
  CONSTRAINT pookies_fk_cart_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_cart_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id       INT UNSIGNED NOT NULL,
  item_type     ENUM('product','custom_box') NOT NULL DEFAULT 'product',
  product_id    INT UNSIGNED NULL,
  custom_box_id INT UNSIGNED NULL,
  quantity      INT UNSIGNED NOT NULL DEFAULT 1,
  is_selected   TINYINT(1) NOT NULL DEFAULT 1,   -- ticked in the cart = included at checkout
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ci_cart (cart_id),
  KEY idx_ci_product (product_id),
  CONSTRAINT pookies_fk_ci_cart    FOREIGN KEY (cart_id)       REFERENCES pookies_carts(id)        ON DELETE CASCADE,
  CONSTRAINT pookies_fk_ci_product FOREIGN KEY (product_id)    REFERENCES pookies_products(id)     ON DELETE CASCADE,
  CONSTRAINT pookies_fk_ci_box     FOREIGN KEY (custom_box_id) REFERENCES pookies_custom_boxes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- coupons
-- ---------------------------------------------------------------------
CREATE TABLE pookies_coupons (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(40) NOT NULL,
  description      VARCHAR(255) NULL,
  discount_type    ENUM('percentage','fixed') NOT NULL,
  discount_value   DECIMAL(10,2) NOT NULL,
  min_order_value  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  max_discount     DECIMAL(10,2) NULL COMMENT 'cap for percentage coupons',
  starts_at        DATETIME NULL,
  expires_at       DATETIME NULL,
  usage_limit      INT UNSIGNED NULL COMMENT 'NULL = unlimited',
  per_user_limit   INT UNSIGNED NOT NULL DEFAULT 1,
  used_count       INT UNSIGNED NOT NULL DEFAULT 0,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at       DATETIME NULL COMMENT 'safe delete: hidden + stops working, kept for old orders',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_coupon_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- orders, payments, receipts
-- ---------------------------------------------------------------------
CREATE TABLE pookies_orders (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_number          VARCHAR(30) NOT NULL,
  user_id               INT UNSIGNED NOT NULL,
  customer_name         VARCHAR(170) NOT NULL,
  customer_email        VARCHAR(190) NOT NULL,
  customer_phone        VARCHAR(20)  NOT NULL,
  subtotal              DECIMAL(10,2) NOT NULL,
  discount_total        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  delivery_fee          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total                 DECIMAL(10,2) NOT NULL,
  currency              CHAR(3) NOT NULL DEFAULT 'GHS',
  coupon_id             INT UNSIGNED NULL,
  coupon_code           VARCHAR(40) NULL,
  status                ENUM('pending_payment','confirmed','baking','quality_check','ready_for_delivery','out_for_delivery','delivered','cancelled','payment_failed') NOT NULL DEFAULT 'pending_payment',
  payment_status        ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  delivery_zone_id      INT UNSIGNED NULL,
  delivery_slot_id      INT UNSIGNED NULL,
  delivery_date         DATE NOT NULL,
  delivery_slot_label   VARCHAR(60) NOT NULL,
  delivery_start        DATETIME NOT NULL COMMENT 'start of chosen slot, used for the 48h rule',
  delivery_recipient    VARCHAR(160) NOT NULL,
  delivery_phone        VARCHAR(20) NOT NULL,
  delivery_address      VARCHAR(255) NOT NULL,
  delivery_area         VARCHAR(120) NULL,
  delivery_city         VARCHAR(120) NOT NULL,
  delivery_instructions VARCHAR(500) NULL,
  is_gift               TINYINT(1) NOT NULL DEFAULT 0,
  gift_recipient_name   VARCHAR(160) NULL,
  gift_message          VARCHAR(500) NULL,
  gift_occasion         VARCHAR(80) NULL,
  admin_notes           TEXT NULL,
  stock_deducted        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'guards against double stock deduction',
  is_demo               TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = generated demo order, removable',
  gift_recipient_phone  VARCHAR(20) NULL,
  placed_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at               DATETIME NULL COMMENT 'set when payment is verified; used for revenue dating',
  updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_order_number (order_number),
  KEY idx_order_user (user_id),
  KEY idx_order_status (status),
  KEY idx_order_payment_status (payment_status),
  KEY idx_order_delivery_date (delivery_date, delivery_slot_id),
  KEY idx_order_placed (placed_at),
  CONSTRAINT pookies_fk_order_user   FOREIGN KEY (user_id)          REFERENCES pookies_users(id),
  CONSTRAINT pookies_fk_order_coupon FOREIGN KEY (coupon_id)        REFERENCES pookies_coupons(id)         ON DELETE SET NULL,
  CONSTRAINT pookies_fk_order_zone   FOREIGN KEY (delivery_zone_id) REFERENCES pookies_delivery_zones(id)  ON DELETE SET NULL,
  CONSTRAINT pookies_fk_order_slot   FOREIGN KEY (delivery_slot_id) REFERENCES pookies_delivery_slots(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_order_items (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id         INT UNSIGNED NOT NULL,
  item_type        ENUM('product','custom_box') NOT NULL DEFAULT 'product',
  product_id       INT UNSIGNED NULL,
  custom_box_id    INT UNSIGNED NULL,
  name_snapshot    VARCHAR(190) NOT NULL,
  unit_price       DECIMAL(10,2) NOT NULL COMMENT 'price at time of purchase',
  quantity         INT UNSIGNED NOT NULL,
  line_total       DECIMAL(10,2) NOT NULL,
  details_snapshot TEXT NULL COMMENT 'e.g. custom box contents as JSON',
  PRIMARY KEY (id),
  KEY idx_oi_order (order_id),
  KEY idx_oi_product (product_id),
  CONSTRAINT pookies_fk_oi_order   FOREIGN KEY (order_id)      REFERENCES pookies_orders(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_oi_product FOREIGN KEY (product_id)    REFERENCES pookies_products(id)     ON DELETE SET NULL,
  CONSTRAINT pookies_fk_oi_box     FOREIGN KEY (custom_box_id) REFERENCES pookies_custom_boxes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_order_status_history (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id            INT UNSIGNED NOT NULL,
  status              VARCHAR(30) NOT NULL,
  note                VARCHAR(500) NULL,
  is_customer_visible TINYINT(1) NOT NULL DEFAULT 1,
  changed_by          INT UNSIGNED NULL,
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_osh_order_time (order_id, created_at),
  CONSTRAINT pookies_fk_osh_order FOREIGN KEY (order_id)   REFERENCES pookies_orders(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_osh_user  FOREIGN KEY (changed_by) REFERENCES pookies_users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_payments (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id           INT UNSIGNED NOT NULL,
  reference          VARCHAR(80) NOT NULL,
  provider           ENUM('paystack','simulation') NOT NULL,
  amount             DECIMAL(10,2) NOT NULL,
  currency           CHAR(3) NOT NULL DEFAULT 'GHS',
  status             ENUM('initiated','pending','success','failed','cancelled') NOT NULL DEFAULT 'initiated',
  channel            VARCHAR(40) NULL COMMENT 'card, mobile_money, ...',
  access_code        VARCHAR(100) NULL,
  authorization_url  VARCHAR(500) NULL,
  gateway_response   VARCHAR(255) NULL,
  verified_at        DATETIME NULL,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_reference (reference),
  KEY idx_payment_order (order_id),
  KEY idx_payment_status (status),
  CONSTRAINT pookies_fk_payment_order FOREIGN KEY (order_id) REFERENCES pookies_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- each paystack event only gets handled once
CREATE TABLE pookies_webhook_events (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_key   VARCHAR(190) NOT NULL COMMENT 'event type + reference',
  provider    VARCHAR(30) NOT NULL,
  received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_webhook_event (event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_receipts (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id       INT UNSIGNED NOT NULL,
  payment_id     INT UNSIGNED NOT NULL,
  receipt_number VARCHAR(30) NOT NULL,
  issued_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_receipt_number (receipt_number),
  UNIQUE KEY uq_receipt_order (order_id),
  KEY idx_receipt_payment (payment_id),
  CONSTRAINT pookies_fk_receipt_order   FOREIGN KEY (order_id)   REFERENCES pookies_orders(id),
  CONSTRAINT pookies_fk_receipt_payment FOREIGN KEY (payment_id) REFERENCES pookies_payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_receipt_email_logs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  receipt_id    INT UNSIGNED NOT NULL,
  recipient     VARCHAR(190) NOT NULL,
  status        ENUM('sent','failed','not_configured') NOT NULL,
  error_message VARCHAR(500) NULL,
  triggered_by  INT UNSIGNED NULL COMMENT 'user who requested a resend, NULL = automatic',
  attempted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rel_receipt (receipt_id),
  CONSTRAINT pookies_fk_rel_receipt FOREIGN KEY (receipt_id)  REFERENCES pookies_receipts(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_rel_user    FOREIGN KEY (triggered_by) REFERENCES pookies_users(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_coupon_usage (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coupon_id       INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  order_id        INT UNSIGNED NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL,
  used_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cu_order (order_id),
  KEY idx_cu_coupon_user (coupon_id, user_id),
  CONSTRAINT pookies_fk_cu_coupon FOREIGN KEY (coupon_id) REFERENCES pookies_coupons(id),
  CONSTRAINT pookies_fk_cu_user   FOREIGN KEY (user_id)   REFERENCES pookies_users(id),
  CONSTRAINT pookies_fk_cu_order  FOREIGN KEY (order_id)  REFERENCES pookies_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- reviews
-- ---------------------------------------------------------------------
CREATE TABLE pookies_reviews (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NOT NULL COMMENT 'proves a verified purchase',
  rating      TINYINT UNSIGNED NOT NULL,
  title       VARCHAR(120) NULL,
  body        TEXT NULL,
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note  VARCHAR(255) NULL,
  flag_reason VARCHAR(160) NULL,   -- why the automatic check held it for the admin
  admin_reply TEXT NULL,           -- public reply from POOKIES shown under the review
  replied_at  DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_review_user_product (user_id, product_id),
  KEY idx_review_product_status (product_id, status),
  CONSTRAINT pookies_fk_review_user    FOREIGN KEY (user_id)    REFERENCES pookies_users(id)    ON DELETE CASCADE,
  CONSTRAINT pookies_fk_review_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_review_order   FOREIGN KEY (order_id)   REFERENCES pookies_orders(id)   ON DELETE CASCADE,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- taste profiles & flavour finder
-- ---------------------------------------------------------------------
CREATE TABLE pookies_taste_profiles (
  id                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id                     INT UNSIGNED NOT NULL,
  profile_key                 VARCHAR(40) NOT NULL COMMENT 'chocolate_enthusiast, classic_lover, fruity_explorer, ...',
  profile_name                VARCHAR(80) NOT NULL,
  summary                     VARCHAR(255) NULL,
  flavour_finder_completed_at DATETIME NULL,
  last_inferred_at            DATETIME NULL COMMENT 'last time purchase-based preferences were recomputed',
  created_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tp_user (user_id),
  KEY idx_tp_key (profile_key),
  CONSTRAINT pookies_fk_tp_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- explicit = they picked it in the quiz / profile page
-- inferred = we worked it out from what they bought
-- a key can have both so the page shows them separately
CREATE TABLE pookies_taste_preferences (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  taste_profile_id INT UNSIGNED NOT NULL,
  pref_key         VARCHAR(40) NOT NULL COMMENT 'sweetness, chocolate_pref, chocolate_type, flavour, texture, richness, dietary',
  pref_value       VARCHAR(80) NOT NULL,
  source           ENUM('explicit','inferred') NOT NULL DEFAULT 'explicit',
  weight           DECIMAL(5,2) NOT NULL DEFAULT 1.00 COMMENT 'strength of an inferred preference',
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tpref (taste_profile_id, pref_key, pref_value, source),
  CONSTRAINT pookies_fk_tpref_profile FOREIGN KEY (taste_profile_id) REFERENCES pookies_taste_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_flavour_finder_attempts (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  attempt_token CHAR(32) NOT NULL,
  user_id       INT UNSIGNED NULL,
  customer_type ENUM('first_time','returning') NOT NULL,
  profile_key   VARCHAR(40) NULL,
  started_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ffa_token (attempt_token),
  KEY idx_ffa_user (user_id),
  CONSTRAINT pookies_fk_ffa_user FOREIGN KEY (user_id) REFERENCES pookies_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_flavour_finder_responses (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  attempt_id    INT UNSIGNED NOT NULL,
  question_key  VARCHAR(40) NOT NULL,
  answer_value  VARCHAR(80) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ffr_attempt_q (attempt_id, question_key),
  CONSTRAINT pookies_fk_ffr_attempt FOREIGN KEY (attempt_id) REFERENCES pookies_flavour_finder_attempts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- a "set" = one list of recommendations we showed someone
CREATE TABLE pookies_recommendation_sets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  session_id VARCHAR(128) NULL,
  source     ENUM('questionnaire','taste_profile','purchase_history','popular','related') NOT NULL,
  attempt_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rs_user (user_id),
  KEY idx_rs_source (source),
  CONSTRAINT pookies_fk_rs_user    FOREIGN KEY (user_id)    REFERENCES pookies_users(id)                  ON DELETE SET NULL,
  CONSTRAINT pookies_fk_rs_attempt FOREIGN KEY (attempt_id) REFERENCES pookies_flavour_finder_attempts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shown -> clicked -> added_to_cart -> purchased (purchased rows link to the paid order)
CREATE TABLE pookies_recommendation_events (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  set_id      INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,
  product_id  INT UNSIGNED NOT NULL,
  event_type  ENUM('shown','clicked','added_to_cart','purchased') NOT NULL,
  score       DECIMAL(6,2) NULL,
  reason      VARCHAR(255) NULL,
  order_id    INT UNSIGNED NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_re_set (set_id),
  KEY idx_re_product_event (product_id, event_type),
  KEY idx_re_order (order_id),
  CONSTRAINT pookies_fk_re_set     FOREIGN KEY (set_id)     REFERENCES pookies_recommendation_sets(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_re_user    FOREIGN KEY (user_id)    REFERENCES pookies_users(id)               ON DELETE SET NULL,
  CONSTRAINT pookies_fk_re_product FOREIGN KEY (product_id) REFERENCES pookies_products(id)            ON DELETE CASCADE,
  CONSTRAINT pookies_fk_re_order   FOREIGN KEY (order_id)   REFERENCES pookies_orders(id)              ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- product views, kept apart from purchases, just for "looked but didn't buy"
-- delete anything older than 180 days (see README privacy notes)
CREATE TABLE pookies_product_view_events (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  session_id VARCHAR(128) NULL,
  viewed_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pve_product_time (product_id, viewed_at),
  CONSTRAINT pookies_fk_pve_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_pve_user    FOREIGN KEY (user_id)    REFERENCES pookies_users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- marketing, notifications, admin audit
-- ---------------------------------------------------------------------
CREATE TABLE pookies_featured_products (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id        INT UNSIGNED NOT NULL,
  title             VARCHAR(160) NOT NULL DEFAULT 'Cookie of the Week',
  promo_description TEXT NULL,
  starts_at         DATETIME NOT NULL,
  ends_at           DATETIME NOT NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_by        INT UNSIGNED NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fp_window (is_active, starts_at, ends_at),
  CONSTRAINT pookies_fk_fp_product FOREIGN KEY (product_id) REFERENCES pookies_products(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_fp_user    FOREIGN KEY (created_by) REFERENCES pookies_users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_newsletter_subscribers (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email         VARCHAR(190) NOT NULL,
  subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NULL,
  type        VARCHAR(40) NOT NULL,
  channel     ENUM('email','in_app') NOT NULL,
  subject     VARCHAR(190) NOT NULL,
  body        TEXT NULL,
  status      ENUM('queued','sent','failed','not_configured') NOT NULL DEFAULT 'queued',
  error_message VARCHAR(500) NULL,
  dedupe_key  VARCHAR(120) NOT NULL COMMENT 'e.g. order:12:baking:email - prevents duplicates',
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notification_dedupe (dedupe_key),
  KEY idx_notif_user_read (user_id, is_read),
  KEY idx_notif_order (order_id),
  CONSTRAINT pookies_fk_notif_user  FOREIGN KEY (user_id)  REFERENCES pookies_users(id)  ON DELETE CASCADE,
  CONSTRAINT pookies_fk_notif_order FOREIGN KEY (order_id) REFERENCES pookies_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_admin_activity_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id    INT UNSIGNED NULL,
  action      VARCHAR(80) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id   INT UNSIGNED NULL,
  details     VARCHAR(500) NULL,
  ip_address  VARCHAR(45) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_aal_admin_time (admin_id, created_at),
  KEY idx_aal_entity (entity_type, entity_id),
  CONSTRAINT pookies_fk_aal_admin FOREIGN KEY (admin_id) REFERENCES pookies_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- business intelligence: briefs, insights, weekly reports
-- ---------------------------------------------------------------------
CREATE TABLE pookies_business_briefs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brief_date    DATE NOT NULL,
  period_start  DATE NOT NULL,
  period_end    DATE NOT NULL,
  summary       TEXT NOT NULL,
  source        ENUM('rule_based','ai') NOT NULL DEFAULT 'rule_based',
  ai_model      VARCHAR(60) NULL,
  metrics_json  MEDIUMTEXT NULL COMMENT 'aggregated metrics the summary was generated from (no personal data)',
  generated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brief_day_source (brief_date, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_business_insights (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  brief_id      INT UNSIGNED NOT NULL,
  category      ENUM('sales','product','inventory','customer','operations') NOT NULL,
  severity      ENUM('positive','info','warning') NOT NULL DEFAULT 'info',
  title         VARCHAR(160) NOT NULL,
  body          VARCHAR(600) NOT NULL,
  recommendation VARCHAR(400) NULL,
  product_id    INT UNSIGNED NULL,
  period_start  DATE NOT NULL,
  period_end    DATE NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bi_brief (brief_id),
  KEY idx_bi_category (category, created_at),
  CONSTRAINT pookies_fk_bi_brief   FOREIGN KEY (brief_id)   REFERENCES pookies_business_briefs(id) ON DELETE CASCADE,
  CONSTRAINT pookies_fk_bi_product FOREIGN KEY (product_id) REFERENCES pookies_products(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- one report per week, no duplicates
CREATE TABLE pookies_weekly_reports (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  period_start  DATE NOT NULL COMMENT 'Monday',
  period_end    DATE NOT NULL COMMENT 'Sunday',
  recipient     VARCHAR(190) NULL,
  status        ENUM('generated','sent','failed','not_configured') NOT NULL DEFAULT 'generated',
  metrics_json  MEDIUMTEXT NULL,
  html_body     MEDIUMTEXT NULL,
  error_message VARCHAR(500) NULL,
  trigger_type  ENUM('cron','manual') NOT NULL DEFAULT 'cron',
  generated_by  INT UNSIGNED NULL,
  generated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at       DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_weekly_period (period_start, period_end),
  CONSTRAINT pookies_fk_wr_user FOREIGN KEY (generated_by) REFERENCES pookies_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pookies_weekly_report_email_logs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id     INT UNSIGNED NOT NULL,
  recipient     VARCHAR(190) NOT NULL,
  status        ENUM('sent','failed','not_configured') NOT NULL,
  error_message VARCHAR(500) NULL,
  attempted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wrel_report (report_id),
  CONSTRAINT pookies_fk_wrel_report FOREIGN KEY (report_id) REFERENCES pookies_weekly_reports(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- (the sales 'view' is built inside the app as a sub-query, SALES_LINES in core/core.php, because the school account cannot create views)


SET FOREIGN_KEY_CHECKS = 1;

-- limits per ip for sign up, password reset, coupons, reviews and newsletter
CREATE TABLE IF NOT EXISTS pookies_rate_limits (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bucket     VARCHAR(40) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rl_lookup (bucket, ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
