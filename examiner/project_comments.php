<?php
require_once '../config/config.php';
checkRole(['examiner']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';
$department = $_SESSION['department'] ?? 'Unknown Department';
$success = '';
$error = '';

// Handle comment actions
if ($_POST) {
    if (isset($_POST['update_comment'])) {
        $comment_id = $_POST['comment_id'] ?? 0;
        $comment_text = $_POST['comment_text'] ?? '';
        
        try {
            $query = "UPDATE comments SET comment_text = :comment_text WHERE comment_id = :comment_id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":comment_text", $comment_text);
            $stmt->bindParam(":comment_id", $comment_id);
            $stmt->bindParam(":user_id", $user_id);
            
            if ($stmt->execute()) {
                $success = "Comment updated successfully!";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_comment'])) {
        $comment_id = $_POST['comment_id'] ?? 0;
        
        try {
            $query = "DELETE FROM comments WHERE comment_id = :comment_id AND user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":comment_id", $comment_id);
            $stmt->bindParam(":user_id", $user_id);
            
            if ($stmt->execute()) {
                $success = "Comment deleted successfully!";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get all comments by this examiner
$examiner_comments = [];
try {
    $query = "SELECT c.*, p.custom_title, p.project_id, u.first_name, u.last_name, u.email,
                     p.status as project_status
              FROM comments c
              JOIN projects p ON c.project_id = p.project_id
              JOIN users u ON p.student_id = u.user_id
              WHERE c.user_id = :user_id
              ORDER BY c.commented_on DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $examiner_comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching examiner comments: " . $e->getMessage());
}

// Get comment statistics
$comment_stats = [
    'total_comments' => count($examiner_comments),
    'recent_comments' => 0,
    'projects_with_comments' => 0
];

$project_ids = [];
$one_week_ago = date('Y-m-d H:i:s', strtotime('-1 week'));

foreach ($examiner_comments as $comment) {
    $project_ids[$comment['project_id']] = true;
    if ($comment['commented_on'] > $one_week_ago) {
        $comment_stats['recent_comments']++;
    }
}

$comment_stats['projects_with_comments'] = count($project_ids);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Comments - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Include the same CSS as dashboard */
        :root {
            --primary-blue: #1a237e;
            --accent-blue: #283593;
            --light-blue: #e8eaf6;
            --gold: #ffd700;
            --dark-gold: #b8860b;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --dark-gray: #343a40;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #f5f7fb 0%, #e8eaf6 100%);
            color: #333;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .back-home:hover {
            transform: translateY(-3px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-blue) 0%, var(--accent-blue) 100%);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 30px;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            border-right: 3px solid var(--gold);
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.85);
            padding: 15px 20px;
            margin: 8px 15px;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(8px);
            border-color: rgba(255,255,255,0.2);
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 700;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.98) 100%);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-left: 5px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .dashboard-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 2px solid #f0f0f0;
            padding: 20px 0;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            font-size: 1.2rem;
            border: 3px solid white;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            box-shadow: 0 4px 15px rgba(26, 35, 126, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .department-badge {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(26, 35, 126, 0.3);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255,255,255,0.8);
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.95rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .comment-item {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #f8f9ff 0%, #ffffff 100%);
            border-left: 4px solid var(--primary-blue);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .comment-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .comment-meta {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }

        .comment-text {
            font-size: 0.9rem;
            margin: 10px 0;
            line-height: 1.5;
            color: #333;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
            .back-home {
                position: relative;
                top: auto;
                right: auto;
                margin-bottom: 20px;
                display: inline-block;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <a href="../index.php" class="back-home">
        <i class="fas fa-home me-2"></i>Back to Home
    </a>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-5">
                        <div class="user-avatar mx-auto mb-3">
                            <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                        </div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></h5>
                        <p class="text-light mb-0">Project Examiner</p>
                        <span class="badge bg-warning mt-2"><?php echo htmlspecialchars($department); ?></span>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="evaluate_projects.php">
                                <i class="fas fa-search"></i> Evaluate Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades (70%)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_results.php">
                                <i class="fas fa-paper-plane"></i> Submit Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="project_comments.php">
                                <i class="fas fa-comments"></i> Project Comments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="evaluation_reports.php">
                                <i class="fas fa-chart-bar"></i> Evaluation Reports
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user-circle"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="change_password.php">
                                <i class="fas fa-key"></i> Change Password
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 main-content">
                <!-- Dashboard Header -->
                <div class="dashboard-header fade-in">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h2 mb-2">Project Feedback & Comments</h1>
                            <p class="text-muted mb-0">Manage and review all your evaluation feedback</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-info text-dark ms-2">
                                    <i class="fas fa-comments me-1"></i>Feedback Management
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Welcome back,</small>
                                    <div class="fw-bold"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></div>
                                    <small class="text-muted">Project Examiner</small>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center fade-in">
                        <i class="fas fa-check-circle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center fade-in">
                        <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Comment Statistics -->
                <div class="row fade-in">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $comment_stats['total_comments']; ?></div>
                            <div class="stat-label">Total Comments</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $comment_stats['recent_comments']; ?></div>
                            <div class="stat-label">Recent Comments (1 week)</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $comment_stats['projects_with_comments']; ?></div>
                            <div class="stat-label">Projects with Comments</div>
                        </div>
                    </div>
                </div>

                <!-- All Comments -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-comments me-2 text-primary"></i>All Feedback Comments
                        </h5>
                        <span class="badge bg-primary"><?php echo count($examiner_comments); ?> Comments</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($examiner_comments) > 0): ?>
                            <?php foreach ($examiner_comments as $comment): ?>
                            <div class="comment-item">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1 d-flex align-items-center">
                                            <i class="fas fa-user me-2 text-primary"></i>
                                            <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                            <span class="status-badge bg-<?php echo $comment['project_status'] == 'completed' ? 'success' : 'warning'; ?> ms-2">
                                                <?php echo ucfirst($comment['project_status']); ?>
                                            </span>
                                        </h6>
                                        <small class="comment-meta">
                                            <i class="fas fa-project-diagram me-1"></i>
                                            Project: <?php echo htmlspecialchars($comment['custom_title'] ?? 'No Title'); ?>
                                        </small>
                                    </div>
                                    <small class="comment-meta">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M d, Y H:i', strtotime($comment['commented_on'])); ?>
                                    </small>
                                </div>
                                
                                <p class="comment-text"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                
                                <div class="d-flex gap-2 mt-3">
                                    <button class="btn btn-outline-primary btn-sm" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCommentModal"
                                            data-comment-id="<?php echo $comment['comment_id']; ?>"
                                            data-comment-text="<?php echo htmlspecialchars($comment['comment_text']); ?>">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="comment_id" value="<?php echo $comment['comment_id']; ?>">
                                        <button type="submit" name="delete_comment" class="btn btn-outline-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this comment?')">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </form>
                                    <a href="evaluate_projects.php?project_id=<?php echo $comment['project_id']; ?>" 
                                       class="btn btn-outline-info btn-sm">
                                        <i class="fas fa-external-link-alt me-1"></i> View Project
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-comments fa-3x mb-3"></i>
                                <h5>No Comments Found</h5>
                                <p>Start by evaluating projects and providing feedback.</p>
                                <a href="evaluate_projects.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-search me-2"></i> Evaluate Projects
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-bolt me-2 text-warning"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <a href="evaluate_projects.php" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-search me-2"></i> Evaluate Projects
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="assign_grades.php" class="btn btn-success w-100 py-3">
                                    <i class="fas fa-percentage me-2"></i> Assign Grades
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Comment Modal -->
    <div class="modal fade" id="editCommentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Comment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="comment_id" id="editCommentId">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Comment Text</label>
                            <textarea class="form-control" name="comment_text" id="editCommentText" rows="6" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_comment" class="btn btn-primary">Update Comment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle edit modal
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = document.getElementById('editCommentModal');
            editModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const commentId = button.getAttribute('data-comment-id');
                const commentText = button.getAttribute('data-comment-text');
                
                document.getElementById('editCommentId').value = commentId;
                document.getElementById('editCommentText').value = commentText;
            });

            // Add hover effects to comment items
            const commentItems = document.querySelectorAll('.comment-item');
            commentItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(8px)';
                });
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>