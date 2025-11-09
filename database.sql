

-- Users table (teachers/administrators)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher') DEFAULT 'teacher',
    full_name VARCHAR(100),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Equipment categories table
CREATE TABLE equipment_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Equipment table
CREATE TABLE equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT,
    quantity INT DEFAULT 1,
    available_quantity INT DEFAULT 1,
    status ENUM('available', 'partially_available', 'unavailable') DEFAULT 'available',
    condition_status ENUM('excellent', 'good', 'fair', 'poor', 'damaged') DEFAULT 'good',
    location VARCHAR(100),
    purchase_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES equipment_categories(id) ON DELETE SET NULL
);

-- Borrowers table (students)
CREATE TABLE borrowers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE,
    name VARCHAR(100) NOT NULL,
    class VARCHAR(20) NOT NULL,
    grade VARCHAR(10),
    contact_info VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    borrower_id INT NOT NULL,
    quantity_borrowed INT DEFAULT 1,
    borrowed_date DATE NOT NULL,
    expected_return_date DATE NOT NULL,
    actual_return_date DATE NULL,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    condition_on_borrow ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
    condition_on_return ENUM('excellent', 'good', 'fair', 'poor', 'damaged') DEFAULT NULL,
    notes TEXT,
    issued_by INT,
    returned_to INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (borrower_id) REFERENCES borrowers(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (returned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- Equipment maintenance log
CREATE TABLE maintenance_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    maintenance_type ENUM('repair', 'cleaning', 'inspection', 'replacement') NOT NULL,
    description TEXT,
    cost DECIMAL(10,2) DEFAULT 0.00,
    performed_by INT,
    performed_date DATE NOT NULL,
    next_maintenance_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert sample data
INSERT INTO users (username, password, role, full_name, email) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', 'admin@school.edu'),
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'John Smith', 'john.smith@school.edu'),
('teacher2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Sarah Johnson', 'sarah.johnson@school.edu');

-- Password for all sample users: password

INSERT INTO equipment_categories (name, description) VALUES
('Ball Sports', 'Balls for various sports like basketball, soccer, volleyball'),
('Racket Sports', 'Rackets and related equipment for tennis, badminton'),
('Team Sports', 'Equipment for team-based sports'),
('Individual Sports', 'Equipment for individual athletic activities'),
('Fitness Equipment', 'General fitness and training equipment');

INSERT INTO equipment (name, description, category_id, quantity, available_quantity, status, condition_status, location) VALUES
('Basketball', 'Official size 7 basketball for indoor courts', 1, 10, 8, 'available', 'excellent', 'Gym Storage Room A'),
('Soccer Ball', 'Size 5 soccer ball for outdoor play', 1, 15, 12, 'available', 'good', 'Field Equipment Shed'),
('Volleyball', 'Official volleyball for indoor play', 1, 12, 10, 'available', 'excellent', 'Gym Storage Room B'),
('Tennis Racket', 'Professional grade tennis racket', 2, 8, 6, 'available', 'good', 'Sports Equipment Room'),
('Badminton Racket Set', 'Complete set of badminton rackets and shuttlecocks', 2, 6, 4, 'available', 'fair', 'Sports Equipment Room'),
('Cricket Bat', 'Willow cricket bat with protective gear', 3, 4, 3, 'available', 'good', 'Field Equipment Shed'),
('Table Tennis Set', 'Complete table tennis setup with paddles and balls', 2, 3, 2, 'available', 'excellent', 'Recreation Room'),
('Baseball Glove', 'Leather baseball glove for fielding', 3, 20, 18, 'available', 'good', 'Sports Equipment Room'),
('Hockey Stick', 'Field hockey stick with ball', 3, 16, 14, 'available', 'good', 'Field Equipment Shed'),
('Swimming Goggles', 'Anti-fog swimming goggles', 4, 25, 20, 'available', 'excellent', 'Pool Equipment Room');

INSERT INTO borrowers (student_id, name, class, grade) VALUES
('STU001', 'Alice Johnson', '10A', '10'),
('STU002', 'Bob Wilson', '9B', '9'),
('STU003', 'Charlie Brown', '11C', '11'),
('STU004', 'Diana Prince', '10B', '10'),
('STU005', 'Edward Norton', '9A', '9'),
('STU006', 'Fiona Green', '11A', '11'),
('STU007', 'George Miller', '10C', '10'),
('STU008', 'Helen Troy', '9C', '9');

INSERT INTO transactions (equipment_id, borrower_id, quantity_borrowed, borrowed_date, expected_return_date, status, condition_on_borrow, issued_by) VALUES
(1, 1, 1, '2024-01-15', '2024-01-22', 'returned', 'excellent', 2),
(2, 2, 1, '2024-01-16', '2024-01-23', 'returned', 'good', 2),
(3, 3, 1, '2024-01-10', '2024-01-17', 'returned', 'excellent', 3),
(4, 4, 1, '2024-01-12', '2024-01-19', 'returned', 'good', 2),
(5, 5, 1, '2024-01-18', '2024-01-25', 'borrowed', 'fair', 3),
(6, 6, 1, '2024-01-20', '2024-01-27', 'borrowed', 'good', 2),
(7, 7, 1, '2024-01-14', '2024-01-21', 'overdue', 'excellent', 3);

-- Update equipment quantities based on active borrowings
UPDATE equipment SET available_quantity = quantity - (
    SELECT COALESCE(SUM(quantity_borrowed), 0)
    FROM transactions
    WHERE equipment_id = equipment.id AND status = 'borrowed'
);

-- Update equipment status based on availability
UPDATE equipment SET status =
    CASE
        WHEN available_quantity = 0 THEN 'unavailable'
        WHEN available_quantity < quantity THEN 'partially_available'
        ELSE 'available'
    END;