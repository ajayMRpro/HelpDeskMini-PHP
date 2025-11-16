<?php
$conn = mysqli_connect("localhost", "root", "");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create database if it doesn't exist
$query = "CREATE DATABASE IF NOT EXISTS helpdesk_db";
if (mysqli_query($conn, $query)) {
    // Select the database
    mysqli_select_db($conn, "helpdesk_db");
} else {
    die("Error creating database: " . mysqli_error($conn));
}

// Set charset to UTF8
mysqli_set_charset($conn, "utf8mb4");

// Function to get database connection
function getConnection() {
    global $conn;
    return $conn;
}

// Function to format dates
function formatDate($date) {
    return date('M j, Y', strtotime($date));
}

// Function to calculate SLA status
function calculateSLAStatus($priority, $created_at) {
    $conn = getConnection();
    $stmt = mysqli_prepare($conn, "SELECT response_time_hours, resolution_time_hours FROM sla_policies WHERE priority = ?");
    mysqli_stmt_bind_param($stmt, "s", $priority);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $policy = mysqli_fetch_assoc($result);
    
    if (!$policy) return 'on_track';
    
    $created = strtotime($created_at);
    $now = time();
    $hours_elapsed = ($now - $created) / 3600;
    
    if ($hours_elapsed >= $policy['resolution_time_hours']) {
        return 'breached';
    } elseif ($hours_elapsed >= ($policy['resolution_time_hours'] * 0.8)) {
        return 'at_risk';
    }
    
    return 'on_track';
}
?>