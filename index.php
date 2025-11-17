<?php 
session_start();
require_once 'dbConnect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helpdesk - Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <h2>HelpDesk</h2>
        </div>
        <nav class="nav-menu">
            <a href="index.php" class="nav-item active">
                Dashboard
            </a>
        </nav>
        <div class="sla-legend">
            <h4>SLA Status</h4>
            <div class="legend-item">
                <span class="dot sla-on-track"></span> On Track
            </div>
            <div class="legend-item">
                <span class="dot sla-at-risk"></span> At Risk
            </div>
            <div class="legend-item">
                <span class="dot sla-breached"></span> Breached
            </div>
        </div>
    </div>

    <div class="main-content">
        <header class="page-header" style="background: #85a4daff; border-radius: 10px; padding: 20px 24px;">
            <div>
                <h1>Hello — your Ticket Dashboard</h1>
                <p class="subtitle">A friendly overview of recent requests. Click any ticket to see details or create a new one.</p>
            </div>
            <div style="display: flex; gap: 15px; align-items: center;">
                <span style="color: var(--dark); font-weight: 600;">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="add_ticket.php" class="btn btn-primary" aria-label="Create a new ticket">
                    Create Ticket
                </a>
                <form method="POST" action="logout.php" style="display: inline;">
                    <button type="submit" class="btn btn-danger">Logout</button>
                </form>
            </div>
        </header>

        <div class="stats-grid">
            <?php
            $stats = [
                'open' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tickets WHERE status = 'open'"))[0],
                'in_progress' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'"))[0],
                'closed' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tickets WHERE status = 'closed'"))[0],
                'at_risk' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tickets WHERE sla_status IN ('at_risk', 'breached')"))[0]
            ];
            ?>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $stats['open']; ?></h3>
                    <p>Open Tickets</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $stats['in_progress']; ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $stats['closed']; ?></h3>
                    <p>Closed</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $stats['at_risk']; ?></h3>
                    <p>SLA At Risk</p>
                </div>
            </div>
        </div>

        <div class="filters-section">
            <div class="filter-group">
                <label>Status:</label>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="status" data-value="all">All</button>
                    <button class="filter-btn" data-filter="status" data-value="open">Open</button>
                    <button class="filter-btn" data-filter="status" data-value="in_progress">In Progress</button>
                    <button class="filter-btn" data-filter="status" data-value="closed">Closed</button>
                </div>
            </div>
            <div class="filter-group">
                <label>Priority:</label>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="priority" data-value="all">All</button>
                    <button class="filter-btn" data-filter="priority" data-value="critical">Critical</button>
                    <button class="filter-btn" data-filter="priority" data-value="high">High</button>
                    <button class="filter-btn" data-filter="priority" data-value="medium">Medium</button>
                    <button class="filter-btn" data-filter="priority" data-value="low">Low</button>
                </div>
            </div>
        </div>

        <div class="tickets-container">
            <div id="ticketsTable" class="tickets-table">
                <div class="table-header">
                    <div class="th-id">#</div>
                    <div class="th-title">Title</div>
                    <div class="th-priority">Priority</div>
                    <div class="th-status">Status</div>
                    <div class="th-sla">SLA</div>
                    <div class="th-assigned">Assigned To</div>
                    <div class="th-created">Created</div>
                    <div class="th-comments">💬</div>
                    <div class="th-actions">Actions</div>
                </div>
                <div id="ticketsBody">
                    <?php
                    $status_filter = isset($_GET['status']) && $_GET['status'] != 'all' ? $_GET['status'] : null;
                    $priority_filter = isset($_GET['priority']) && $_GET['priority'] != 'all' ? $_GET['priority'] : null;

                    $query = "SELECT t.*, u.name as assigned_to_name,
                            (SELECT COUNT(*) FROM comments WHERE ticket_id = t.id) as comment_count
                            FROM tickets t
                            LEFT JOIN users u ON t.assigned_to = u.id
                            WHERE 1=1";

                    if ($status_filter) {
                        $query .= " AND t.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
                    }
                    if ($priority_filter) {
                        $query .= " AND t.priority = '" . mysqli_real_escape_string($conn, $priority_filter) . "'";
                    }
                    $query .= " ORDER BY t.created_at DESC";

                    $result = mysqli_query($conn, $query);
                    if (mysqli_num_rows($result) == 0) {
                        echo '<div class="no-tickets">No tickets found</div>';
                    } else {
                        while ($ticket = mysqli_fetch_assoc($result)) {
                            $sla_status = calculateSLAStatus($ticket['priority'], $ticket['created_at']);
                            ?>
                            <div class="table-row" onclick="window.location.href='view_ticket.php?id=<?php echo $ticket['id']; ?>'">
                                <div class="td-id">#<?php echo $ticket['id']; ?></div>
                                <div class="td-title">
                                    <strong><?php echo htmlspecialchars($ticket['title']); ?></strong>
                                    <?php if ($ticket['category']): ?>
                                        <span class="category-tag"><?php echo htmlspecialchars($ticket['category']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="td-priority">
                                    <span class="badge priority-<?php echo $ticket['priority']; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                                </div>
                                <div class="td-status">
                                    <span class="badge status-<?php echo $ticket['status']; ?>"><?php echo str_replace('_', ' ', ucfirst($ticket['status'])); ?></span>
                                </div>
                                <div class="td-sla">
                                    <div class="sla-indicator sla-<?php echo $sla_status; ?>">
                                        <span class="sla-dot"></span>
                                        <?php echo ucfirst($sla_status); ?>
                                    </div>
                                </div>
                                <div class="td-assigned"><?php echo $ticket['assigned_to_name'] ?? 'Unassigned'; ?></div>
                                <div class="td-created"><?php echo formatDate($ticket['created_at']); ?></div>
                                <div class="td-comments">
                                    <?php if ($ticket['comment_count'] > 0): ?>
                                        <span class="comment-badge"><?php echo $ticket['comment_count']; ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </div>
                                <div class="td-actions">
                                    <button class="action-btn" onclick="event.stopPropagation(); window.location.href='view_ticket.php?id=<?php echo $ticket['id']; ?>'">View</button>
                                </div>
                            </div>
                            <?php
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const filterType = btn.dataset.filter;
                const value = btn.dataset.value;

                document.querySelectorAll(`[data-filter="${filterType}"]`).forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Refresh page with filter parameters
                const url = new URL(window.location);
                url.searchParams.set(filterType, value);
                window.location = url;
            });
        });
    </script>
</body>
</html>