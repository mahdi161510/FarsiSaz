-- ============================================================
-- سیلوا — ساختار دیتابیس
-- راه سریع: در phpMyAdmin این فایل را Import کنید
-- (یا کل دیتابیس با اجرای silva/setup.php ساخته می‌شود)
-- ============================================================

CREATE DATABASE IF NOT EXISTS silva
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE silva;

-- ---------- کاربران ----------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)      NOT NULL,
  email         VARCHAR(190)     NOT NULL,
  password_hash VARCHAR(255)     NOT NULL,
  leaf_balance  INT              NOT NULL DEFAULT 0,
  is_admin      TINYINT(1)       NOT NULL DEFAULT 0,
  created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- محصولات (فارسی‌سازها) ----------
CREATE TABLE IF NOT EXISTS products (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  title       VARCHAR(190)  NOT NULL,
  game_name   VARCHAR(190)  NULL,
  description TEXT          NULL,
  price_leaf  INT UNSIGNED  NOT NULL DEFAULT 0,
  file_path   VARCHAR(255)  NULL,
  file_name   VARCHAR(255)  NULL,
  cover_path  VARCHAR(255)  NULL,
  is_active   TINYINT(1)    NOT NULL DEFAULT 1,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- خریدها ----------
CREATE TABLE IF NOT EXISTS purchases (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  price_leaf INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_once (user_id, product_id),
  CONSTRAINT fk_purchases_user    FOREIGN KEY (user_id)    REFERENCES users (id),
  CONSTRAINT fk_purchases_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- تراکنش‌های Leaf ----------
CREATE TABLE IF NOT EXISTS transactions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  amount      INT          NOT NULL,
  type        VARCHAR(30)  NOT NULL,
  description VARCHAR(255) NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_user (user_id),
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- حساب ادمین پیش‌فرض ----------
-- نام کاربری: admin   |   رمز عبور: Silva@Admin1
-- ⚠ بعد از اولین ورود، از صفحه «حساب من» رمز را عوض کنید.
INSERT INTO users (username, email, password_hash, leaf_balance, is_admin)
VALUES ('admin', 'admin@silva.local',
        '$2y$12$FjG8XmWXqPe3lDxNSgF7GORwWoNmNRS27wc1m6H5YKUiVXneIXnay', 0, 1);
