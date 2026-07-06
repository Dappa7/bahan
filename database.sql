-- Create Database
CREATE DATABASE IF NOT EXISTS persediaan_penolong;
USE persediaan_penolong;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'operator', 'supervisor') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Items table (Bahan Penolong)
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    stock INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 5,
    unit VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_code VARCHAR(50) UNIQUE NOT NULL,
    item_id INT NOT NULL,
    type ENUM('in', 'out_usage', 'out_damaged') NOT NULL,
    quantity INT NOT NULL,
    description TEXT,
    user_id INT NOT NULL,
    transaction_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO users (username, password, name, role) VALUES
('admin', '$2y$10$7J/NIiReUHxaydTmasUXgOFxnQe9.7jrOpcV0VE6ym34yIt3YbgBa', 'System Administrator', 'admin'),
('operator', '$2y$10$hOcfR4KdDV0gtxGFm2JzuOlBzbYh622j86f2ESvaEa44O2GBpKsUq', 'Inventory Operator', 'operator'),
('supervisor', '$2y$10$rcTH7FHTK.AuYmRsqIWDSef8xkkuUNZNt42mCcoEuHpPcY4HWYZBu', 'Inventory Supervisor', 'supervisor')
ON DUPLICATE KEY UPDATE id=id;

-- Seed sampel
INSERT INTO items (code, name, description, stock, min_stock, unit) VALUES
('BPN-001', 'Lakban Plastik Coklat 2 Inch', 'Lakban coklat untuk packing kardus produk', 25, 10, 'Roll'),
('BPN-002', 'Tali Rafia Hitam Gulung', 'Tali pengikat kardus / kemasan luar', 8, 5, 'Roll'),
('BPN-003', 'Pita Label Printer thermal', 'Pita printer label barcode', 3, 5, 'Pcs'),
('BPN-004', 'Stretch Film Wrapping', 'Plastik wrapping pembungkus palet barang', 15, 6, 'Roll'),
('BPN-005', 'Karung Goni Baru 50kg', 'Karung goni pelindung karung dalam', 50, 20, 'Pcs')
ON DUPLICATE KEY UPDATE id=id;

-- Seed transaksi
INSERT INTO transactions (transaction_code, item_id, type, quantity, description, user_id, transaction_date) VALUES
('TRX-IN-20260601-0001', 1, 'in', 30, 'Penerimaan stok awal dari supplier PT Kemasan Indah', 1, '2026-06-01'),
('TRX-OUT-20260602-0001', 1, 'out_usage', 5, 'Pemakaian untuk packing produk batch A', 2, '2026-06-02'),
('TRX-IN-20260603-0001', 2, 'in', 10, 'Pembelian tali rafia lokal Toko Bangunan', 1, '2026-06-03'),
('TRX-OUT-20260604-0001', 2, 'out_usage', 2, 'Pengikatan palet pengiriman kargo', 2, '2026-06-04'),
('TRX-IN-20260605-0001', 3, 'in', 5, 'Penerimaan barang dari pengadaan kantor', 1, '2026-06-05'),
('TRX-OUT-20260606-0001', 3, 'out_usage', 2, 'Pemakaian printer label barcode gudang 1', 2, '2026-06-06'),
('TRX-OUT-20260606-0002', 4, 'out_damaged', 2, 'Roll plastik wrapping sobek karena jatuh basah', 2, '2026-06-06')
ON DUPLICATE KEY UPDATE id=id;

-- Packing table
CREATE TABLE IF NOT EXISTS packing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    packing_code VARCHAR(50) UNIQUE NOT NULL,
    quantity INT NOT NULL,
    shift ENUM('1', '2', '3') NOT NULL,
    packing_date DATE NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed packing data
INSERT INTO packing (packing_code, quantity, shift, packing_date, user_id) VALUES
('PCK-20260618-0001', 150, '1', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 2),
('PCK-20260618-0002', 130, '2', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 2),
('PCK-20260618-0003', 110, '3', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 2),

('PCK-20260619-0001', 80, '1', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 2),
('PCK-20260619-0002', 70, '2', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 2),
('PCK-20260619-0003', 60, '3', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 2),

('PCK-20260620-0001', 200, '1', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 2),
('PCK-20260620-0002', 180, '2', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 2),
('PCK-20260620-0003', 150, '3', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 2),

('PCK-20260621-0001', 45, '1', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 2),
('PCK-20260621-0002', 40, '2', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 2),
('PCK-20260621-0003', 35, '3', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 2),

('PCK-20260622-0001', 120, '1', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 2),
('PCK-20260622-0002', 110, '2', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 2),
('PCK-20260622-0003', 100, '3', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 2),

('PCK-20260623-0001', 180, '1', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2),
('PCK-20260623-0002', 160, '2', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2),
('PCK-20260623-0003', 140, '3', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2),

('PCK-20260624-0001', 60, '1', CURDATE(), 2),
('PCK-20260624-0002', 50, '2', CURDATE(), 2),
('PCK-20260624-0003', 40, '3', CURDATE(), 2)
ON DUPLICATE KEY UPDATE id=id;

