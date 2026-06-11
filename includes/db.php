<?php

function dbConfig(): array
{
    return [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'brewstock',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ];
}

function getDb(): ?PDO
{
    static $pdo = null;
    static $failed = false;

    if ($failed) {
        return null;
    }

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = dbConfig();

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );

        $pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        ensureAppTables($pdo);

        return $pdo;
    } catch (Throwable $e) {
        // If localhost/127.0.0.1 on port 3306 fails, try port 3307 with default password or 'brewstock' password
        // to support running on the host machine with Docker MySQL container port forwarding.
        if (($config['host'] === 'localhost' || $config['host'] === '127.0.0.1') && $config['port'] === '3306') {
            $fallbackDsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                '3307',
                $config['name'],
                $config['charset']
            );

            $passwords = [$config['pass'], 'brewstock'];
            foreach ($passwords as $pass) {
                try {
                    $pdo = new PDO($fallbackDsn, $config['user'], $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                    ensureAppTables($pdo);
                    return $pdo;
                } catch (Throwable $fallbackEx) {
                    // Try next password option
                }
            }
        }

        $failed = true;
        return null;
    }
}

function ensureAppTables(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS INVENTORY_BATCHES (
            batch_record_id INT AUTO_INCREMENT PRIMARY KEY,
            owner_id VARCHAR(64) NOT NULL,
            sku VARCHAR(50) NOT NULL,
            product_name VARCHAR(100) NOT NULL,
            category VARCHAR(50) NOT NULL,
            batch_code VARCHAR(50) NOT NULL,
            quantity INT NOT NULL DEFAULT 0,
            unit VARCHAR(30) NOT NULL DEFAULT "units",
            expiry_date DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_owner (owner_id),
            INDEX idx_expiry (expiry_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS USER_SUPPLIERS (
            supplier_record_id INT AUTO_INCREMENT PRIMARY KEY,
            owner_id VARCHAR(64) NOT NULL,
            supplier_name VARCHAR(100) NOT NULL,
            contact_name VARCHAR(100) DEFAULT "",
            email VARCHAR(100) DEFAULT "",
            phone VARCHAR(20) DEFAULT "",
            category VARCHAR(50) NOT NULL,
            lead_time_days INT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT "active",
            notes TEXT,
            last_order_date DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_supplier_owner (owner_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS USER_REPORTS (
            report_record_id INT AUTO_INCREMENT PRIMARY KEY,
            owner_id VARCHAR(64) NOT NULL,
            report_type VARCHAR(50) NOT NULL,
            title VARCHAR(200) NOT NULL,
            period_label VARCHAR(100) NOT NULL,
            format VARCHAR(10) NOT NULL DEFAULT "PDF",
            period_key VARCHAR(20) NOT NULL DEFAULT "month",
            generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_report_owner (owner_id),
            INDEX idx_report_type (report_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS USER_NOTIFICATIONS (
            notification_id INT AUTO_INCREMENT PRIMARY KEY,
            owner_id VARCHAR(64) NOT NULL,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            related_id VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_owner_read (owner_id, is_read),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}
