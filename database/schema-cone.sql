SET NAMES utf8mb4;
DROP DATABASE IF EXISTS cone;
CREATE DATABASE cone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cone;

CREATE TABLE users (
  id              INT NOT NULL AUTO_INCREMENT,
  first_name      VARCHAR(50)  NOT NULL,
  last_name       VARCHAR(50)  NOT NULL,
  email           VARCHAR(100) NOT NULL,
  hashed_password VARCHAR(255) NOT NULL,
  role            ENUM('client','proprietaire','admin') NOT NULL DEFAULT 'client',
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB;

CREATE TABLE provinces (
  id   CHAR(2)     NOT NULL,
  name VARCHAR(60) NOT NULL,
  PRIMARY KEY (id)
) ENGINE = InnoDB;

CREATE TABLE cities (
  id          INT NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  province_id CHAR(2)      NOT NULL,
  latitude    DECIMAL(8,5) NULL,
  longitude   DECIMAL(8,5) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cities_province_name (province_id, name),
  CONSTRAINT fk_cities_province FOREIGN KEY (province_id) REFERENCES provinces (id)
) ENGINE = InnoDB;

CREATE TABLE customer_profiles (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  phone       VARCHAR(20)  NULL,
  address     VARCHAR(255) NULL,
  birth_date  DATE         NULL,
  city_id     INT          NULL,
  postal_code CHAR(7)      NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_profiles_user (user_id),
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_profiles_city FOREIGN KEY (city_id) REFERENCES cities (id)
) ENGINE = InnoDB;

CREATE TABLE shops (
  id             INT NOT NULL AUTO_INCREMENT,
  owner_user_id  INT NOT NULL,
  name           VARCHAR(120) NOT NULL,
  description    TEXT         NULL,
  street_address VARCHAR(255) NOT NULL,
  city_id        INT          NOT NULL,
  postal_code    CHAR(7)      NOT NULL,
  latitude       DECIMAL(8,5) NULL,
  longitude      DECIMAL(8,5) NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_shops_owner FOREIGN KEY (owner_user_id) REFERENCES users (id),
  CONSTRAINT fk_shops_city  FOREIGN KEY (city_id)       REFERENCES cities (id)
) ENGINE = InnoDB;

CREATE TABLE shop_images (
  id       INT NOT NULL AUTO_INCREMENT,
  shop_id  INT NOT NULL,
  url      VARCHAR(500) NOT NULL,
  caption  VARCHAR(255) NULL,
  position TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_images_shop_position (shop_id, position),
  CONSTRAINT ck_images_position CHECK (position BETWEEN 1 AND 3),
  CONSTRAINT fk_images_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE categories (
  id   INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(60)  NOT NULL,
  icon VARCHAR(100) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE = InnoDB;

CREATE TABLE shop_categories (
  shop_id     INT NOT NULL,
  category_id INT NOT NULL,
  PRIMARY KEY (shop_id, category_id),
  CONSTRAINT fk_shopcat_shop     FOREIGN KEY (shop_id)     REFERENCES shops (id)      ON DELETE CASCADE,
  CONSTRAINT fk_shopcat_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE products (
  id        INT NOT NULL AUTO_INCREMENT,
  shop_id   INT NOT NULL,
  name      VARCHAR(120) NOT NULL,
  price     DECIMAL(8,2) NOT NULL,
  is_active TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT ck_products_price CHECK (price >= 0),
  CONSTRAINT fk_products_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE favorites (
  user_id INT NOT NULL,
  shop_id INT NOT NULL,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, shop_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE reviews (
  id      INT NOT NULL AUTO_INCREMENT,
  shop_id INT NOT NULL,
  user_id INT NOT NULL,
  rating  TINYINT NOT NULL,
  text    TEXT NULL,
  created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reviews_shop_user (shop_id, user_id),
  CONSTRAINT ck_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_reviews_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE orders (
  id           INT NOT NULL AUTO_INCREMENT,
  user_id      INT NOT NULL,
  shop_id      INT NOT NULL,
  order_number VARCHAR(20) NOT NULL,
  status       ENUM('payee','annulee') NOT NULL DEFAULT 'payee',
  created      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_number (order_number),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_orders_shop FOREIGN KEY (shop_id) REFERENCES shops (id)
) ENGINE = InnoDB;

CREATE TABLE order_items (
  order_id   INT NOT NULL,
  product_id INT NOT NULL,
  quantity   SMALLINT NOT NULL,
  unit_price DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (order_id, product_id),
  CONSTRAINT ck_items_quantity CHECK (quantity > 0),
  CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE VIEW order_totals AS
  SELECT order_id, SUM(quantity * unit_price) AS total_amount
  FROM order_items
  GROUP BY order_id;

