<?php
session_start();
require_once 'dbConnect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$conn = getConnection();
$message = '';

// Handle ticket status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $ticket_id = (int)$_POST['ticket_id'];
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $assigned_to = (int)$_POST['assigned_to'];

        $query = "UPDATE tickets SET status = ?, assigned_to = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sii", $status, $assigned_to, $ticket_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = 'Ticket updated successfully!';
        } else {
            $message = 'Error updating ticket: ' . mysqli_error($conn);
        }
    } elseif ($_POST['action'] === 'add_comment') {
        $ticket_id = (int)$_POST['ticket_id'];
        $comment_text = mysqli_real_escape_string($conn, $_POST['comment']);
        $created_by = $_SESSION['user_id'];

        $query = "INSERT INTO comments (ticket_id, comment, created_by, is_internal) VALUES (?, ?, ?, 1)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isi", $ticket_id, $comment_text, $created_by);

        if (mysqli_stmt_execute($stmt)) {
            $message = 'Comment added successfully!';
        } else {
            $message = 'Error adding comment: ' . mysqli_error($conn);
        }
    }
}

// Get all tickets with employee info
$query = "SELECT t.*, u.name as assigned_to_name, created_by_user.name as created_by_name,
         (SELECT COUNT(*) FROM comments WHERE ticket_id = t.id) as comment_count
         FROM tickets t
         LEFT JOIN users u ON t.assigned_to = u.id
         LEFT JOIN users created_by_user ON t.created_by = created_by_user.id
         ORDER BY t.created_at DESC";

$result = mysqli_query($conn, $query);
$tickets = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Get all employees for assignment dropdown
$employees_query = "SELECT id, name FROM users WHERE role = 'employee' ORDER BY name";
$employees_result = mysqli_query($conn, $employees_query);
$employees = mysqli_fetch_all($employees_result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HelpDesk</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .admin-header .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-role {
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .logout-btn {
            padding: 8px 16px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #dc2626;
        }

        .admin-ticket-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary);
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .ticket-title {
            color: var(--dark);
            font-size: 1.1rem;
            font-weight: 700;
        }

        .ticket-id {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .ticket-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .detail-label {
            font-size: 0.8rem;
            color: var(--gray);
            text-transform: uppercase;
            font-weight: 600;
        }

        .detail-value {
            color: var(--dark);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .ticket-description {
            background: var(--light-gray);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            color: var(--gray);
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .admin-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
            padding-top: 20px;
            border-top: 2px solid var(--border);
        }

        .action-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .action-label {
            font-size: 0.85rem;
            color: var(--dark);
            font-weight: 600;
        }

        .action-select, .action-textarea {
            padding: 10px;
            border: 2px solid var(--border);
            border-radius: 6px;
            font-size: 0.9rem;
            font-family: inherit;
        }

        .action-select:focus, .action-textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .update-btn, .comment-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .update-btn {
            background: var(--success);
            color: white;
        }

        .update-btn:hover {
            background: #059669;
        }

        .comment-btn {
            background: var(--primary);
            color: white;
        }

        .comment-btn:hover {
            background: var(--primary-dark);
        }

        .message-box {
            background: #d1fae5;
            border: 2px solid var(--success);
            color: var(--success);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .status-select {
            background: white;
        }

        .comments-preview {
            background: var(--light-gray);
            border-radius: 8px;
            padding: 12px;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <h2>HelpDesk</h2>
        </div>
        <nav class="nav-menu">
            <a href="admin_dashboard.php" class="nav-item active">
                Admin Dashboard
            </a>
        </nav>
    </div>

    <div class="main-content">
        <div class="admin-header" style="background: #85a4daff; border-radius: 10px; padding: 20px 24px;">
            <div>
                <h1>Admin Dashboard</h1>
                <p class="subtitle">Manage and resolve support tickets</p>
            </div>
            <div class="user-info">
                <span class="user-role">ADMIN</span>
                <span style="color: var(--dark); font-weight: 600;"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <form method="POST" action="logout.php" style="display: inline;">
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message-box"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <?php
            $stats = [
                'total' => count($tickets),
                'open' => count(array_filter($tickets, fn($t) => $t['status'] === 'open')),
                'in_progress' => count(array_filter($tickets, fn($t) => $t['status'] === 'in_progress')),
                'closed' => count(array_filter($tickets, fn($t) => $t['status'] === 'closed'))
            ];
            ?>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['open']; ?></div>
                <div class="stat-label">Open</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $stats['closed']; ?></div>
                <div class="stat-label">Closed</div>
            </div>
        </div>

        <!-- Tickets List -->
        <div>
            <h2 style="color: var(--dark); margin-bottom: 20px;">All Tickets</h2>
            
            <?php if (empty($tickets)): ?>
                <div class="no-tickets">No tickets found</div>
            <?php else: ?>
                <?php foreach ($tickets as $ticket): ?>
                    <div class="admin-ticket-card">
                        <div class="ticket-header">
                            <div>
                                <div class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></div>
                                <div class="ticket-id">Ticket #<?php echo $ticket['id']; ?></div>
                            </div>
                            <div>
                                <span class="badge priority-<?php echo $ticket['priority']; ?>">
                                    <?php echo ucfirst($ticket['priority']); ?>
                                </span>
                                <span class="badge status-<?php echo $ticket['status']; ?>" style="margin-left: 10px;">
                                    <?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?>
                                </span>
                            </div>
                        </div>

                        <div class="ticket-details">
                            <div class="detail-item">
                                <div class="detail-label">Created By</div>
                                <div class="detail-value"><?php echo htmlspecialchars($ticket['created_by_name'] ?? 'Unknown'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Category</div>
                                <div class="detail-value"><?php echo htmlspecialchars($ticket['category'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Created</div>
                                <div class="detail-value"><?php echo formatDate($ticket['created_at']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Comments</div>
                                <div class="detail-value"><?php echo $ticket['comment_count']; ?></div>
                            </div>
                        </div>

                        <div class="ticket-description">
                            <?php echo htmlspecialchars($ticket['description']); ?>
                        </div>

                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">

                            <div class="admin-actions">
                                <div class="action-group">
                                    <label class="action-label">Update Status</label>
                                    <select name="status" class="action-select status-select">
                                        <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                                        <option value="in_progress" <?php echo $ticket['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </div>

                                <div class="action-group">
                                    <label class="action-label">Assign To</label>
                                    <select name="assigned_to" class="action-select">
                                        <option value="0">Unassigned</option>
                                        <?php foreach ($employees as $employee): ?>
                                            <option value="<?php echo $employee['id']; ?>" <?php echo $ticket['assigned_to'] == $employee['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($employee['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="action-group">
                                    <button type="submit" class="update-btn">Update Ticket</button>
                                </div>
                            </div>
                        </form>

                        <!-- Add Internal Comment -->
                        <form method="POST" action="" style="margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--border);">
                            <input type="hidden" name="action" value="add_comment">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">

                            <div class="action-group" style="margin-bottom: 15px;">
                                <label class="action-label">Add Internal Note</label>
                                <textarea name="comment" class="action-textarea" rows="3" placeholder="Add an internal comment..." required></textarea>
                            </div>
                            <button type="submit" class="comment-btn">Add Comment</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
