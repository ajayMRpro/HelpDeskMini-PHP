<?php
require_once 'dbConnect.php';

$conn = getConnection();

// Drop existing tables to recreate with new structure
mysqli_query($conn, "DROP TABLE IF EXISTS comments");
mysqli_query($conn, "DROP TABLE IF EXISTS tickets");
mysqli_query($conn, "DROP TABLE IF EXISTS users");
mysqli_query($conn, "DROP TABLE IF EXISTS sla_policies");

// Create users table
$query = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'employee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!mysqli_query($conn, $query)) {
    die("Error creating users table: " . mysqli_error($conn));
}

// Create tickets table
$query = "CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'open',
    priority VARCHAR(20) DEFAULT 'medium',
    category VARCHAR(100),
    assigned_to INT,
    created_by INT,
    sla_due_date TIMESTAMP NULL,
    sla_status VARCHAR(50) DEFAULT 'on_track',
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
)";

if (!mysqli_query($conn, $query)) {
    die("Error creating tickets table: " . mysqli_error($conn));
}

// Create comments table
$query = "CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT,
    comment TEXT NOT NULL,
    created_by INT,
    is_internal TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
)";

if (!mysqli_query($conn, $query)) {
    die("Error creating comments table: " . mysqli_error($conn));
}

// Create SLA policies table
$query = "CREATE TABLE IF NOT EXISTS sla_policies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    priority VARCHAR(20) NOT NULL,
    response_time_hours INT NOT NULL,
    resolution_time_hours INT NOT NULL
)";

if (!mysqli_query($conn, $query)) {
    die("Error creating sla_policies table: " . mysqli_error($conn));
}

// Insert sample SLA policies if not exists
$query = "INSERT IGNORE INTO sla_policies (priority, response_time_hours, resolution_time_hours) VALUES
    ('low', 24, 120),
    ('medium', 8, 48),
    ('high', 2, 24),
    ('critical', 1, 8)";

if (!mysqli_query($conn, $query)) {
    die("Error inserting SLA policies: " . mysqli_error($conn));
}

// Insert sample users if not exists
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$employee_password = password_hash('ajay123', PASSWORD_DEFAULT);
$employee_password2 = password_hash('jane123', PASSWORD_DEFAULT);

$query = "INSERT IGNORE INTO users (username, name, email, password, role) VALUES
    ('admin', 'Admin User', 'admin@helpdesk.com', ?, 'admin'),
    ('ajay', 'Ajay Support', 'ajay@helpdesk.com', ?, 'employee'),
    ('jane', 'Jane Support', 'jane@helpdesk.com', ?, 'employee'),
    ('emp1', 'Employee One', 'emp1@helpdesk.com', ?, 'employee')";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ssss", $admin_password, $employee_password, $employee_password2, $employee_password);

if (!mysqli_stmt_execute($stmt)) {
    die("Error inserting sample users: " . mysqli_error($conn));
}

echo "Database initialized successfully!";
?>