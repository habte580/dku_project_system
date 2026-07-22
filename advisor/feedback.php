<?php
require_once '../config/config.php';
checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle feedback submission
if ($_POST && isset($_POST['submit_feedback'])) {
    $project_id = $_POST['project_id'];
    $feedback_type = $_POST['feedback_type'];
    $comment_text = $_POST['comment_text'];
    $priority = $_POST['priority'];
    
    // Verify the advisor is assigned to this project
    $verify_query = "SELECT project_id FROM projects WHERE project_id = :project_id AND advisor_id = :advisor_id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->bindParam(":project_id", $project_id);
    $verify_stmt->bindParam(":advisor_id", $user_id);
    $verify_stmt->execute();
    
    if ($verify_stmt->rowCount() > 0) {
        $query = "INSERT INTO comments (project_id, user_id, comment_type, comment_text, is_public) 
                  VALUES (:project_id, :user_id, :comment_type, :comment_text, 1)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":project_id", $project_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":comment_type", $feedback_type);
        $stmt->bindParam(":comment_text", $comment_text);
        
        if ($stmt->execute()) {
            $success = "Feedback submitted successfully!";
            logActivity('advisor_feedback', "Added feedback to project ID: $project_id");
            
            // Notify student
            $student_query = "SELECT student_id FROM projects WHERE project_id = :project_id";
            $student_stmt = $db->prepare($student_query);
            $student_stmt->bindParam(":project_id", $project_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            sendNotification($student['student_id'], "Your advisor has provided new feedback on your project.");
        } else {
            $error = "Error submitting feedback!";
        }
    } else {
        $error = "You are not assigned to this project!";
    }
}

// Get projects for feedback
$query = "SELECT p.*, u.first_name, u.last_name, u.username,
                 at.title as available_title,
                 (SELECT COUNT(*) FROM comments c WHERE c.project_id = p.project_id AND c.user_id = :advisor_id) as feedback_count
          FROM projects p 
          JOIN users u ON p.student_id = u.user_id 
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          WHERE p.advisor_id = :advisor_id 
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":advisor_id", $user_id);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent feedback
$feedback_query = "SELECT c.*, p.custom_title, u.first_name, u.last_name, u.username
                   FROM comments c
                   JOIN projects p ON c.project_id = p.project_id
                   JOIN users u ON p.student_id = u.user_id
                   WHERE c.user_id = :advisor_id
                   ORDER BY c.commented_on DESC
                   LIMIT 10";
