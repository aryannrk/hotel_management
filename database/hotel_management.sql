-- ============================================
-- Hotel Management System Database
-- Delta Version
-- Created: 2082-09-03
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS hotel_management;
USE hotel_management;

-- ============================================
-- 1. USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'receptionist') DEFAULT 'receptionist',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. ROOMS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(10) UNIQUE NOT NULL,
    room_type ENUM('standard', 'deluxe', 'suite', 'presidential') NOT NULL,
    floor INT,
    capacity INT DEFAULT 2,
    price_per_night DECIMAL(10,2) NOT NULL,
    status ENUM('available', 'occupied', 'maintenance', 'reserved') DEFAULT 'available',
    description TEXT,
    amenities TEXT,
    room_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_room_number (room_number),
    INDEX idx_room_type (room_type),
    INDEX idx_status (status),
    INDEX idx_price (price_per_night)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. CUSTOMERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    id_proof_type VARCHAR(50),
    id_proof_number VARCHAR(100),
    is_deleted TINYINT DEFAULT 0,
    deleted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_full_name (full_name),
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_is_deleted (is_deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. BOOKINGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    total_nights INT,
    total_amount DECIMAL(10,2),
    advance_payment DECIMAL(10,2) DEFAULT 0,
    booking_status ENUM('confirmed', 'checked_in', 'checked_out', 'cancelled') DEFAULT 'confirmed',
    special_requests TEXT,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_booking_number (booking_number),
    INDEX idx_customer_id (customer_id),
    INDEX idx_room_id (room_id),
    INDEX idx_check_in_date (check_in_date),
    INDEX idx_check_out_date (check_out_date),
    INDEX idx_booking_status (booking_status),
    INDEX idx_booking_date (booking_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. PAYMENTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'online', 'bank_transfer') NOT NULL,
    transaction_id VARCHAR(100),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE RESTRICT,
    INDEX idx_booking_id (booking_id),
    INDEX idx_payment_date (payment_date),
    INDEX idx_status (status),
    INDEX idx_transaction_id (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. INVOICES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    booking_id INT NOT NULL,
    customer_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE,
    subtotal DECIMAL(10,2),
    tax DECIMAL(10,2),
    total_amount DECIMAL(10,2),
    paid_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE RESTRICT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_booking_id (booking_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. ACTIVITY LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. NOTIFICATIONS TABLE (Optional)
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    title VARCHAR(255),
    message TEXT,
    type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT SAMPLE DATA
-- ============================================

-- Insert Admin User (password: admin123)
-- Password hash for 'admin123' using bcrypt
INSERT INTO users (username, password, full_name, email, role, status) VALUES
('admin', '$2y$10$YourHashedPasswordHere92XxVzN8qZQZQZQZQZQZQZQZQZQZQZQ', 'System Administrator', 'admin@hotel.com', 'admin', 'active');

-- Insert Sample Receptionist (password: admin123)
INSERT INTO users (username, password, full_name, email, role, status) VALUES
('reception', '$2y$10$YourHashedPasswordHere92XxVzN8qZQZQZQZQZQZQZQZQZQZQZQ', 'John Doe', 'reception@hotel.com', 'receptionist', 'active');

-- Insert Sample Rooms
INSERT INTO rooms (room_number, room_type, floor, capacity, price_per_night, status, description, amenities) VALUES
('101', 'standard', 1, 2, 2500.00, 'available', 'Standard room with basic amenities including comfortable bed, TV, and private bathroom.', 'WiFi, TV, AC, Private Bathroom'),
('102', 'standard', 1, 2, 2500.00, 'available', 'Standard room with basic amenities including comfortable bed, TV, and private bathroom.', 'WiFi, TV, AC, Private Bathroom'),
('103', 'standard', 1, 2, 2500.00, 'available', 'Standard room with basic amenities.', 'WiFi, TV, AC, Private Bathroom'),
('104', 'standard', 1, 2, 2500.00, 'available', 'Standard room with basic amenities.', 'WiFi, TV, AC, Private Bathroom'),
('201', 'deluxe', 2, 2, 4500.00, 'available', 'Deluxe room with city view, king-size bed, and premium amenities.', 'WiFi, TV, AC, Mini Bar, City View, King Bed'),
('202', 'deluxe', 2, 2, 4500.00, 'available', 'Deluxe room with mountain view, king-size bed, and premium amenities.', 'WiFi, TV, AC, Mini Bar, Mountain View, King Bed'),
('203', 'deluxe', 2, 2, 4500.00, 'available', 'Deluxe room with garden view.', 'WiFi, TV, AC, Mini Bar, Garden View, King Bed'),
('301', 'suite', 3, 4, 8500.00, 'available', 'Spacious suite with living area, kitchenette, and luxury amenities.', 'WiFi, TV, AC, Mini Bar, Living Room, Kitchenette, Jacuzzi'),
('302', 'suite', 3, 4, 8500.00, 'available', 'Executive suite with separate bedroom, work desk, and premium amenities.', 'WiFi, TV, AC, Mini Bar, Work Desk, Separate Bedroom'),
('401', 'presidential', 4, 6, 15000.00, 'available', 'Presidential suite with luxury amenities, private terrace, and 24/7 butler service.', 'WiFi, TV, AC, Mini Bar, Private Terrace, Butler Service, Jacuzzi, Kitchen');

-- Insert Sample Customers
INSERT INTO customers (full_name, email, phone, address, id_proof_type, id_proof_number) VALUES
('Ram Sharma', 'ram.sharma@email.com', '9841012345', 'Kathmandu, Nepal', 'Citizenship', '12345-67890'),
('Sita Gurung', 'sita.gurung@email.com', '9841023456', 'Pokhara, Nepal', 'Passport', 'NP1234567'),
('Hari Prasad', 'hari.prasad@email.com', '9841034567', 'Biratnagar, Nepal', 'Citizenship', '23456-78901'),
('Gita Thapa', 'gita.thapa@email.com', '9841045678', 'Lalitpur, Nepal', 'Driving License', 'DL-123456'),
('Bikram Shah', 'bikram.shah@email.com', '9841056789', 'Bharatpur, Nepal', 'Citizenship', '34567-89012'),
('Sunita Karki', 'sunita.karki@email.com', '9841067890', 'Butwal, Nepal', 'Passport', 'NP2345678'),
('Rajesh Hamal', 'rajesh.hamal@email.com', '9841078901', 'Kathmandu, Nepal', 'Citizenship', '45678-90123'),
('Karishma Manandhar', 'karishma.manandhar@email.com', '9841089012', 'Pokhara, Nepal', 'Driving License', 'DL-234567'),
('Prakash Neupane', 'prakash.neupane@email.com', '9841090123', 'Dhangadhi, Nepal', 'Citizenship', '56789-01234'),
('Anjali KC', 'anjali.kc@email.com', '9841101234', 'Nepalgunj, Nepal', 'Passport', 'NP3456789');

-- Insert Sample Bookings
INSERT INTO bookings (booking_number, customer_id, room_id, check_in_date, check_out_date, total_nights, total_amount, advance_payment, booking_status, created_by) VALUES
('BK20240301001', 1, 101, '2024-03-01', '2024-03-03', 2, 5000.00, 2000.00, 'checked_out', 1),
('BK20240302002', 2, 201, '2024-03-02', '2024-03-05', 3, 13500.00, 5000.00, 'checked_in', 1),
('BK20240303003', 3, 301, '2024-03-03', '2024-03-06', 3, 25500.00, 10000.00, 'confirmed', 2),
('BK20240304004', 4, 102, '2024-03-04', '2024-03-06', 2, 5000.00, 2500.00, 'checked_in', 2),
('BK20240305005', 5, 202, '2024-03-05', '2024-03-08', 3, 13500.00, 5000.00, 'confirmed', 1),
('BK20240306006', 6, 302, '2024-03-06', '2024-03-09', 3, 25500.00, 10000.00, 'confirmed', 2),
('BK20240307007', 7, 401, '2024-03-07', '2024-03-10', 3, 45000.00, 20000.00, 'confirmed', 1),
('BK20240308008', 8, 103, '2024-03-08', '2024-03-10', 2, 5000.00, 2000.00, 'confirmed', 2),
('BK20240309009', 9, 203, '2024-03-09', '2024-03-12', 3, 13500.00, 5000.00, 'confirmed', 1),
('BK20240310010', 10, 104, '2024-03-10', '2024-03-12', 2, 5000.00, 2500.00, 'confirmed', 2);

-- Insert Sample Payments
INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status, notes) VALUES
(1, 2000.00, 'cash', NULL, 'completed', 'Advance payment'),
(1, 3000.00, 'card', 'TXN123456789', 'completed', 'Remaining payment'),
(2, 5000.00, 'cash', NULL, 'completed', 'Advance payment'),
(3, 10000.00, 'online', 'ONLINE123456', 'completed', 'Online booking payment'),
(4, 2500.00, 'card', 'CARD987654', 'completed', 'Card payment at check-in'),
(5, 5000.00, 'bank_transfer', 'BT202403001', 'completed', 'Bank transfer received'),
(6, 10000.00, 'cash', NULL, 'completed', 'Cash payment'),
(7, 20000.00, 'card', 'VIP123456', 'completed', 'Premium payment'),
(8, 2000.00, 'online', 'WEB789012', 'completed', 'Online booking'),
(9, 5000.00, 'cash', NULL, 'pending', 'Awaiting confirmation'),
(10, 2500.00, 'card', 'CARD456789', 'completed', 'Card payment');

-- Insert Sample Invoices
INSERT INTO invoices (invoice_number, booking_id, customer_id, issue_date, subtotal, tax, total_amount, paid_amount, status) VALUES
('INV20240301001', 1, 1, '2024-03-01', 5000.00, 650.00, 5650.00, 5000.00, 'paid'),
('INV20240302002', 2, 2, '2024-03-02', 13500.00, 1755.00, 15255.00, 5000.00, 'pending'),
('INV20240303003', 3, 3, '2024-03-03', 25500.00, 3315.00, 28815.00, 10000.00, 'pending'),
('INV20240304004', 4, 4, '2024-03-04', 5000.00, 650.00, 5650.00, 2500.00, 'pending'),
('INV20240305005', 5, 5, '2024-03-05', 13500.00, 1755.00, 15255.00, 5000.00, 'pending');

-- Insert Sample Activity Logs
INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES
(1, 'Login', 'User logged in successfully', '127.0.0.1'),
(1, 'Add Room', 'Added new room: 101', '127.0.0.1'),
(2, 'Create Booking', 'Created booking BK20240301001 for customer Ram Sharma', '127.0.0.1'),
(1, 'Record Payment', 'Recorded payment of NPR 2000 for booking BK20240301001', '127.0.0.1'),
(2, 'Check In', 'Checked in customer Sita Gurung to room 201', '127.0.0.1');

-- ============================================
-- STORED PROCEDURES
-- ============================================

DELIMITER //

-- Procedure to calculate total nights and amount for booking
CREATE PROCEDURE CalculateBookingTotal(IN p_booking_id INT)
BEGIN
    DECLARE v_check_in DATE;
    DECLARE v_check_out DATE;
    DECLARE v_room_id INT;
    DECLARE v_price_per_night DECIMAL(10,2);
    DECLARE v_nights INT;
    DECLARE v_total DECIMAL(10,2);
    
    SELECT check_in_date, check_out_date, room_id 
    INTO v_check_in, v_check_out, v_room_id
    FROM bookings WHERE id = p_booking_id;
    
    SELECT price_per_night INTO v_price_per_night
    FROM rooms WHERE id = v_room_id;
    
    SET v_nights = DATEDIFF(v_check_out, v_check_in);
    SET v_total = v_nights * v_price_per_night;
    
    UPDATE bookings 
    SET total_nights = v_nights, total_amount = v_total 
    WHERE id = p_booking_id;
END//

-- Procedure to generate monthly revenue report
CREATE PROCEDURE GenerateMonthlyRevenue(IN p_year INT, IN p_month INT)
BEGIN
    SELECT 
        DATE(payment_date) as date,
        SUM(amount) as daily_revenue,
        COUNT(*) as transaction_count,
        SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
        SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
        SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
        SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
    FROM payments 
    WHERE YEAR(payment_date) = p_year 
        AND MONTH(payment_date) = p_month 
        AND status = 'completed'
    GROUP BY DATE(payment_date)
    ORDER BY date DESC;
END//

-- Procedure to get room occupancy rate
CREATE PROCEDURE GetRoomOccupancyRate(IN p_start_date DATE, IN p_end_date DATE)
BEGIN
    SELECT 
        r.id,
        r.room_number,
        r.room_type,
        COUNT(b.id) as total_bookings,
        SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as current_occupancy,
        SUM(CASE WHEN b.booking_status IN ('checked_out', 'cancelled') THEN 1 ELSE 0 END) as past_bookings,
        (SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) / COUNT(r.id)) * 100 as occupancy_rate
    FROM rooms r
    LEFT JOIN bookings b ON r.id = b.room_id 
        AND b.check_in_date <= p_end_date 
        AND b.check_out_date >= p_start_date
    GROUP BY r.id
    ORDER BY r.room_number;
END//

DELIMITER ;

-- ============================================
-- TRIGGERS
-- ============================================

DELIMITER //

-- Trigger to auto-generate booking number
CREATE TRIGGER before_booking_insert
BEFORE INSERT ON bookings
FOR EACH ROW
BEGIN
    IF NEW.booking_number IS NULL OR NEW.booking_number = '' THEN
        SET NEW.booking_number = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND() * 10000), 4, '0'));
    END IF;
    
    IF NEW.total_nights IS NULL THEN
        SET NEW.total_nights = DATEDIFF(NEW.check_out_date, NEW.check_in_date);
    END IF;
    
    IF NEW.total_amount IS NULL THEN
        DECLARE v_price DECIMAL(10,2);
        SELECT price_per_night INTO v_price FROM rooms WHERE id = NEW.room_id;
        SET NEW.total_amount = NEW.total_nights * v_price;
    END IF;
