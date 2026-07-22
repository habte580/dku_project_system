<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$success = '';
$error = '';

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_type = $_GET['type'] ?? 'all';
$filter_year = $_GET['year'] ?? date('Y');

// Build query with filters
$query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                 a.first_name as advisor_first, a.last_name as advisor_last,
                 e.first_name as examiner_first, e.last_name as examiner_last
          FROM projects p 
          JOIN users u ON p.student_id = u.user_id 
          LEFT JOIN users a ON p.advisor_id = a.user_id
          LEFT JOIN users e ON p.examiner_id = e.user_id
          WHERE u.department = :department";

$params = [':department' => $department];

// Apply filters
if ($filter_status !== 'all') {
    $query .= " AND p.status = :status";
    $params[':status'] = $filter_status;
}

if ($filter_type !== 'all') {
    $query .= " AND p.project_type = :type";
    $params[':type'] = $filter_type;
}

if ($filter_year !== 'all') {
    $query .= " AND YEAR(p.created_at) = :year";
    $params[':year'] = $filter_year;
}

$query .= " ORDER BY p.final_grade DESC, p.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for the department
$stats_query = "SELECT 
    COUNT(*) as total_projects,
    AVG(p.final_grade) as average_grade,
    COUNT(CASE WHEN p.final_grade >= 90 THEN 1 END) as excellent_count,
    COUNT(CASE WHEN p.final_grade >= 80 AND p.final_grade < 90 THEN 1 END) as very_good_count,
    COUNT(CASE WHEN p.final_grade >= 70 AND p.final_grade < 80 THEN 1 END) as good_count,
    COUNT(CASE WHEN p.final_grade >= 60 AND p.final_grade < 70 THEN 1 END) as satisfactory_count,
    COUNT(CASE WHEN p.final_grade < 60 THEN 1 END) as needs_improvement_count
    FROM projects p 
    JOIN users u ON p.student_id = u.user_id 
    WHERE u.department = :department AND p.final_grade > 0";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(":department", $department);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get available years for filter