$feedback_stmt = $db->prepare($feedback_query);
$feedback_stmt->bindParam(":advisor_id", $user_id);
$feedback_stmt->execute();
$recent_feedback = $feedback_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: #333;
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .dashboard-header {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 4px solid var(--gold);
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .dashboard-card .card-header {
            background: transparent;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 0;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-card .card-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin: 0;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--primary-blue);
        }

        .project-status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .feedback-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
        }

        .feedback-high { border-left-color: #dc3545; }
        .feedback-medium { border-left-color: #ffc107; }
        .feedback-low { border-left-color: #28a745; }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
        }

        .form-control {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.15);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
        }

        .feedback-type-badge {
            font-size: 0.7rem;
            padding: 4px 8px;
            border-radius: 12px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-user-tie me-2"></i>DKU Advisor</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="review_projects.php">
                                <i class="fas fa-file-alt"></i> Review Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="my_students.php">
                                <i class="fas fa-users"></i> My Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="feedback.php">
                                <i class="fas fa-comments"></i> Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> My Profile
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
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h3 mb-1">Student Feedback</h1>
                            <p class="text-muted mb-0">Provide constructive feedback to help students improve</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Advisor:</small>
                                    <div class="fw-bold"><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="fas fa-check-circle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                        <div class="fw-medium"><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Projects for Feedback -->
                    <div class="col-lg-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-file-alt me-2 text-primary"></i>Projects for Feedback</h5>
                                <span class="badge bg-primary"><?php echo count($projects); ?> Projects</span>
                            </div>
                            <div class="card-body">
                                <?php if (count($projects) > 0): ?>
                                    <div class="row">
                                        <?php foreach ($projects as $project): ?>
                                        <div class="col-md-6 mb-4">
                                            <div class="feedback-card">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="fw-bold text-primary"><?php echo $project['custom_title'] ?: $project['available_title']; ?></h6>
                                                    <?php
                                                    $status_class = '';
                                                    switch($project['status']) {
                                                        case 'completed': $status_class = 'bg-success'; break;
                                                        case 'under_review': $status_class = 'bg-warning'; break;
                                                        case 'in_progress': $status_class = 'bg-info'; break;
                                                        case 'concept_submitted': $status_class = 'bg-primary'; break;
                                                        default: $status_class = 'bg-secondary';
                                                    }
                                                    ?>
                                                    <span class="project-status-badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                    </span>
                                                </div>
                                                
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="user-avatar me-2" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                                        <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-medium"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                        <small class="text-muted">@<?php echo $project['username']; ?></small>
                                                    </div>
                                                </div>
                                                
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <small class="text-muted">
                                                        <i class="fas fa-comment me-1"></i>
                                                        <?php echo $project['feedback_count']; ?> feedback given
                                                    </small>
                                                    <?php if ($project['advisor_grade'] > 0): ?>
                                                        <small class="text-success fw-bold">
                                                            Grade: <?php echo $project['advisor_grade']; ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="d-grid gap-2">
                                                    <button class="btn btn-sm btn-outline-primary"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#feedbackModal"
                                                            data-project-id="<?php echo $project['project_id']; ?>"
                                                            data-student-name="<?php echo $project['first_name'] . ' ' . $project['last_name']; ?>"
                                                            data-project-title="<?php echo $project['custom_title'] ?: $project['available_title']; ?>">
                                                        <i class="fas fa-comment me-1"></i> Provide Feedback
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                                        <h5>No Projects Available</h5>
                                        <p class="mb-0">You don't have any projects to provide feedback on.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Feedback -->
                    <div class="col-lg-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-history me-2 text-info"></i>Recent Feedback</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_feedback) > 0): ?>
                                    <?php foreach ($recent_feedback as $feedback): ?>
                                    <div class="feedback-card mb-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <strong class="text-primary"><?php echo $feedback['first_name'] . ' ' . $feedback['last_name']; ?></strong>
                                            <small class="text-muted">
                                                <?php echo date('M d', strtotime($feedback['commented_on'])); ?>
                                            </small>
                                        </div>
                                        <p class="small text-muted mb-1"><?php echo $feedback['custom_title']; ?></p>
                                        <div class="mb-2">
                                            <span class="feedback-type-badge bg-primary text-white">
                                                <?php echo ucfirst(str_replace('_', ' ', $feedback['comment_type'])); ?>
                                            </span>
                                        </div>
                                        <p class="small mb-0"><?php echo substr($feedback['comment_text'], 0, 100); ?>...</p>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                        <p>No feedback provided yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Feedback Guidelines -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-lightbulb me-2 text-warning"></i>Feedback Guidelines</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled small">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Be specific and constructive</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Focus on the work, not the person</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Provide actionable suggestions</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Balance positive and critical feedback</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Use clear, professional language</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Reference specific sections or requirements</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Feedback Modal -->
    <div class="modal fade" id="feedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-white">Provide Feedback</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="project_id" id="modalProjectId">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium">Student</label>
                                <input type="text" class="form-control" id="modalStudentName" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium">Project Title</label>
                                <input type="text" class="form-control" id="modalProjectTitle" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium">Feedback Type</label>
                                <select class="form-control" name="feedback_type" required>
                                    <option value="general_feedback">General Feedback</option>
                                    <option value="concept_review">Concept Review</option>
                                    <option value="progress_feedback">Progress Feedback</option>
                                    <option value="technical_feedback">Technical Feedback</option>
                                    <option value="writing_feedback">Writing Feedback</option>
                                    <option value="final_review">Final Review</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium">Priority</label>
                                <select class="form-control" name="priority">
                                    <option value="low">Low Priority</option>
                                    <option value="medium" selected>Medium Priority</option>
                                    <option value="high">High Priority</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Your Feedback</label>
                            <textarea class="form-control" name="comment_text" rows="6" 
                                      placeholder="Provide detailed, constructive feedback for the student. Be specific about what works well and what needs improvement..." 
                                      required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_feedback" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Submit Feedback
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle modal data
        document.addEventListener('DOMContentLoaded', function() {
            var feedbackModal = document.getElementById('feedbackModal');
            feedbackModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var projectId = button.getAttribute('data-project-id');
                var studentName = button.getAttribute('data-student-name');
                var projectTitle = button.getAttribute('data-project-title');
                
                document.getElementById('modalProjectId').value = projectId;
                document.getElementById('modalStudentName').value = studentName;
                document.getElementById('modalProjectTitle').value = projectTitle;
            });
        });
    </script>
</body>
</html>