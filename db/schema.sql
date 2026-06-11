CREATE DATABASE IF NOT EXISTS brewstock;
USE brewstock;

-- Drop tables in reverse order if they exist to prevent conflicts during testing
DROP TABLE IF EXISTS REPORTS;
DROP TABLE IF EXISTS ADJUSTMENT_DETAILS;
DROP TABLE IF EXISTS ADJUSTMENTS;
DROP TABLE IF EXISTS STOCK_OUT_DETAILS;
DROP TABLE IF EXISTS STOCK_OUT;
DROP TABLE IF EXISTS PURCHASE_DETAILS;
DROP TABLE IF EXISTS PURCHASES;
DROP TABLE IF EXISTS USER_SESSIONS;
DROP TABLE IF EXISTS STOCKS;
DROP TABLE IF EXISTS ITEMS;
DROP TABLE IF EXISTS SUPPLIERS;
DROP TABLE IF EXISTS USERS;
DROP TABLE IF EXISTS CATEGORIES;
DROP TABLE IF EXISTS UNITS;

-- 1. UNITS Table
CREATE TABLE UNITS (
    unit_id INT AUTO_INCREMENT PRIMARY KEY,
    unit_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    status VARCHAR(20) DEFAULT 'Active'
) ENGINE=InnoDB;

-- 2. CATEGORIES Table
CREATE TABLE CATEGORIES (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    status VARCHAR(20) DEFAULT 'Active'
) ENGINE=InnoDB;

-- 3. USERS Table
CREATE TABLE USERS (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Staff', 'Viewer') NOT NULL,
    status VARCHAR(20) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. SUPPLIERS Table
CREATE TABLE SUPPLIERS (
    supplier_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    status VARCHAR(20) DEFAULT 'Active'
) ENGINE=InnoDB;

-- 5. ITEMS Table
CREATE TABLE ITEMS (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category_id INT,
    unit_id INT,
    description TEXT,
    reorder_level INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'Active',
    FOREIGN KEY (category_id) REFERENCES CATEGORIES(category_id) ON DELETE SET NULL,
    FOREIGN KEY (unit_id) REFERENCES UNITS(unit_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. STOCKS Table
CREATE TABLE STOCKS (
    stock_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    quantity_on_hand INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES ITEMS(item_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. USER_SESSIONS Table
CREATE TABLE USER_SESSIONS (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. PURCHASES Table
CREATE TABLE PURCHASES (
    purchase_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    user_id INT NOT NULL,
    purchase_date DATE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(20) DEFAULT 'Pending',
    FOREIGN KEY (supplier_id) REFERENCES SUPPLIERS(supplier_id),
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
) ENGINE=InnoDB;

-- 9. PURCHASE_DETAILS Table
CREATE TABLE PURCHASE_DETAILS (
    purchase_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (purchase_id) REFERENCES PURCHASES(purchase_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES ITEMS(item_id)
) ENGINE=InnoDB;

-- 10. STOCK_OUT Table
CREATE TABLE STOCK_OUT (
    stock_out_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    stock_out_date DATE NOT NULL,
    remarks TEXT,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
) ENGINE=InnoDB;

-- 11. STOCK_OUT_DETAILS Table
CREATE TABLE STOCK_OUT_DETAILS (
    stock_out_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    stock_out_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (stock_out_id) REFERENCES STOCK_OUT(stock_out_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES ITEMS(item_id)
) ENGINE=InnoDB;

-- 12. ADJUSTMENTS Table
CREATE TABLE ADJUSTMENTS (
    adjustment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    adjustment_date DATE NOT NULL,
    adjustment_type ENUM('Add', 'Reduce') NOT NULL,
    remarks TEXT,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
) ENGINE=InnoDB;

-- 13. ADJUSTMENT_DETAILS Table
CREATE TABLE ADJUSTMENT_DETAILS (
    adjustment_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    adjustment_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    reference VARCHAR(100),
    FOREIGN KEY (adjustment_id) REFERENCES ADJUSTMENTS(adjustment_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES ITEMS(item_id)
) ENGINE=InnoDB;

-- 14. REPORTS Table
CREATE TABLE REPORTS (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    report_type VARCHAR(50) NOT NULL,
    parameters TEXT,
    date_generated TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
) ENGINE=InnoDB;

-- 15. INVENTORY_BATCHES (FIFO batches per app user — owner_id matches data/users.json id)
CREATE TABLE INVENTORY_BATCHES (
    batch_record_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id VARCHAR(64) NOT NULL,
    sku VARCHAR(50) NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    batch_code VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(30) NOT NULL DEFAULT 'units',
    expiry_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_owner (owner_id),
    INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 16. USER_SUPPLIERS (per app user — owner_id matches data/users.json id)
CREATE TABLE USER_SUPPLIERS (
    supplier_record_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id VARCHAR(64) NOT NULL,
    supplier_name VARCHAR(100) NOT NULL,
    contact_name VARCHAR(100) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    category VARCHAR(50) NOT NULL,
    lead_time_days INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    notes TEXT,
    last_order_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_supplier_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 17. USER_REPORTS (generated report history per user)
CREATE TABLE USER_REPORTS (
    report_record_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id VARCHAR(64) NOT NULL,
    report_type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    period_label VARCHAR(100) NOT NULL,
    format VARCHAR(10) NOT NULL DEFAULT 'PDF',
    period_key VARCHAR(20) NOT NULL DEFAULT 'month',
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_report_owner (owner_id),
    INDEX idx_report_type (report_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;