$years_query = "SELECT DISTINCT YEAR(created_at) as year FROM projects ORDER BY year DESC";
$years_stmt = $db->prepare($years_query);
$years_stmt->execute();
$years = $years_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - DKU Project System</title>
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

        .grade-excellent { color: #28a745; font-weight: 700; }
        .grade-very-good { color: #17a2b8; font-weight: 700; }
        .grade-good { color: #ffc107; font-weight: 700; }
        .grade-satisfactory { color: #fd7e14; font-weight: 700; }
        .grade-poor { color: #dc3545; font-weight: 700; }

        .project-status-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .progress {
            height: 8px;
            border-radius: 4px;
        }

        .filters-section {
            background: linear-gradient(135deg, #f8f9ff, #f0f2ff);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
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
                        <h4><i class="fas fa-user-cog me-2"></i>DKU Head</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_coordinators.php">
                                <i class="fas fa-user-tie"></i> Assign Coordinators
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_examiners.php">
                                <i class="fas fa-user-check"></i> Assign Examiners
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="department_reports.php">
                                <i class="fas fa-file-alt"></i> Department Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_staff.php">
                                <i class="fas fa-users"></i> Manage Staff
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
                            <h1 class="h3 mb-1">Student Results & Analytics</h1>
                            <p class="text-muted mb-0">View and analyze student project results</p>
                            <span class="badge bg-primary mt-2"><?php echo $department; ?> Department</span>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Department Head:</small>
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
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $stats['total_projects'] ?: 0; ?></div>
                            <div class="stat-label">Total Projects</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo round($stats['average_grade'] ?: 0, 1); ?>%</div>
                            <div class="stat-label">Average Grade</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $stats['excellent_count'] ?: 0; ?></div>
                            <div class="stat-label">Excellent (90-100%)</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo count($projects); ?></div>
                            <div class="stat-label">Filtered Results</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters-section">
                    <h5 class="mb-3"><i class="fas fa-filter me-2 text-primary"></i>Filter Results</h5>
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Status</label>
                            <select class="form-control" name="status">
                                <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="under_review" <?php echo $filter_status == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                <option value="in_progress" <?php echo $filter_status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Project Type</label>
                            <select class="form-control" name="type">
                                <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>All Types</option>
                                <option value="project" <?php echo $filter_type == 'project' ? 'selected' : ''; ?>>Project</option>
                                <option value="research" <?php echo $filter_type == 'research' ? 'selected' : ''; ?>>Research</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Year</label>
                            <select class="form-control" name="year">
                                <option value="all" <?php echo $filter_year == 'all' ? 'selected' : ''; ?>>All Years</option>
                                <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year['year']; ?>" <?php echo $filter_year == $year['year'] ? 'selected' : ''; ?>>
                                    <?php echo $year['year']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i> Apply Filters
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Results Table -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-table me-2 text-success"></i>Student Results</h5>
                        <div>
                            <span class="badge bg-primary"><?php echo count($projects); ?> Results</span>
                            <button class="btn btn-sm btn-outline-primary ms-2" onclick="exportToExcel()">
                                <i class="fas fa-download me-1"></i> Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (count($projects) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover" id="resultsTable">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Type</th>
                                            <th>Advisor</th>
                                            <th>Examiner</th>
                                            <th>Status</th>
                                            <th>Advisor Grade</th>
                                            <th>Examiner Grade</th>
                                            <th>Final Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($projects as $project): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                <small class="text-muted">@<?php echo $project['username']; ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo $project['custom_title'] ?: 'Available Title'; ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?>">
                                                    <?php echo ucfirst($project['project_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($project['advisor_first']): ?>
                                                    <?php echo $project['advisor_first'] . ' ' . $project['advisor_last']; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($project['examiner_first']): ?>
                                                    <?php echo $project['examiner_first'] . ' ' . $project['examiner_last']; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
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
                                            </td>
                                            <td>
                                                <?php if ($project['advisor_grade'] > 0): ?>
                                                    <span class="grade-<?php 
                                                        if ($project['advisor_grade'] >= 90) echo 'excellent';
                                                        elseif ($project['advisor_grade'] >= 80) echo 'very-good';
                                                        elseif ($project['advisor_grade'] >= 70) echo 'good';
                                                        elseif ($project['advisor_grade'] >= 60) echo 'satisfactory';
                                                        else echo 'poor';
                                                    ?>">
                                                        <?php echo $project['advisor_grade']; ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($project['examiner_grade'] > 0): ?>
                                                    <span class="grade-<?php 
                                                        if ($project['examiner_grade'] >= 90) echo 'excellent';
                                                        elseif ($project['examiner_grade'] >= 80) echo 'very-good';
                                                        elseif ($project['examiner_grade'] >= 70) echo 'good';
                                                        elseif ($project['examiner_grade'] >= 60) echo 'satisfactory';
                                                        else echo 'poor';
                                                    ?>">
                                                        <?php echo $project['examiner_grade']; ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($project['final_grade'] > 0): ?>
                                                    <span class="grade-<?php 
                                                        if ($project['final_grade'] >= 90) echo 'excellent';
                                                        elseif ($project['final_grade'] >= 80) echo 'very-good';
                                                        elseif ($project['final_grade'] >= 70) echo 'good';
                                                        elseif ($project['final_grade'] >= 60) echo 'satisfactory';
                                                        else echo 'poor';
                                                    ?> fw-bold fs-6">
                                                        <?php echo $project['final_grade']; ?>%
                                                    </span>
                                                    <div class="progress mt-1" style="height: 4px;">
                                                        <div class="progress-bar bg-success" role="progressbar" 
                                                             style="width: <?php echo $project['final_grade']; ?>%"></div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">Not graded</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5>No Results Found</h5>
                                <p class="mb-0">No projects match your current filters.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Grade Distribution -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-chart-pie me-2 text-info"></i>Grade Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-success fw-bold"><?php echo $stats['excellent_count'] ?: 0; ?></div>
                                            <div class="text-muted small">Excellent (90-100%)</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-primary fw-bold"><?php echo $stats['very_good_count'] ?: 0; ?></div>
                                            <div class="text-muted small">Very Good (80-89%)</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <div class="h4 text-info fw-bold"><?php echo $stats['good_count'] ?: 0; ?></div>
                                            <div class="text-muted small">Good (70-79%)</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row text-center">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <div class="h4 text-warning fw-bold"><?php echo $stats['satisfactory_count'] ?: 0; ?></div>
                                            <div class="text-muted small">Satisfactory (60-69%)</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <div class="h4 text-danger fw-bold"><?php echo $stats['needs_improvement_count'] ?: 0; ?></div>
                                            <div class="text-muted small">Needs Improvement (<60%)</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-chart-line me-2 text-success"></i>Performance Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Average Final Grade</span>
                                        <strong><?php echo round($stats['average_grade'] ?: 0, 1); ?>%</strong>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: <?php echo $stats['average_grade'] ?: 0; ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Completion Rate</span>
                                        <strong><?php echo $stats['total_projects'] > 0 ? round(($stats['excellent_count'] + $stats['very_good_count'] + $stats['good_count'] + $stats['satisfactory_count']) / $stats['total_projects'] * 100, 1) : 0; ?>%</strong>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-info" role="progressbar" 
                                             style="width: <?php echo $stats['total_projects'] > 0 ? (($stats['excellent_count'] + $stats['very_good_count'] + $stats['good_count'] + $stats['satisfactory_count']) / $stats['total_projects'] * 100) : 0; ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>Excellence Rate</span>
                                        <strong><?php echo $stats['total_projects'] > 0 ? round($stats['excellent_count'] / $stats['total_projects'] * 100, 1) : 0; ?>%</strong>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-warning" role="progressbar" 
                                             style="width: <?php echo $stats['total_projects'] > 0 ? ($stats['excellent_count'] / $stats['total_projects'] * 100) : 0; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportToExcel() {
            // Simple table export functionality
            const table = document.getElementById('resultsTable');
            let csv = [];
            
            // Add headers
            const headers = [];
            for (let i = 0; i < table.rows[0].cells.length; i++) {
                headers.push(table.rows[0].cells[i].innerText);
            }
            csv.push(headers.join(','));
            
            // Add rows
            for (let i = 1; i < table.rows.length; i++) {
                const row = [];
                const cells = table.rows[i].cells;
                
                for (let j = 0; j < cells.length; j++) {
                    row.push(cells[j].innerText.replace(/,/g, ''));
                }
                csv.push(row.join(','));
            }
            
            // Download CSV
            const csvString = csv.join('\n');
            const blob = new Blob([csvString], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('hidden', '');
            a.setAttribute('href', url);
            a.setAttribute('download', 'department_results.csv');
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        // Add sorting functionality
        document.addEventListener('DOMContentLoaded', function() {
            const table = document.getElementById('resultsTable');
            if (table) {
                const headers = table.querySelectorAll('th');
                headers.forEach((header, index) => {
                    header.style.cursor = 'pointer';
                    header.addEventListener('click', () => {
                        sortTable(index);
                    });
                });
            }
        });

        function sortTable(columnIndex) {
            const table = document.getElementById('resultsTable');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                const aText = a.cells[columnIndex].innerText;
                const bText = b.cells[columnIndex].innerText;
                
                // Handle numeric sorting for grade columns
                if (columnIndex >= 6 && columnIndex <= 8) {
                    const aNum = parseFloat(aText) || 0;
                    const bNum = parseFloat(bText) || 0;
                    return bNum - aNum; // Descending order for grades
                }
                
                // Default text sorting
                return aText.localeCompare(bText);
            });
            
            // Remove existing rows
            while (tbody.firstChild) {
                tbody.removeChild(tbody.firstChild);
            }
            
            // Add sorted rows
            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
</body>
</html>