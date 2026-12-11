

CREATE DATABASE IF NOT EXISTS `siem` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `siem`;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS vw_product_stock, sales_report, purchase_report, expired_products_report, current_inventory_report;
DROP TABLE IF EXISTS sale_details, sale, purchase_details, purchase, inventory, batch, products, categories, supplier;
SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE `categories` (
  `category_id`   int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `supplier` (
  `supplier_id`   int(11) NOT NULL AUTO_INCREMENT,
  `supplier_name` varchar(100) NOT NULL,
  `phone`         varchar(15) NOT NULL,
  `address`       varchar(150) NOT NULL,
  `email`         varchar(100) NOT NULL,
  PRIMARY KEY (`supplier_id`),
  UNIQUE KEY `supplier_name` (`supplier_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `products` (
  `product_id`    int(11) NOT NULL AUTO_INCREMENT,
  `category_id`   int(11) NOT NULL,
  `product_name`  varchar(100) NOT NULL,
  `unit_price`    decimal(10,2) NOT NULL DEFAULT 0.00,
  `reorder_level` int(11) NOT NULL DEFAULT 10,
  PRIMARY KEY (`product_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `batch` (
  `batch_id`         int(11) NOT NULL AUTO_INCREMENT,
  `product_id`       int(11) NOT NULL,
  `batch_number`     varchar(100) NOT NULL,
  `manufacture_date` date DEFAULT NULL,
  `expiry_date`      date DEFAULT NULL,
  `purchase_price`   decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`batch_id`),
  UNIQUE KEY `batch_number` (`batch_number`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `batch_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `inventory` (
  `inventory_id`       int(11) NOT NULL AUTO_INCREMENT,
  `batch_id`           int(11) NOT NULL,
  `quantity_available` int(11) NOT NULL DEFAULT 0,
  `last_updated`       timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`inventory_id`),
  UNIQUE KEY `batch_id` (`batch_id`),
  CONSTRAINT `inventory_ibfk_1` FOREIGN KEY (`batch_id`) REFERENCES `batch` (`batch_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `purchase` (
  `purchase_id`   int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id`   int(11) NOT NULL,
  `purchase_date` date NOT NULL,
  PRIMARY KEY (`purchase_id`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `purchase_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `purchase_details` (
  `purchase_detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `purchase_id`        int(11) NOT NULL,
  `batch_id`           int(11) NOT NULL,
  `quantity`           int(11) NOT NULL,
  `unit_cost`          decimal(10,2) NOT NULL,
  PRIMARY KEY (`purchase_detail_id`),
  KEY `purchase_id` (`purchase_id`),
  KEY `batch_id` (`batch_id`),
  CONSTRAINT `purchase_details_ibfk_1` FOREIGN KEY (`purchase_id`) REFERENCES `purchase` (`purchase_id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_details_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sale` (
  `sale_id`      int(11) NOT NULL AUTO_INCREMENT,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sale_date`    date NOT NULL,
  PRIMARY KEY (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sale_details` (
  `sale_detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id`        int(11) NOT NULL,
  `batch_id`       int(11) NOT NULL,
  `quantity_sold`  int(11) NOT NULL,
  `selling_price`  decimal(10,2) NOT NULL,
  PRIMARY KEY (`sale_detail_id`),
  KEY `sale_id` (`sale_id`),
  KEY `batch_id` (`batch_id`),
  CONSTRAINT `sale_details_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sale` (`sale_id`) ON DELETE CASCADE,
  CONSTRAINT `sale_details_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `batch` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO categories (category_id, category_name) VALUES
 (1,'Dairy & Eggs'), (2,'Bakery'), (3,'Grains & Staples'),
 (4,'Meat & Poultry'), (5,'Cooking Oils & Condiments');

INSERT INTO supplier (supplier_id, supplier_name, phone, address, email) VALUES
 (1,'FreshFarm Dairy Ltd.',        '01711000001','12 Dairy Road, Savar, Dhaka',       'sales@freshfarm.example'),
 (2,'Golden Grain Distributors',   '01711000002','45 Grain Market, Mymensingh',       'orders@goldengrain.example'),
 (3,'Prime Meats & Bakery Co.',    '01711000003','8 Industrial Area, Gazipur',        'supply@primemeats.example'),
 (4,'Mediterranean Imports',       '01711000004','22 Port Road, Chattogram',          'import@medimports.example');

INSERT INTO products (product_id, category_id, product_name, unit_price, reorder_level) VALUES
 (1,1,'Full Cream Milk 1L',      95.00, 20),
 (2,1,'Greek Yogurt 500g',      180.00, 20),
 (3,1,'Farm Fresh Eggs 12pc',   155.00, 25),
 (4,2,'Sourdough Bread',        120.00, 15),
 (5,3,'Basmati Rice 5kg',       750.00, 30),
 (6,4,'Chicken Breast 1kg',     420.00, 20),
 (7,5,'Extra Virgin Olive Oil 1L',1250.00,10);

INSERT INTO batch (batch_id, product_id, batch_number, manufacture_date, expiry_date, purchase_price) VALUES
 (1,1,'BATCH-MLK-01','2026-11-01','2026-11-15',   70.00),
 (2,1,'BATCH-MLK-02','2026-11-16','2026-11-30',   72.00),
 (3,2,'BATCH-YGT-01','2026-11-10','2026-12-08',  141.00),
 (4,3,'BATCH-EGG-01','2026-11-18','2026-12-18',  130.00),
 (5,4,'BATCH-BRD-01','2026-11-14','2026-11-20',  110.00),
 (6,5,'BATCH-RIC-01','2026-09-01','2027-09-01',  610.00),
 (7,6,'BATCH-CHK-01','2026-11-19','2026-12-25',  373.50),
 (8,7,'BATCH-OLV-01','2026-07-15','2027-07-15', 1050.00);

INSERT INTO inventory (batch_id, quantity_available) VALUES
 (1,8),(2,12),(3,25),(4,10),(5,5),(6,45),(7,30),(8,18);

INSERT INTO purchase (purchase_id, supplier_id, purchase_date) VALUES
 (1,1,'2026-11-10'), (2,1,'2026-11-18'), (3,2,'2026-09-02'),
 (4,3,'2026-11-19'), (5,4,'2026-07-16');

INSERT INTO purchase_details (purchase_id, batch_id, quantity, unit_cost) VALUES
 (1,1,50, 70.00), (1,3,40,141.00),
 (2,2,40, 72.00), (2,4,40,130.00),
 (3,6,80,610.00),
 (4,7,50,373.50), (4,5,35,110.00),
 (5,8,18,1050.00);

INSERT INTO sale (sale_id, total_amount, sale_date) VALUES
 (1,17850.00,'2026-11-20'),
 (2,18800.00,'2026-11-25'),
 (3,16350.00,'2026-12-01'),
 (4, 2850.00,'2026-12-04');

INSERT INTO sale_details (sale_id, batch_id, quantity_sold, selling_price) VALUES
 (1,6,20,750.00), (1,1,30, 95.00),
 (2,7,30,420.00), (2,4,40,155.00),
 (3,6,15,750.00), (3,3,15,180.00), (3,5,20,120.00),
 (4,2,30, 95.00);

CREATE VIEW sales_report AS
SELECT s.sale_id, s.sale_date,
       SUM(sd.quantity_sold)                    AS total_items_sold,
       SUM(sd.quantity_sold * sd.selling_price) AS total_sales_amount
FROM sale s
INNER JOIN sale_details sd ON s.sale_id = sd.sale_id
GROUP BY s.sale_id, s.sale_date;

CREATE VIEW purchase_report AS
SELECT pu.purchase_id, s.supplier_name, pu.purchase_date,
       SUM(pd.quantity)                  AS total_quantity,
       SUM(pd.quantity * pd.unit_cost)   AS total_purchase_cost
FROM purchase pu
INNER JOIN supplier s ON pu.supplier_id = s.supplier_id
INNER JOIN purchase_details pd ON pu.purchase_id = pd.purchase_id
GROUP BY pu.purchase_id, s.supplier_name, pu.purchase_date;

CREATE VIEW expired_products_report AS
SELECT p.product_name, b.batch_number, b.expiry_date, i.quantity_available
FROM products p
INNER JOIN batch b     ON p.product_id = b.product_id
INNER JOIN inventory i ON b.batch_id   = i.batch_id
WHERE b.expiry_date < CURDATE() AND i.quantity_available > 0;

CREATE VIEW current_inventory_report AS
SELECT p.product_id, p.product_name, c.category_name,
       COALESCE(SUM(i.quantity_available), 0) AS current_inventory
FROM products p
INNER JOIN categories c ON p.category_id = c.category_id
LEFT JOIN  batch b      ON p.product_id  = b.product_id
LEFT JOIN  inventory i  ON b.batch_id    = i.batch_id
GROUP BY p.product_id, p.product_name, c.category_name;


CREATE VIEW vw_product_stock AS
SELECT p.product_id,
       p.product_name,
       c.category_name,
       p.reorder_level,
       COUNT(DISTINCT b.batch_id)              AS batch_count,
       COALESCE(SUM(i.quantity_available), 0)  AS total_stock,
       GREATEST(p.reorder_level - COALESCE(SUM(i.quantity_available), 0), 0) AS shortfall,
       CASE
         WHEN COALESCE(SUM(i.quantity_available), 0) = 0                THEN 'OUT OF STOCK'
         WHEN COALESCE(SUM(i.quantity_available), 0) <= p.reorder_level THEN 'LOW STOCK'
         ELSE 'OK'
       END AS stock_status
FROM products p
INNER JOIN categories c ON c.category_id = p.category_id
LEFT JOIN  batch b      ON b.product_id  = p.product_id
LEFT JOIN  inventory i  ON i.batch_id    = b.batch_id
GROUP BY p.product_id, p.product_name, c.category_name, p.reorder_level;

DELIMITER $$


DROP PROCEDURE IF EXISTS sp_expiring_batches$$
CREATE PROCEDURE sp_expiring_batches(IN p_days INT)
BEGIN
    IF p_days IS NULL OR p_days < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Number of days must be 0 or greater.';
    END IF;

    -- 1) to discount
    SELECT b.batch_id, p.product_name, b.batch_number, b.expiry_date,
           DATEDIFF(b.expiry_date, CURDATE()) AS days_left,
           i.quantity_available, p.unit_price
    FROM batch b
    INNER JOIN products  p ON p.product_id = b.product_id
    INNER JOIN inventory i ON i.batch_id   = b.batch_id
    WHERE b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL p_days DAY)
      AND i.quantity_available > 0
    ORDER BY b.expiry_date, p.product_name;

    -- 2) already expired, still in stock (NOT discount candidates)
    SELECT b.batch_id, p.product_name, b.batch_number, b.expiry_date,
           DATEDIFF(CURDATE(), b.expiry_date) AS days_overdue,
           i.quantity_available
    FROM batch b
    INNER JOIN products  p ON p.product_id = b.product_id
    INNER JOIN inventory i ON i.batch_id   = b.batch_id
    WHERE b.expiry_date < CURDATE()
      AND i.quantity_available > 0
    ORDER BY b.expiry_date;
END$$


DROP FUNCTION IF EXISTS fn_units_sold$$
CREATE FUNCTION fn_units_sold(p_product_id INT, p_from DATE, p_to DATE)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_units INT DEFAULT 0;
    SELECT COALESCE(SUM(sd.quantity_sold), 0) INTO v_units
    FROM sale_details sd
    INNER JOIN sale  s ON s.sale_id  = sd.sale_id
    INNER JOIN batch b ON b.batch_id = sd.batch_id
    WHERE b.product_id = p_product_id
      AND s.sale_date BETWEEN p_from AND p_to;
    RETURN COALESCE(v_units, 0);
END$$



DROP TRIGGER IF EXISTS trg_products_bi$$
CREATE TRIGGER trg_products_bi BEFORE INSERT ON products
FOR EACH ROW
BEGIN
    IF NEW.unit_price IS NULL OR NEW.unit_price <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'unit_price must be greater than 0.';
    END IF;
    IF NEW.reorder_level IS NULL OR NEW.reorder_level < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'reorder_level cannot be negative.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_products_bu$$
CREATE TRIGGER trg_products_bu BEFORE UPDATE ON products
FOR EACH ROW
BEGIN
    IF NEW.unit_price IS NULL OR NEW.unit_price <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'unit_price must be greater than 0.';
    END IF;
    IF NEW.reorder_level IS NULL OR NEW.reorder_level < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'reorder_level cannot be negative.';
    END IF;
END$$


DROP TRIGGER IF EXISTS trg_inventory_bi$$
CREATE TRIGGER trg_inventory_bi BEFORE INSERT ON inventory
FOR EACH ROW
BEGIN
    IF NEW.quantity_available IS NULL OR NEW.quantity_available < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'quantity_available cannot be negative.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_inventory_bu$$
CREATE TRIGGER trg_inventory_bu BEFORE UPDATE ON inventory
FOR EACH ROW
BEGIN
    IF NEW.quantity_available IS NULL OR NEW.quantity_available < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'quantity_available cannot be negative.';
    END IF;
END$$


DROP TRIGGER IF EXISTS trg_batch_bi$$
CREATE TRIGGER trg_batch_bi BEFORE INSERT ON batch
FOR EACH ROW
BEGIN
    IF NEW.purchase_price IS NULL OR NEW.purchase_price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'purchase_price cannot be negative.';
    END IF;
    IF NEW.manufacture_date IS NOT NULL AND NEW.expiry_date IS NOT NULL
       AND NEW.expiry_date < NEW.manufacture_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'expiry_date cannot be before manufacture_date.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_batch_bu$$
CREATE TRIGGER trg_batch_bu BEFORE UPDATE ON batch
FOR EACH ROW
BEGIN
    IF NEW.purchase_price IS NULL OR NEW.purchase_price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'purchase_price cannot be negative.';
    END IF;
    IF NEW.manufacture_date IS NOT NULL AND NEW.expiry_date IS NOT NULL
       AND NEW.expiry_date < NEW.manufacture_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'expiry_date cannot be before manufacture_date.';
    END IF;
END$$

-- every new batch automatically gets an inventory row (0 units)
DROP TRIGGER IF EXISTS trg_batch_ai$$
CREATE TRIGGER trg_batch_ai AFTER INSERT ON batch
FOR EACH ROW
BEGIN
    INSERT IGNORE INTO inventory (batch_id, quantity_available) VALUES (NEW.batch_id, 0);
END$$

-- sale : total cannot be negative
DROP TRIGGER IF EXISTS trg_sale_bi$$
CREATE TRIGGER trg_sale_bi BEFORE INSERT ON sale
FOR EACH ROW
BEGIN
    IF NEW.total_amount IS NULL OR NEW.total_amount < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'total_amount cannot be negative.';
    END IF;
END$$

-- purchase_details : quantity > 0, unit_cost > 0
DROP TRIGGER IF EXISTS trg_purchase_details_bi$$
CREATE TRIGGER trg_purchase_details_bi BEFORE INSERT ON purchase_details
FOR EACH ROW
BEGIN
    IF NEW.quantity IS NULL OR NEW.quantity <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Purchase quantity must be greater than 0.';
    END IF;
    IF NEW.unit_cost IS NULL OR NEW.unit_cost <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'unit_cost must be greater than 0.';
    END IF;
END$$


DROP TRIGGER IF EXISTS trg_check_stock_before_sale$$
CREATE TRIGGER trg_check_stock_before_sale BEFORE INSERT ON sale_details
FOR EACH ROW
BEGIN
    DECLARE v_stock INT DEFAULT 0;

    IF NEW.quantity_sold IS NULL OR NEW.quantity_sold <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid sale quantity: must be greater than 0.';
    END IF;
    IF NEW.selling_price IS NULL OR NEW.selling_price <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'selling_price must be greater than 0.';
    END IF;

    SET v_stock = COALESCE((SELECT quantity_available FROM inventory
                            WHERE batch_id = NEW.batch_id), 0);
    IF v_stock < NEW.quantity_sold THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient stock for this batch!';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_sale_details_bu$$
CREATE TRIGGER trg_sale_details_bu BEFORE UPDATE ON sale_details
FOR EACH ROW
BEGIN
    IF NEW.quantity_sold IS NULL OR NEW.quantity_sold <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid sale quantity: must be greater than 0.';
    END IF;
    IF NEW.selling_price IS NULL OR NEW.selling_price <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'selling_price must be greater than 0.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_deduct_stock_after_sale$$
CREATE TRIGGER trg_deduct_stock_after_sale AFTER INSERT ON sale_details
FOR EACH ROW
BEGIN
    UPDATE inventory
       SET quantity_available = quantity_available - NEW.quantity_sold
     WHERE batch_id = NEW.batch_id;

    UPDATE sale
       SET total_amount = total_amount + (NEW.quantity_sold * NEW.selling_price)
     WHERE sale_id = NEW.sale_id;
END$$

DROP TRIGGER IF EXISTS trg_add_stock_after_purchase$$
CREATE TRIGGER trg_add_stock_after_purchase AFTER INSERT ON purchase_details
FOR EACH ROW
BEGIN
    INSERT INTO inventory (batch_id, quantity_available)
    VALUES (NEW.batch_id, NEW.quantity)
    ON DUPLICATE KEY UPDATE quantity_available = quantity_available + NEW.quantity;
END$$

DELIMITER ;


DROP USER IF EXISTS 'cashier'@'localhost';
DROP USER IF EXISTS 'manager'@'localhost';
CREATE USER 'cashier'@'localhost' IDENTIFIED BY 'Cashier@123';
CREATE USER 'manager'@'localhost' IDENTIFIED BY 'Manager@123';

-- cashier
GRANT SELECT ON siem.products     TO 'cashier'@'localhost';
GRANT SELECT ON siem.categories   TO 'cashier'@'localhost';
GRANT SELECT ON siem.batch        TO 'cashier'@'localhost';
GRANT SELECT ON siem.inventory    TO 'cashier'@'localhost';
GRANT SELECT, INSERT ON siem.sale          TO 'cashier'@'localhost';
GRANT SELECT, INSERT ON siem.sale_details  TO 'cashier'@'localhost';

-- manager
GRANT SELECT ON siem.* TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.products          TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.categories        TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.supplier          TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.batch             TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.inventory         TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.purchase          TO 'manager'@'localhost';
GRANT INSERT, UPDATE ON siem.purchase_details  TO 'manager'@'localhost';
GRANT EXECUTE ON PROCEDURE siem.sp_expiring_batches TO 'manager'@'localhost';
GRANT EXECUTE ON FUNCTION  siem.fn_units_sold       TO 'manager'@'localhost';
FLUSH PRIVILEGES;


SELECT p.product_id, p.product_name,
       b.batch_number, b.manufacture_date, b.expiry_date,
       i.quantity_available
FROM products p
LEFT JOIN batch b      ON p.product_id = b.product_id
LEFT JOIN inventory i  ON b.batch_id   = i.batch_id
ORDER BY p.product_name, b.expiry_date;


SELECT p.product_name, b.batch_number, b.expiry_date, i.quantity_available
FROM products p
INNER JOIN batch b     ON p.product_id = b.product_id
INNER JOIN inventory i ON b.batch_id   = i.batch_id
WHERE b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
  AND i.quantity_available > 0
ORDER BY b.expiry_date ASC;


SELECT p.product_id, p.product_name, p.reorder_level, c.category_name,
       COALESCE(SUM(i.quantity_available), 0) AS current_stock
FROM products p
JOIN categories c      ON p.category_id = c.category_id
LEFT JOIN batch b      ON p.product_id  = b.product_id
LEFT JOIN inventory i  ON b.batch_id    = i.batch_id
GROUP BY p.product_id, p.product_name, p.reorder_level, c.category_name
HAVING current_stock <= p.reorder_level;


SELECT p.product_id, p.product_name, c.category_name,
       SUM(sd.quantity_sold)                    AS total_quantity_sold,
       SUM(sd.quantity_sold * sd.selling_price) AS total_sales
FROM sale_details sd
INNER JOIN batch b      ON sd.batch_id    = b.batch_id
INNER JOIN products p   ON b.product_id   = p.product_id
INNER JOIN categories c ON p.category_id  = c.category_id
GROUP BY p.product_id, p.product_name, c.category_name
ORDER BY total_sales DESC;


SELECT s.supplier_id, s.supplier_name,
       COUNT(DISTINCT pu.purchase_id)   AS total_purchases,
       SUM(pd.quantity)                 AS total_quantity_supplied,
       SUM(pd.quantity * pd.unit_cost)  AS total_purchase_amount
FROM supplier s
INNER JOIN purchase pu          ON s.supplier_id = pu.supplier_id
INNER JOIN purchase_details pd  ON pu.purchase_id = pd.purchase_id
GROUP BY s.supplier_id, s.supplier_name
ORDER BY total_purchase_amount DESC;


SELECT p.product_name, b.batch_number, b.expiry_date, i.quantity_available
FROM products p
INNER JOIN batch b     ON p.product_id = b.product_id
INNER JOIN inventory i ON b.batch_id   = i.batch_id
WHERE b.expiry_date < CURDATE()
  AND i.quantity_available > 0
ORDER BY b.expiry_date ASC;

-- iv) Inventory levels
SELECT p.product_name, c.category_name,
       b.batch_number, b.expiry_date, i.quantity_available
FROM inventory i
INNER JOIN batch b      ON i.batch_id    = b.batch_id
INNER JOIN products p   ON b.product_id  = p.product_id
INNER JOIN categories c ON p.category_id = c.category_id
WHERE i.quantity_available > 0
ORDER BY p.product_name, b.expiry_date;


SELECT p.product_id, p.product_name, p.reorder_level,
       COALESCE(SUM(i.quantity_available), 0)                    AS current_stock,
       GREATEST(p.reorder_level - COALESCE(SUM(i.quantity_available), 0), 0) AS quantity_to_restock
FROM products p
LEFT JOIN batch b      ON p.product_id = b.product_id
LEFT JOIN inventory i  ON b.batch_id   = i.batch_id
GROUP BY p.product_id, p.product_name, p.reorder_level
HAVING current_stock <= p.reorder_level
ORDER BY current_stock ASC;


SELECT p.product_id, p.product_name,
       SUM(sd.quantity_sold)                    AS total_quantity_sold,
       SUM(sd.quantity_sold * sd.selling_price) AS total_revenue
FROM products p
INNER JOIN batch b         ON p.product_id = b.product_id
INNER JOIN sale_details sd ON b.batch_id   = sd.batch_id
GROUP BY p.product_id, p.product_name
ORDER BY total_revenue DESC
LIMIT 5;

-- B)
SELECT p.product_id, p.product_name,
       MAX(s.sale_date)                          AS last_sold_date,
       DATEDIFF(CURDATE(), MAX(s.sale_date))     AS days_since_last_sale
FROM products p
LEFT JOIN batch b         ON p.product_id = b.product_id
LEFT JOIN sale_details sd ON b.batch_id   = sd.batch_id
LEFT JOIN sale s          ON sd.sale_id   = s.sale_id
GROUP BY p.product_id, p.product_name
HAVING MAX(s.sale_date) IS NULL
    OR MAX(s.sale_date) < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
ORDER BY last_sold_date ASC;


SELECT * FROM sales_report            ORDER BY sale_date DESC;
SELECT * FROM purchase_report         ORDER BY purchase_date DESC;
SELECT * FROM expired_products_report ORDER BY expiry_date;
SELECT * FROM current_inventory_report ORDER BY product_name;

