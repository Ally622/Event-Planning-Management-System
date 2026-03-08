-- ============================================================
-- EVENTEASE - Event Planning Management System
-- Database Schema & Sample Data
-- ============================================================

CREATE DATABASE IF NOT EXISTS eventease_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventease_db;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','planner','client') NOT NULL DEFAULT 'client',
    avatar VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: clients
-- ============================================================
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    country VARCHAR(100) DEFAULT 'Kenya',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: events
-- ============================================================
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    category ENUM('Wedding','Conference','Birthday','Corporate','Festival','Exhibition','Social','Other') NOT NULL,
    description TEXT DEFAULT NULL,
    event_date DATE NOT NULL,
    start_time TIME DEFAULT NULL,
    end_time TIME DEFAULT NULL,
    venue VARCHAR(255) DEFAULT NULL,
    capacity INT DEFAULT 0,
    budget DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('Planning','Confirmed','Ongoing','Completed','Cancelled') DEFAULT 'Planning',
    client_id INT DEFAULT NULL,
    planner_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (planner_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: vendors
-- ============================================================
CREATE TABLE IF NOT EXISTS vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('Caterer','Decorator','Photographer','Videographer','Venue','Music','Transport','Security','Florist','Other') NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    rate DECIMAL(12,2) DEFAULT 0.00,
    rating DECIMAL(2,1) DEFAULT 0.0,
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: event_vendors (pivot)
-- ============================================================
CREATE TABLE IF NOT EXISTS event_vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    vendor_id INT NOT NULL,
    agreed_rate DECIMAL(12,2) DEFAULT 0.00,
    notes TEXT DEFAULT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    UNIQUE KEY unique_event_vendor (event_id, vendor_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: bookings
-- ============================================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(20) NOT NULL UNIQUE,
    client_id INT NOT NULL,
    event_id INT NOT NULL,
    guests INT DEFAULT 1,
    special_requests TEXT DEFAULT NULL,
    status ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: payments
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(20) NOT NULL UNIQUE,
    booking_id INT NOT NULL,
    client_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('Cash','M-Pesa','Bank Transfer','Card','Cheque') DEFAULT 'Cash',
    payment_date DATE NOT NULL,
    status ENUM('Pending','Completed','Failed','Refunded') DEFAULT 'Pending',
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Users (password = 'password123' hashed)
INSERT INTO users (name, email, password, role, phone) VALUES
('Administrator', 'admin@eventease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+254 700 000 001'),
('Jane Wanjiku', 'jane@eventease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'planner', '+254 701 111 222'),
('Mark Odhiambo', 'mark@eventease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'planner', '+254 702 333 444'),
('Alice Kamau', 'alice@client.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', '+254 703 555 666');

-- Clients
INSERT INTO clients (first_name, last_name, email, phone, address, city, country, notes) VALUES
('Alice', 'Kamau', 'alice@client.com', '+254 703 555 666', '14 Westlands Rd', 'Nairobi', 'Kenya', 'VIP client, prefers email communication'),
('Brian', 'Otieno', 'brian@gmail.com', '+254 704 777 888', '8 Mombasa Rd', 'Nairobi', 'Kenya', 'Referred by Alice'),
('Carol', 'Njeri', 'carol@email.com', '+254 705 999 000', '3 Karen Close', 'Nairobi', 'Kenya', NULL),
('David', 'Mwangi', 'david@corp.com', '+254 706 111 222', 'Upper Hill, Block A', 'Nairobi', 'Kenya', 'Corporate account - Mwangi Enterprises'),
('Esther', 'Achieng', 'esther@outlook.com', '+254 707 333 444', '22 Kileleshwa', 'Nairobi', 'Kenya', NULL),
('Frank', 'Gitau', 'frank@gmail.com', '+254 708 555 666', '5 Lavington', 'Nairobi', 'Kenya', 'Budget-conscious'),
('Grace', 'Mutuku', 'grace@email.com', '+254 709 777 888', 'Kilimani Apts', 'Nairobi', 'Kenya', NULL),
('Hassan', 'Ali', 'hassan@business.com', '+254 710 999 111', 'JKIA Business Park', 'Nairobi', 'Kenya', 'Requires Arabic-speaking staff');

-- Vendors
INSERT INTO vendors (name, category, email, phone, city, description, rate, rating) VALUES
('Golden Bites Catering', 'Caterer', 'info@goldenbites.com', '+254 720 100 200', 'Nairobi', 'Premium catering for all events', 85000.00, 4.8),
('Bloom & Deco', 'Decorator', 'bloom@deco.com', '+254 721 200 300', 'Nairobi', 'Floral and event decoration specialists', 45000.00, 4.6),
('LensArt Photography', 'Photographer', 'hello@lensart.com', '+254 722 300 400', 'Nairobi', 'Award-winning event photographers', 35000.00, 4.9),
('Serena Conference Centre', 'Venue', 'events@serena.com', '+254 723 400 500', 'Nairobi', 'Luxury conference and banquet venue', 150000.00, 4.7),
('Safari Park Hotel', 'Venue', 'info@safaripark.com', '+254 724 500 600', 'Nairobi', 'Iconic venue with outdoor gardens', 120000.00, 4.5),
('DJ Beats Kenya', 'Music', 'dj@beats.ke', '+254 725 600 700', 'Nairobi', 'Top DJs and live bands', 25000.00, 4.4),
('FleetMove Transport', 'Transport', 'fleet@move.com', '+254 726 700 800', 'Nairobi', 'Executive fleet for guest transport', 30000.00, 4.3),
('CineShots Video', 'Videographer', 'cinema@shots.ke', '+254 727 800 900', 'Nairobi', 'Cinematic wedding and event films', 40000.00, 4.7),
('Rose Garden Florist', 'Florist', 'roses@garden.ke', '+254 728 900 100', 'Nairobi', 'Custom floral arrangements', 18000.00, 4.5),
('Shield Security', 'Security', 'ops@shield.ke', '+254 729 010 101', 'Nairobi', 'Professional event security', 20000.00, 4.2);

-- Events
INSERT INTO events (title, category, description, event_date, start_time, end_time, venue, capacity, budget, status, client_id, planner_id) VALUES
('Alice & Brian Wedding', 'Wedding', 'A romantic garden wedding with 200 guests', '2026-04-15', '14:00:00', '22:00:00', 'Safari Park Hotel', 200, 850000.00, 'Confirmed', 1, 2),
('Mwangi Enterprises AGM', 'Conference', 'Annual General Meeting for 80 delegates', '2026-03-20', '08:00:00', '17:00:00', 'Serena Conference Centre', 80, 320000.00, 'Confirmed', 4, 2),
('Grace 30th Birthday Bash', 'Birthday', 'Glamorous 30th birthday party', '2026-04-28', '19:00:00', '01:00:00', 'Private Villa, Lavington', 120, 180000.00, 'Planning', 7, 3),
('Tech Innovation Summit', 'Exhibition', 'Annual technology exhibition and networking', '2026-05-10', '09:00:00', '18:00:00', 'KICC', 500, 1200000.00, 'Planning', 4, 2),
('Carol & Friends Garden Party', 'Social', 'Casual garden social for 50 guests', '2026-03-30', '12:00:00', '18:00:00', 'Karen Country Club', 50, 95000.00, 'Confirmed', 3, 3),
('Hassan Business Gala', 'Corporate', 'Annual corporate gala dinner', '2026-06-05', '18:00:00', '23:00:00', 'Radisson Blu', 150, 550000.00, 'Planning', 8, 2),
('Nairobi Food Festival', 'Festival', 'Three-day food and culture festival', '2026-07-18', '10:00:00', '20:00:00', 'Uhuru Park', 2000, 3500000.00, 'Planning', 5, 3),
('Frank Product Launch', 'Corporate', 'New product launch event', '2026-03-25', '10:00:00', '13:00:00', 'Westgate Mall', 200, 220000.00, 'Completed', 6, 2);

-- Event-Vendor Assignments
INSERT INTO event_vendors (event_id, vendor_id, agreed_rate) VALUES
(1, 1, 85000.00), (1, 2, 45000.00), (1, 3, 35000.00), (1, 5, 120000.00), (1, 8, 40000.00),
(2, 1, 70000.00), (2, 4, 150000.00), (2, 7, 30000.00),
(3, 1, 55000.00), (3, 2, 40000.00), (3, 6, 25000.00),
(4, 1, 120000.00), (4, 4, 150000.00), (4, 10, 20000.00),
(5, 9, 18000.00), (5, 6, 20000.00),
(8, 1, 50000.00), (8, 3, 30000.00);

-- Bookings
INSERT INTO bookings (booking_ref, client_id, event_id, guests, special_requests, status) VALUES
('BK-2026-001', 1, 1, 200, 'Halal food option needed for 20 guests', 'Confirmed'),
('BK-2026-002', 4, 2, 80, 'Projector and PA system required', 'Confirmed'),
('BK-2026-003', 7, 3, 120, 'Surprise entrance, keep secret from guest of honor', 'Confirmed'),
('BK-2026-004', 4, 4, 500, 'Multiple breakout rooms needed', 'Pending'),
('BK-2026-005', 3, 5, 50, 'Vegetarian menu for all guests', 'Confirmed'),
('BK-2026-006', 8, 6, 150, 'Dress code: Black tie', 'Pending'),
('BK-2026-007', 5, 7, 2000, 'Multiple food stalls, cultural performances', 'Pending'),
('BK-2026-008', 6, 8, 200, 'Media press kit needed', 'Confirmed');

-- Payments
INSERT INTO payments (receipt_no, booking_id, client_id, amount, payment_method, payment_date, status, notes) VALUES
('RCP-2026-001', 1, 1, 425000.00, 'Bank Transfer', '2026-01-15', 'Completed', '50% deposit'),
('RCP-2026-002', 1, 1, 425000.00, 'Bank Transfer', '2026-04-10', 'Pending', 'Balance payment'),
('RCP-2026-003', 2, 4, 320000.00, 'Cheque', '2026-02-10', 'Completed', 'Full payment'),
('RCP-2026-004', 3, 7, 90000.00, 'M-Pesa', '2026-02-20', 'Completed', '50% deposit'),
('RCP-2026-005', 5, 3, 95000.00, 'Cash', '2026-03-01', 'Completed', 'Full payment'),
('RCP-2026-006', 8, 6, 110000.00, 'Bank Transfer', '2026-01-25', 'Completed', '50% deposit'),
('RCP-2026-007', 8, 6, 110000.00, 'Card', '2026-03-24', 'Completed', 'Balance payment');
