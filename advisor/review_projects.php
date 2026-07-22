<?php
require_once '../config/config.php';

// Add the missing sendNotification function
if (!function_exists('sendNotification')) {
    function sendNotification($receiver_id, $message) {
        global $db;
        
        try {
            $query = "INSERT INTO notifications (receiver_id, message) VALUES (:receiver_id, :message)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':receiver_id', $receiver_id);
            $stmt->bindParam(':message', $message);
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Failed to send notification: " . $e->getMessage());
            return false;
        }
    }
}

checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get assigned projects for review
$query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                 at.title as available_title
          FROM projects p 
          JOIN users u ON p.student_id = u.user_id 
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          WHERE p.advisor_id = :advisor_id 
          ORDER BY 
            CASE 
                WHEN p.status = 'concept_submitted' THEN 1
                WHEN p.status = 'in_progress' THEN 2
                WHEN p.status = 'under_review' THEN 3
                ELSE 4
            END, p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":advisor_id", $user_id);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle comment submission
if ($_POST && isset($_POST['submit_comment'])) {
    $project_id = $_POST['project_id'];
    $comment_text = $_POST['comment_text'];
    $comment_type = $_POST['comment_type'];
    
    // Verify the advisor is assigned to this project
    $verify_query = "SELECT project_id FROM projects WHERE project_id = :project_id AND advisor_id = :advisor_id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->bindParam(":project_id", $project_id);
    $verify_stmt->bindParam(":advisor_id", $user_id);
    $verify_stmt->execute();
    
    if ($verify_stmt->rowCount() > 0) {
        $query = "INSERT INTO comments (project_id, user_id, comment_type, comment_text) 
                  VALUES (:project_id, :user_id, :comment_type, :comment_text)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":project_id", $project_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":comment_type", $comment_type);
        $stmt->bindParam(":comment_text", $comment_text);
        
        if ($stmt->execute()) {
            $success = "Comment submitted successfully!";
            logActivity('advisor_comment', "Added comment to project ID: $project_id");
            
            // Notify student
            $student_query = "SELECT student_id FROM projects WHERE project_id = :project_id";
            $student_stmt = $db->prepare($student_query);
            $student_stmt->bindParam(":project_id", $project_id);
            $student_stmt->execute();
            $student = $student_stmt->fetch(PDO::FETCH_ASSOC);
            
            sendNotification($student['student_id'], "Your advisor has provided feedback on your project.");
        } else {
            $error = "Error submitting comment!";
        }
    } else {
        $error = "You are not assigned to this project!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Projects - DKU Project System</title>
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid;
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

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }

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

        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-weight: 500;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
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

        .project-status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .table th {
            background-color: var(--light-blue);
            border: none;
            padding: 15px;
            font-weight: 600;
            color: var(--primary-blue);
        }

        .table td {
            padding: 15px;
            border-color: #f0f0f0;
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f8f9fa;
        }

        .progress {
            height: 8px;
            border-radius: 4px;
        }

        .project-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 4px solid var(--light-blue);
        }

        .project-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            border-left-color: var(--primary-blue);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            border-radius: 10px 10px 0 0;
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
                            <a class="nav-link active" href="review_projects.php">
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
                            <a class="nav-link" href="feedback.php">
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
                            <h1 class="h3 mb-1">Project Review & Feedback</h1>
                            <p class="text-muted mb-0">Review student projects and provide feedback</p>
                            <span class="badge bg-primary mt-2">Advisor (30% Grade Weight)</span>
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

                <!-- Projects Needing Review -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-exclamation-circle me-2 text-warning"></i>Projects Requiring Review</h5>
                        <span class="badge bg-warning">
                            <?php 
                            $pending_review = array_filter($projects, function($project) {
                                return in_array($project['status'], ['concept_submitted', 'in_progress', 'under_review']);
                            });
                            echo count($pending_review);
                            ?> Projects
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (count($pending_review) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Status</th>
                                            <th>Last Updated</th>
                                            <th>Your Grade</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_review as $project): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3" style="width: 40px; height: 40px;">
                                                        <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                        <small class="text-muted"><?php echo $project['email']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <strong class="text-primary"><?php echo $project['custom_title'] ?: $project['available_title']; ?></strong>
                                                <?php if ($project['description']): ?>
                                                    <br><small class="text-muted"><?php echo substr($project['description'], 0, 100); ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                switch($project['status']) {
                                                    case 'concept_submitted': $status_class = 'bg-primary'; break;
                                                    case 'in_progress': $status_class = 'bg-info'; break;
                                                    case 'under_review': $status_class = 'bg-warning'; break;
                                                    default: $status_class = 'bg-secondary';
                                                }
                                                ?>
                                                <span class="project-status-badge <?php echo $status_class; ?>">
                                                    <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M d, Y', strtotime($project['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($project['advisor_grade'] > 0): ?>
                                                    <div class="d-flex align-items-center">
                                                        <span class="fw-bold text-success me-2"><?php echo $project['advisor_grade']; ?>%</span>
                                                        <div class="progress" style="width: 60px; height: 6px;">
                                                            <div class="progress-bar bg-success" role="progressbar" 
                                                                 style="width: <?php echo $project['advisor_grade']; ?>%"></div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-warning">
                                                        <i class="fas fa-clock me-1"></i> Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#commentModal"
                                                            data-project-id="<?php echo $project['project_id']; ?>"
                                                            data-student-name="<?php echo $project['first_name'] . ' ' . $project['last_name']; ?>">
                                                        <i class="fas fa-comment"></i>
                                                    </button>
                                                    <a href="assign_grades.php?project_id=<?php echo $project['project_id']; ?>" 
                                                       class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-percentage"></i>
                                                    </a>
                                                    <a href="project_details.php?project_id=<?php echo $project['project_id']; ?>" 
                                                       class="btn btn-sm btn-outline-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                                <h5>All Caught Up!</h5>
                                <p class="mb-0">No projects currently require your review.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- All Assigned Projects -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-list-check me-2 text-info"></i>All Assigned Projects</h5>
                        <span class="badge bg-primary"><?php echo count($projects); ?> Total</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($projects) > 0): ?>
                            <div class="row">
                                <?php foreach ($projects as $project): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="project-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h6 class="fw-bold text-primary mb-0"><?php echo $project['custom_title'] ?: $project['available_title']; ?></h6>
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
                                        
                                        <div class="progress mb-3">
                                            <div class="progress-bar 
                                                <?php echo $project['advisor_grade'] > 0 ? 'bg-success' : 'bg-warning'; ?>" 
                                                 style="width: <?php echo $project['advisor_grade'] ?: 0; ?>%">
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-percentage me-1"></i>
                                                Your Grade: <?php echo $project['advisor_grade'] ? $project['advisor_grade'] . '%' : 'Not assigned'; ?>
                                            </small>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                            </small>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between">
                                            <button class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#commentModal"
                                                    data-project-id="<?php echo $project['project_id']; ?>"
                                                    data-student-name="<?php echo $project['first_name'] . ' ' . $project['last_name']; ?>">
                                                <i class="fas fa-comment me-1"></i> Feedback
                                            </button>
                                            <a href="assign_grades.php?project_id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-percentage me-1"></i> Grade
                                            </a>
                                            <a href="project_details.php?project_id=<?php echo $project['project_id']; ?>" 
                                               class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
                                <h5>No Projects Assigned</h5>
                                <p class="mb-0">You haven't been assigned any projects yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Comment Modal -->
    <div class="modal fade" id="commentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-white">Provide Feedback</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="project_id" id="modalProjectId">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Student</label>
                            <input type="text" class="form-control" id="modalStudentName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Comment Type</label>
                            <select class="form-control" name="comment_type" required>
                                <option value="advisor_feedback">General Feedback</option>
                                <option value="concept_review">Concept Note Review</option>
                                <option value="progress_feedback">Progress Feedback</option>
                                <option value="final_review">Final Review</option>
                                <option value="revision_request">Revision Request</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Your Comments</label>
                            <textarea class="form-control" name="comment_text" rows="6" 
                                      placeholder="Provide detailed feedback for the student. Be constructive and specific..." 
                                      required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_comment" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Submit Feedback
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Handle modal data
        document.addEventListener('DOMContentLoaded', function() {
            var commentModal = document.getElementById('commentModal');
            commentModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var projectId = button.getAttribute('data-project-id');
                var studentName = button.getAttribute('data-student-name');
                
                document.getElementById('modalProjectId').value = projectId;
                document.getElementById('modalStudentName').value = studentName;
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>