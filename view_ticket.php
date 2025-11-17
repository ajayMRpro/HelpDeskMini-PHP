<?php 
session_start();
require_once 'dbConnect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

$conn = getConnection();

$query = "SELECT t.*, u.name as assigned_to_name, c.name as creator_name
          FROM tickets t
          LEFT JOIN users u ON t.assigned_to = u.id
          LEFT JOIN users c ON t.created_by = c.id
          WHERE t.id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$ticket = mysqli_fetch_assoc($result);

if (!$ticket) {
    header('Location: index.php');
    exit;
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $query = "UPDATE tickets 
              SET status = ?, updated_at = CURRENT_TIMESTAMP
              WHERE id = ?";
              
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $_POST['status'], $id);
    mysqli_stmt_execute($stmt);
    
    header("Location: view_ticket.php?id=$id");
    exit;
}

// Handle new comments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $query = "INSERT INTO comments (ticket_id, created_by, comment, is_internal)
              VALUES (?, ?, ?, ?)";
              
    $stmt = mysqli_prepare($conn, $query);
    $user_id = $_SESSION['user_id'];
    $is_internal = isset($_POST['is_internal']) ? 1 : 0;
    mysqli_stmt_bind_param($stmt, "iisi", $id, $user_id, $_POST['comment'], $is_internal);
    mysqli_stmt_execute($stmt);
    
    header("Location: view_ticket.php?id=$id");
    exit;
}

// Get comments
$query = "SELECT c.*, u.name as user_name
          FROM comments c
          LEFT JOIN users u ON c.created_by = u.id
          WHERE c.ticket_id = ?
          ORDER BY c.created_at DESC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$comments = [];
while ($row = mysqli_fetch_assoc($result)) {
    $comments[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo $id; ?> - <?php echo htmlspecialchars($ticket['title']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <h2>HelpDesk</h2>
        </div>
        <nav class="nav-menu">
            <a href="index.php" class="nav-item">
                Dashboard
            </a>
        </nav>
    </div>

    <div class="main-content">
        <header class="page-header" style="background: #85a4daff; border-radius: 10px; padding: 20px 24px;">
            <div>
                <h1>Ticket #<?php echo $id; ?></h1>
                <p class="subtitle"><?php echo htmlspecialchars($ticket['title']); ?></p>
            </div>
            <a href="/" class="btn btn-secondary" aria-label="Back to dashboard">
                <span>←</span> Back to Dashboard
            </a>
        </header>

        <div class="ticket-detail-grid">
            <div class="ticket-main-info">
                <div class="ticket-header-detail">
                    <h2><?php echo htmlspecialchars($ticket['title']); ?></h2>
                    <div class="ticket-badges">
                        <span class="badge priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                        <span class="badge status-<?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span>
                        <?php if ($ticket['category']): ?>
                            <span class="badge category"><?php echo htmlspecialchars($ticket['category']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="ticket-description-box">
                    <h3>Description</h3>
                    <p><?php echo nl2br(htmlspecialchars($ticket['description'])); ?></p>
                </div>

                <div class="ticket-meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Created By</span>
                        <span class="meta-value"><?php echo htmlspecialchars($ticket['creator_name']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Created On</span>
                        <span class="meta-value"><?php echo formatDate($ticket['created_at']); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Assigned To</span>
                        <span class="meta-value"><?php echo $ticket['assigned_to_name'] ?? 'Unassigned'; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Last Updated</span>
                        <span class="meta-value"><?php echo formatDate($ticket['updated_at']); ?></span>
                    </div>
                </div>

                <div class="comments-section">
                    <h3>Comments & Updates</h3>
                    <div class="comments-list">
                        <?php if (empty($comments)): ?>
                            <div class="no-comments-box">
                                No comments yet
                            </div>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment-item <?php echo $comment['is_internal'] ? 'internal-comment' : ''; ?>">
                                    <div class="comment-header">
                                        <div class="comment-author">
                                            <div class="avatar">
                                                <?php echo strtoupper(substr($comment['user_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                                                <small><?php echo formatDate($comment['created_at']); ?></small>
                                                <?php if ($comment['is_internal']): ?>
                                                    <span class="internal-badge">Internal Note</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="comment-body">
                                        <p><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="comment-form-box">
                        <h4>Add Comment</h4>
                        <form method="POST">
                            <textarea 
                                name="comment" 
                                rows="4" 
                                placeholder="Type your comment here..."
                                required
                            ></textarea>
                            <div class="comment-form-actions">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_internal"> 
                                    Mark as internal note
                                </label>
                                <button type="submit" class="btn btn-primary">
                                    Add Comment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ticket-sidebar">
                <div class="sidebar-card">
                    <h3>Update Status</h3>
                    <form method="POST">
                        <select name="status" class="form-control" onchange="this.form.submit()">
                            <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $ticket['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </form>
                </div>

                <div class="sidebar-card sla-card">
                    <h3>SLA Status</h3>
                    <div class="sla-status-big">
                        <?php $sla_status = calculateSLAStatus($ticket['priority'], $ticket['created_at']); ?>
                        <div class="sla-indicator-large sla-<?php echo $sla_status; ?>">
                            <span class="sla-dot-large"></span>
                            <?php echo ucfirst($sla_status); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>