<?php
require_once 'dbConnect.php';
$conn = getConnection();
$result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM tickets");
if (!$result) {
    echo "Query error: " . mysqli_error($conn);
    exit(1);
}
$row = mysqli_fetch_assoc($result);
echo "tickets_count=" . ($row['cnt'] ?? 0) . "\n";
?>