END//

-- Trigger to update room status when booking status changes
CREATE TRIGGER after_booking_update
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    IF NEW.booking_status = 'checked_in' AND OLD.booking_status != 'checked_in' THEN
        UPDATE rooms SET status = 'occupied' WHERE id = NEW.room_id;
    ELSEIF NEW.booking_status = 'checked_out' AND OLD.booking_status != 'checked_out' THEN
        UPDATE rooms SET status = 'available' WHERE id = NEW.room_id;
    ELSEIF NEW.booking_status = 'cancelled' AND OLD.booking_status != 'cancelled' THEN
        UPDATE rooms SET status = 'available' WHERE id = NEW.room_id;
    END IF;
END//

-- Trigger to auto-generate invoice number
CREATE TRIGGER before_invoice_insert
BEFORE INSERT ON invoices
FOR EACH ROW
BEGIN
    IF NEW.invoice_number IS NULL OR NEW.invoice_number = '' THEN
        SET NEW.invoice_number = CONCAT('INV', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND() * 10000), 4, '0'));
    END IF;
END//

DELIMITER ;

-- ============================================
-- VIEWS FOR REPORTS
-- ============================================

-- View for daily revenue summary
CREATE OR REPLACE VIEW v_daily_revenue AS
SELECT 
    DATE(payment_date) as date,
    SUM(amount) as total_revenue,
    COUNT(*) as transactions,
    SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
    SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
    SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
    SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
