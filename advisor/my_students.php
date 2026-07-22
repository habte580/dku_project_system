<?php
require_once '../config/config.php';
checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get assigned students with their project details
$query = "SELECT u.user_id, u.first_name, u.last_name, u.username, u.email, u.phone, u.department,
                 p.project_id, p.custom_title, p.status, p.advisor_grade, p.final_grade, p.created_at as project_created,
                 at.title as available_title
          FROM users u
          JOIN projects p ON u.user_id = p.student_id
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          WHERE p.advisor_id = :advisor_id
          ORDER BY u.first_name, u.last_name";
$stmt = $db->prepare($query);
$stmt->bindParam(":advisor_id", $user_id);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group students by their data
$student_groups = [];
foreach ($students as $student) {
    $student_id = $student['user_id'];
    if (!isset($student_groups[$student_id])) {
        $student_groups[$student_id] = [
            'info' => [
                'user_id' => $student['user_id'],
                'first_name' => $student['first_name'],
                'last_name' => $student['last_name'],
                'username' => $student['username'],
                'email' => $student['email'],
                'phone' => $student['phone'],
                'department' => $student['department']
            ],
            'projects' => []
        ];
    }
    if ($student['project_id']) {
        $student_groups[$student_id]['projects'][] = [
            'project_id' => $student['project_id'],
            'title' => $student['custom_title'] ?: $student['available_title'],
            'status' => $student['status'],
            'advisor_grade' => $student['advisor_grade'],
            'final_grade' => $student['final_grade'],
            'created_at' => $student['project_created']
        ];
    }
}

// Get statistics
$total_students = count($student_groups);
$active_projects = 0;
$completed_projects = 0;
$average_grade = 0;
$total_grades = 0;
$graded_count = 0;

foreach ($student_groups as $student) {
    foreach ($student['projects'] as $project) {
        if (in_array($project['status'], ['in_progress', 'concept_submitted', 'under_review'])) {
            $active_projects++;
        }
        if ($project['status'] == 'completed') {
            $completed_projects++;
        }
        if ($project['advisor_grade'] > 0) {
            $total_grades += $project['advisor_grade'];
            $graded_count++;
        }
    }
}

$average_grade = $graded_count > 0 ? round($total_grades / $graded_count, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students - DKU Project System</title>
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

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }

        .stat-card.primary {
            border-top-color: var(--primary-blue);
        }

        .stat-card.success {
            border-top-color: #28a745;
        }

        .stat-card.info {
            border-top-color: #17a2b8;
        }

        .stat-card.warning {
            border-top-color: #ffc107;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
            float: right;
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

        .student-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
            transition: all 0.3s;
        }

        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            border-left-color: var(--primary-blue);
        }

        .progress {
            height: 8px;
            border-radius: 4px;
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
                            <a class="nav-link active" href="my_students.php">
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
                            <h1 class="h3 mb-1">My Students</h1>
                            <p class="text-muted mb-0">Manage and monitor your assigned students</p>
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

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card primary">
                            <div class="stat-number"><?php echo $total_students; ?></div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-icon">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card info">
                            <div class="stat-number"><?php echo $active_projects; ?></div>
                            <div class="stat-label">Active Projects</div>
                            <div class="stat-icon">
                                <i class="fas fa-spinner text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card success">
                            <div class="stat-number"><?php echo $completed_projects; ?></div>
                            <div class="stat-label">Completed</div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card warning">
                            <div class="stat-number"><?php echo $average_grade; ?>%</div>
                            <div class="stat-label">Average Grade</div>
                            <div class="stat-icon">
                                <i class="fas fa-percentage text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students List -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-user-graduate me-2 text-primary"></i>Assigned Students</h5>
                        <span class="badge bg-primary"><?php echo $total_students; ?> Students</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($student_groups) > 0): ?>
                            <?php foreach ($student_groups as $student_id => $student_data): ?>
                            <div class="student-card">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="d-flex align-items-start mb-3">
                                            <div class="user-avatar me-3" style="width: 60px; height: 60px; font-size: 1.2rem;">
                                                <?php echo strtoupper(substr($student_data['info']['first_name'], 0, 1) . substr($student_data['info']['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h5 class="fw-bold mb-1"><?php echo $student_data['info']['first_name'] . ' ' . $student_data['info']['last_name']; ?></h5>
                                                <p class="text-muted mb-1">
                                                    <i class="fas fa-user me-1"></i>@<?php echo $student_data['info']['username']; ?> 
                                                    • <i class="fas fa-envelope me-1"></i><?php echo $student_data['info']['email']; ?>
                                                    <?php if ($student_data['info']['phone']): ?>
                                                        • <i class="fas fa-phone me-1"></i><?php echo $student_data['info']['phone']; ?>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-muted mb-0">
                                                    <i class="fas fa-building me-1"></i><?php echo $student_data['info']['department']; ?> Department
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <div class="mb-2">
                                            <span class="badge bg-primary"><?php echo count($student_data['projects']); ?> Project(s)</span>
                                        </div>
                                        <div class="btn-group">
                                            <a href="review_projects.php" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i> View Projects
                                            </a>
                                            <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#contactModal"
                                                    data-student-name="<?php echo $student_data['info']['first_name'] . ' ' . $student_data['info']['last_name']; ?>"
                                                    data-student-email="<?php echo $student_data['info']['email']; ?>">
                                                <i class="fas fa-envelope me-1"></i> Contact
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Student Projects -->
                                <?php if (count($student_data['projects']) > 0): ?>
                                <div class="mt-3">
                                    <h6 class="fw-bold text-primary mb-2">Current Projects:</h6>
                                    <?php foreach ($student_data['projects'] as $project): ?>
                                    <div class="project-item bg-light rounded p-3 mb-2">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <strong class="d-block"><?php echo $project['title']; ?></strong>
                                                <small class="text-muted">
                                                    Started: <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="col-md-3">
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
                                            <div class="col-md-3 text-end">
                                                <?php if ($project['advisor_grade'] > 0): ?>
                                                    <strong class="text-success">Your Grade: <?php echo $project['advisor_grade']; ?>%</strong>
                                                <?php else: ?>
                                                    <span class="text-warning">Grade Pending</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if ($project['advisor_grade'] > 0): ?>
                                        <div class="progress mt-2">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: <?php echo $project['advisor_grade']; ?>%">
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    No active projects assigned to this student.
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
                                <h5>No Students Assigned</h5>
                                <p class="mb-0">You haven't been assigned any students yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Contact Modal -->
    <div class="modal fade" id="contactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-white">Contact Student</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Student</label>
                        <input type="text" class="form-control" id="modalStudentName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Email</label>
                        <input type="text" class="form-control" id="modalStudentEmail" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Message</label>
                        <textarea class="form-control" rows="4" placeholder="Type your message to the student..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i> Send Message
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle modal data
        document.addEventListener('DOMContentLoaded', function() {
            var contactModal = document.getElementById('contactModal');
            contactModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var studentName = button.getAttribute('data-student-name');
                var studentEmail = button.getAttribute('data-student-email');
                
                document.getElementById('modalStudentName').value = studentName;
                document.getElementById('modalStudentEmail').value = studentEmail;
            });
        });
    </script>
</body>
</html>