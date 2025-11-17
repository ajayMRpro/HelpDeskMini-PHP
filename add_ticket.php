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
    <title>Create New Ticket</title>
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
                <h1>Create a New Support Request</h1>
                <p class="subtitle">Tell us what happened and we'll help — the more detail, the better.</p>
            </div>
            <a href="index.php" class="btn btn-secondary" aria-label="Back to dashboard">
                Back to Dashboard
            </a>
        </header>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $conn = getConnection();
                
                $query = "INSERT INTO tickets (title, description, priority, category, created_by)
                         VALUES (?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                $created_by = $_SESSION['user_id'];
                mysqli_stmt_bind_param($stmt, "ssssi", 
                    $_POST['title'],
                    $_POST['description'],
                    $_POST['priority'],
                    $_POST['category'],
                    $created_by
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    $id = mysqli_insert_id($conn);
                    header("Location: view_ticket.php?id=$id");
                    exit;
                } else {
                    throw new Exception(mysqli_error($conn));
                }
            } catch (Exception $e) {
                $error = "Error creating ticket: " . $e->getMessage();
            }
        }
        ?>

        <div class="form-container">
            <div class="form-card">
                <?php if (isset($error)): ?>
                    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="title">
                                Ticket Title *
                                <span class="label-hint">Brief description of the issue</span>
                            </label>
                            <input 
                                type="text" 
                                id="title" 
                                name="title" 
                                required 
                                placeholder="e.g., Cannot access email account"
                                maxlength="255"
                            >
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="category">
                                Category
                                <span class="label-hint">Type of issue</span>
                            </label>
                            <select id="category" name="category">
                                <option value="">Select category...</option>
                                <option value="Hardware">Hardware</option>
                                <option value="Software">Software</option>
                                <option value="Network">Network</option>
                                <option value="Email">Email</option>
                                <option value="Access">Access/Permissions</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="priority">
                                Priority *
                                <span class="label-hint">Impact level</span>
                            </label>
                            <select id="priority" name="priority" required>
                                <option value="low">Low - Minor issue</option>
                                <option value="medium" selected>Medium - Normal issue</option>
                                <option value="high">High - Urgent issue</option>
                                <option value="critical">Critical - System down</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="description">
                                Description *
                                <span class="label-hint">Detailed information about the issue</span>
                            </label>
                            <textarea 
                                id="description" 
                                name="description" 
                                required 
                                rows="8"
                                placeholder="Please provide as much detail as possible:&#10;- What were you trying to do?&#10;- What happened instead?&#10;- When did this start?&#10;- Any error messages?"
                            ></textarea>
                            <div class="char-count">
                                <span id="charCount">0</span> characters
                            </div>
                        </div>
                    </div>

                    <div class="sla-info-box">
                        <h4>Expected Response Times (SLA)</h4>
                        <div class="sla-grid">
                            <div class="sla-item">
                                <strong>Critical:</strong> 1 hour response, 8 hours resolution
                            </div>
                            <div class="sla-item">
                                <strong>High:</strong> 2 hours response, 24 hours resolution
                            </div>
                            <div class="sla-item">
                                <strong>Medium:</strong> 8 hours response, 48 hours resolution
                            </div>
                            <div class="sla-item">
                                <strong>Low:</strong> 24 hours response, 5 days resolution
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg" aria-label="Submit ticket">
                            Submit Request
                        </button>
                        <a href="/" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const descriptionField = document.getElementById('description');
        const charCount = document.getElementById('charCount');

        descriptionField.addEventListener('input', () => {
            charCount.textContent = descriptionField.value.length;
        });
    </script>
</body>
</html>