FROM payments 
WHERE status = 'completed'
GROUP BY DATE(payment_date);

-- View for monthly revenue summary
CREATE OR REPLACE VIEW v_monthly_revenue AS
SELECT 
    YEAR(payment_date) as year,
    MONTH(payment_date) as month,
    DATE_FORMAT(payment_date, '%Y-%m') as month_year,
    SUM(amount) as total_revenue,
    COUNT(*) as transactions
FROM payments 
WHERE status = 'completed'
GROUP BY YEAR(payment_date), MONTH(payment_date);

-- View for room occupancy summary
CREATE OR REPLACE VIEW v_room_occupancy AS
SELECT 
    r.id,
    r.room_number,
    r.room_type,
    r.status as current_status,
    COUNT(b.id) as total_bookings,
    SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as current_guests,
    SUM(b.total_amount) as total_revenue_generated
FROM rooms r
LEFT JOIN bookings b ON r.id = b.room_id
GROUP BY r.id;

-- View for top customers
CREATE OR REPLACE VIEW v_top_customers AS
SELECT 
    c.id,
    c.full_name,
    c.phone,
    c.email,
    COUNT(b.id) as total_stays,
    SUM(b.total_amount) as total_spent,
    AVG(b.total_nights) as avg_stay_duration
FROM customers c
JOIN bookings b ON c.id = b.customer_id
WHERE b.booking_status IN ('checked_out', 'checked_in')
GROUP BY c.id
ORDER BY total_spent DESC;

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Additional indexes for better query performance
CREATE INDEX idx_bookings_dates ON bookings(check_in_date, check_out_date);
CREATE INDEX idx_payments_date_status ON payments(payment_date, status);
CREATE INDEX idx_customers_phone ON customers(phone);
CREATE INDEX idx_rooms_price ON rooms(price_per_night);

-- ============================================
-- SAMPLE QUERIES FOR TESTING
-- ============================================

-- Get available rooms for a date range
-- SELECT * FROM rooms WHERE status = 'available' 
-- AND id NOT IN (
--     SELECT room_id FROM bookings 
--     WHERE booking_status IN ('confirmed', 'checked_in')
--     AND check_in_date <= '2024-03-15' 
--     AND check_out_date >= '2024-03-10'
-- );

-- Get total revenue for current month
-- SELECT SUM(amount) as total_revenue FROM payments 
-- WHERE status = 'completed' 
-- AND MONTH(payment_date) = MONTH(CURRENT_DATE())
-- AND YEAR(payment_date) = YEAR(CURRENT_DATE());

-- Get occupancy rate for current date
-- SELECT 
--     (COUNT(CASE WHEN status = 'occupied' THEN 1 END) / COUNT(*)) * 100 as occupancy_rate
-- FROM rooms;

-- ============================================
-- END OF DATABASE SCRIPT
-- ============================================