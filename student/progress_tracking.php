<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];

// Get student's project with progress
$query = "SELECT p.*, at.title as available_title, 
                 ua.first_name as advisor_first, ua.last_name as advisor_last,
                 ue.first_name as examiner_first, ue.last_name as examiner_last
          FROM projects p 
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          LEFT JOIN users ua ON p.advisor_id = ua.user_id
          LEFT JOIN users ue ON p.examiner_id = ue.user_id
          WHERE p.student_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $user_id);
$stmt->execute();
$project = $stmt->fetch(PDO::FETCH_ASSOC);

// Initialize variables to avoid undefined warnings
$project_id = null;
$overall_progress = 0;
$progress_updates = [];

// Get project progress milestones if project exists
if ($project && isset($project['project_id'])) {
    $project_id = $project['project_id'];
    
    $progress_query = "SELECT * FROM project_progress WHERE project_id = :project_id ORDER BY updated_at DESC";
    $progress_stmt = $db->prepare($progress_query);
    $progress_stmt->bindParam(":project_id", $project_id);
    $progress_stmt->execute();
    $progress_updates = $progress_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate overall progress
    $project_status = $project['status'] ?? 'draft';
    switch ($project_status) {
        case 'title_submitted': $overall_progress = 10; break;
        case 'title_approved': $overall_progress = 20; break;
        case 'concept_submitted': $overall_progress = 30; break;
        case 'in_progress': $overall_progress = 50; break;
        case 'under_review': $overall_progress = 80; break;
        case 'completed': $overall_progress = 100; break;
        default: $overall_progress = 5;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Tracking - DKU Project & Research System</title>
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
            background-image: linear-gradient(to right, white 97%, var(--gold) 3%);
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

        .progress-main {
            height: 25px;
            border-radius: 12px;
        }

        .timeline-marker {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            z-index: 2;
        }
        
        .line {
            width: 2px;
            flex-grow: 1;
            margin-top: 5px;
        }
        
        .timeline-content {
            padding-bottom: 20px;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-draft { background: #6c757d; color: white; }
        .status-title-submitted { background: #17a2b8; color: white; }
        .status-title-approved { background: #28a745; color: white; }
        .status-concept-submitted { background: #007bff; color: white; }
        .status-in-progress { background: #fd7e14; color: white; }
        .status-under-review { background: #ffc107; color: black; }
        .status-completed { background: #20c997; color: white; }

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
                        <h4><i class="fas fa-user-graduate me-2"></i>Student Portal</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_title.php">
                                <i class="fas fa-edit"></i> Submit Title
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="upload_project.php">
                                <i class="fas fa-upload"></i> Upload Project
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="progress_tracking.php">
                                <i class="fas fa-chart-line"></i> Progress Tracking
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file"></i> My Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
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
                            <h1 class="h3 mb-1">Progress Tracking</h1>
                            <p class="text-muted mb-0">Monitor your project progress and milestones</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Current Status:</small>
                                    <div>
                                        <?php if ($project && isset($project['status'])): ?>
                                            <span class="status-badge status-<?php echo str_replace('_', '-', $project['status']); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-draft">No Project</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($project && isset($project['project_id'])): ?>
                    <!-- Overall Progress -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">Overall Project Progress</h5>
                            <span class="h4 mb-0 text-primary"><?php echo $overall_progress; ?>%</span>
                        </div>
                        <div class="card-body">
                            <div class="progress progress-main">
                                <div class="progress-bar progress-bar-striped progress-bar-animated 
                                            <?php echo $overall_progress == 100 ? 'bg-success' : 'bg-info'; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $overall_progress; ?>%;" 
                                     aria-valuenow="<?php echo $overall_progress; ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                    <?php echo $overall_progress; ?>% Complete
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Project Timeline -->
                        <div class="col-lg-8">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h5 class="card-title">Project Timeline</h5>
                                </div>
                                <div class="card-body">
                                    <div class="timeline">
                                        <?php
                                        $milestones = [
                                            ['status' => 'draft', 'label' => 'Project Draft', 'progress' => 5],
                                            ['status' => 'title_submitted', 'label' => 'Title Submitted', 'progress' => 10],
                                            ['status' => 'title_approved', 'label' => 'Title Approved', 'progress' => 20],
                                            ['status' => 'concept_submitted', 'label' => 'Concept Submitted', 'progress' => 30],
                                            ['status' => 'in_progress', 'label' => 'Work in Progress', 'progress' => 50],
                                            ['status' => 'under_review', 'label' => 'Under Review', 'progress' => 80],
                                            ['status' => 'completed', 'label' => 'Project Completed', 'progress' => 100]
                                        ];
                                        
                                        foreach ($milestones as $milestone):
                                            $is_completed = $overall_progress >= $milestone['progress'];
                                            $is_current = ($project['status'] ?? '') == $milestone['status'];
                                        ?>
                                        <div class="timeline-item d-flex mb-3">
                                            <div class="timeline-marker">
                                                <div class="circle <?php echo $is_completed ? 'bg-success' : ($is_current ? 'bg-primary' : 'bg-secondary'); ?>">
                                                    <?php if ($is_completed): ?>
                                                        <i class="fas fa-check"></i>
                                                    <?php elseif ($is_current): ?>
                                                        <i class="fas fa-spinner fa-spin"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-clock"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!$is_completed && !$is_current): ?>
                                                    <div class="line bg-secondary"></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="timeline-content ms-3 flex-grow-1">
                                                <div class="card <?php echo $is_current ? 'border-primary' : ''; ?>">
                                                    <div class="card-body py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <h6 class="mb-0 <?php echo $is_completed ? 'text-success' : ($is_current ? 'text-primary' : 'text-muted'); ?>">
                                                                <?php echo $milestone['label']; ?>
                                                            </h6>
                                                            <span class="badge bg-<?php echo $is_completed ? 'success' : ($is_current ? 'primary' : 'secondary'); ?>">
                                                                <?php echo $milestone['progress']; ?>%
                                                            </span>
                                                        </div>
                                                        <?php if ($is_current): ?>
                                                            <small class="text-primary">
                                                                <i class="fas fa-info-circle"></i> Current Stage
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Project Details -->
                        <div class="col-lg-4">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h5 class="card-title">Project Information</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Project Title:</th>
                                            <td><strong><?php echo htmlspecialchars(($project['custom_title'] ?? '') ?: ($project['available_title'] ?? 'No title set')); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <th>Project Type:</th>
                                            <td>
                                                <span class="badge bg-<?php echo ($project['project_type'] ?? 'project') == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($project['project_type'] ?? 'project'); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Advisor:</th>
                                            <td>
                                                <?php if ($project['advisor_first'] ?? ''): ?>
                                                    <?php echo htmlspecialchars(($project['advisor_first'] ?? '') . ' ' . ($project['advisor_last'] ?? '')); ?>
                                                <?php else: ?>
                                                    <span class="text-warning">Pending Assignment</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Examiner:</th>
                                            <td>
                                                <?php if ($project['examiner_first'] ?? ''): ?>
                                                    <?php echo htmlspecialchars(($project['examiner_first'] ?? '') . ' ' . ($project['examiner_last'] ?? '')); ?>
                                                <?php else: ?>
                                                    <span class="text-warning">Pending Assignment</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Start Date:</th>
                                            <td><?php echo date('M d, Y', strtotime($project['created_at'] ?? 'now')); ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <!-- Grading Progress -->
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h5 class="card-title">Grading Progress</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label>Advisor Evaluation (30%)</label>
                                        <div class="progress mb-2">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: <?php echo $project['advisor_grade'] ?? 0; ?>%;"
                                                 aria-valuenow="<?php echo $project['advisor_grade'] ?? 0; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <?php echo $project['advisor_grade'] ?? 0; ?>%
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo ($project['advisor_grade'] ?? 0) > 0 ? 'Graded' : 'Pending'; ?>
                                        </small>
                                    </div>

                                    <div class="mb-3">
                                        <label>Examiner Evaluation (70%)</label>
                                        <div class="progress mb-2">
                                            <div class="progress-bar bg-info" role="progressbar" 
                                                 style="width: <?php echo $project['examiner_grade'] ?? 0; ?>%;"
                                                 aria-valuenow="<?php echo $project['examiner_grade'] ?? 0; ?>" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                                <?php echo $project['examiner_grade'] ?? 0; ?>%
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo ($project['examiner_grade'] ?? 0) > 0 ? 'Graded' : 'Pending'; ?>
                                        </small>
                                    </div>

                                    <?php if (($project['final_grade'] ?? 0) > 0): ?>
                                    <div class="alert alert-success">
                                        <h6 class="mb-1">Final Grade: <?php echo $project['final_grade']; ?>%</h6>
                                        <small class="mb-0">
                                            Calculated: (Advisor <?php echo $project['advisor_grade'] ?? 0; ?>% × 30%) + 
                                            (Examiner <?php echo $project['examiner_grade'] ?? 0; ?>% × 70%)
                                        </small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Updates -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">Progress Updates</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($progress_updates) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Milestone</th>
                                                <th>Completion</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($progress_updates as $update): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($update['updated_at'])); ?></td>
                                                <td><?php echo htmlspecialchars($update['milestone']); ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-success" 
                                                             style="width: <?php echo $update['completion_percentage']; ?>%;">
                                                            <?php echo $update['completion_percentage']; ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($update['notes'] ?: 'No notes'); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center py-3">No progress updates recorded yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Project Found</h5>
                            <p class="text-muted mb-4">You haven't started a project yet. Begin by submitting a project title.</p>
                            <a href="submit_title.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Start Your Project
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>