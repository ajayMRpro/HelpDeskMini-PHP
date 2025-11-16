<?php
require_once 'dbConnect.php';

header('Content-Type: application/json');

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$request = $_SERVER['REQUEST_URI'];
$paths = explode('/', trim($request, '/'));
$endpoint = isset($paths[1]) ? $paths[1] : '';
$id = isset($paths[2]) ? (int)$paths[2] : null;

try {
    $conn = getConnection();
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    switch ($method) {
        case 'GET':
            if ($endpoint === 'tickets') {
                if ($id) {
                    // Get single ticket with comments
                    $query = "SELECT t.*, u.name as assigned_to_name,
                            (SELECT COUNT(*) FROM comments WHERE ticket_id = t.id) as comment_count
                            FROM tickets t
                            LEFT JOIN users u ON t.assigned_to = u.id
                            WHERE t.id = ?";
                    
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $ticket = mysqli_fetch_assoc($result);
                    
                    if (!$ticket) {
                        http_response_code(404);
                        echo json_encode(['error' => 'Ticket not found']);
                        exit;
                    }

                    // Get comments for the ticket
                    $query = "SELECT c.*, u.name as user_name 
                             FROM comments c
                             LEFT JOIN users u ON c.user_id = u.id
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
                    
                    $ticket['comments'] = $comments;
                    echo json_encode($ticket);
                } else {
                    // Get all tickets
                    $result = mysqli_query($conn, "
                        SELECT t.*, u.name as assigned_to_name,
                        (SELECT COUNT(*) FROM comments WHERE ticket_id = t.id) as comment_count
                        FROM tickets t
                        LEFT JOIN users u ON t.assigned_to = u.id
                        ORDER BY t.created_at DESC
                    ");
                    
                    $tickets = [];
                    while ($row = mysqli_fetch_assoc($result)) {
                        // Update SLA status
                        $row['sla_status'] = calculateSLAStatus($row['priority'], $row['created_at']);
                        $tickets[] = $row;
                    }
                    
                    echo json_encode($tickets);
                }
            }
            break;

        case 'POST':
            if ($endpoint === 'tickets') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (!isset($data['title']) || !isset($data['description'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Missing required fields']);
                    exit;
                }

                $query = "INSERT INTO tickets (title, description, priority, category, created_by)
                         VALUES (?, ?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                $priority = $data['priority'] ?? 'medium';
                $category = $data['category'] ?? null;
                $created_by = $data['created_by'] ?? 4;
                
                mysqli_stmt_bind_param($stmt, "ssssi", 
                    $data['title'],
                    $data['description'],
                    $priority,
                    $category,
                    $created_by
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    $id = mysqli_insert_id($conn);
                    $ticket = [
                        'id' => $id,
                        'title' => $data['title'],
                        'description' => $data['description'],
                        'priority' => $priority,
                        'category' => $category,
                        'status' => 'open',
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                    echo json_encode(['ticket' => $ticket]);
                } else {
                    throw new Exception("Error creating ticket");
                }
            } elseif ($endpoint === 'tickets' && isset($paths[2]) && $paths[2] === 'comments') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (!isset($data['comment_text'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Comment text is required']);
                    exit;
                }

                $query = "INSERT INTO comments (ticket_id, user_id, comment_text, is_internal)
                         VALUES (?, ?, ?, ?)";
                
                $stmt = mysqli_prepare($conn, $query);
                $is_internal = isset($data['is_internal']) ? 1 : 0;
                $user_id = $data['user_id'] ?? 2;
                
                mysqli_stmt_bind_param($stmt, "iisi", 
                    $id,
                    $user_id,
                    $data['comment_text'],
                    $is_internal
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    echo json_encode([
                        'success' => true,
                        'id' => mysqli_insert_id($conn)
                    ]);
                } else {
                    throw new Exception("Error adding comment");
                }
            }
            break;

        case 'PATCH':
            if ($endpoint === 'tickets' && $id) {
                $data = json_decode(file_get_contents('php://input'), true);
                
                if (isset($data['status'])) {
                    $query = "UPDATE tickets 
                             SET status = ?, updated_at = CURRENT_TIMESTAMP
                             WHERE id = ?";
                    
                    $stmt = mysqli_prepare($conn, $query);
                    mysqli_stmt_bind_param($stmt, "si", $data['status'], $id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        echo json_encode(['success' => true]);
                    } else {
                        throw new Exception("Error updating ticket");
                    }
                }
            }
            break;

        case 'DELETE':
            if ($endpoint === 'tickets' && $id) {
                $query = "DELETE FROM tickets WHERE id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $id);
                
                if (mysqli_stmt_execute($stmt)) {
                    echo json_encode(['success' => true]);
                } else {
                    throw new Exception("Error deleting ticket");
                }
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>