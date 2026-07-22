<?php
require_once '../config/config.php';
checkRole(['department_head']);

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$success = '';
$error = '';

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = $_POST['report_type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    
    try {
        // Generate report based on type
        switch($report_type) {
            case 'project_completion':
                $query = "SELECT 
                    COUNT(*) as total_projects,
                    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
                    SUM(CASE WHEN p.status IN ('concept_submitted', 'under_review', 'in_progress') THEN 1 ELSE 0 END) as ongoing_projects,
                    AVG(p.final_grade) as average_grade
                    FROM projects p 
                    JOIN users u ON p.student_id = u.user_id 
                    WHERE u.department = :department 
                    AND p.created_at BETWEEN :start_date AND :end_date";
                break;
                
            case 'advisor_performance':
                $query = "SELECT 
                    a.first_name, a.last_name, a.username,
                    COUNT(p.project_id) as total_projects,
                    AVG(p.final_grade) as avg_grade,
                    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as completed_count
                    FROM projects p 
                    JOIN users a ON p.advisor_id = a.user_id 
                    JOIN users u ON p.student_id = u.user_id 
                    WHERE u.department = :department 
                    AND p.created_at BETWEEN :start_date AND :end_date
                    GROUP BY a.user_id
                    ORDER BY avg_grade DESC";
                break;
                
            case 'student_performance':
                $query = "SELECT 
                    u.first_name, u.last_name, u.username,
                    p.custom_title as project_title,
                    p.final_grade,
                    p.status,
                    a.first_name as advisor_first, a.last_name as advisor_last
                    FROM projects p 
                    JOIN users u ON p.student_id = u.user_id 
                    LEFT JOIN users a ON p.advisor_id = a.user_id 
                    WHERE u.department = :department 
                    AND p.created_at BETWEEN :start_date AND :end_date
                    ORDER BY p.final_grade DESC";
                break;
                
            case 'department_overview':
                $query = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE department = :department AND role = 'student' AND status = 'active') as total_students,
                    (SELECT COUNT(*) FROM users WHERE department = :department AND role = 'advisor' AND status = 'active') as total_advisors,
                    (SELECT COUNT(*) FROM projects p JOIN users u ON p.student_id = u.user_id WHERE u.department = :department) as total_projects,
                    (SELECT COUNT(*) FROM projects p JOIN users u ON p.student_id = u.user_id WHERE u.department = :department AND p.status = 'completed') as completed_projects,
                    (SELECT AVG(final_grade) FROM projects p JOIN users u ON p.student_id = u.user_id WHERE u.department = :department AND p.status = 'completed') as avg_grade";
                break;
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":department", $department);
        if ($report_type !== 'department_overview') {
            $stmt->bindParam(":start_date", $start_date);
            $stmt->bindParam(":end_date", $end_date);
        }
        $stmt->execute();
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $success = "Report generated successfully for period: " . date('M j, Y', strtotime($start_date)) . " to " . date('M j, Y', strtotime($end_date));
        
    } catch (PDOException $e) {
        $error = "Error generating report: " . $e->getMessage();
    }
}

// Get default date range (last 6 months)
$default_start = date('Y-m-d', strtotime('-6 months'));
$default_end = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Reports - DKU Project System</title>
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

        .report-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid var(--primary-blue);
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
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

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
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
                            <a class="nav-link" href="view_results.php">
                                <i class="fas fa-chart-bar"></i> View Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="department_reports.php">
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
                            <h1 class="h3 mb-1">Department Reports</h1>
                            <p class="text-muted mb-0">Generate comprehensive reports for <?php echo $department; ?> Department</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Department Head</small>
                                    <div><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></div>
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

                <!-- Report Generator -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-cog me-2 text-primary"></i>Report Generator</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label for="report_type" class="form-label">Report Type</label>
                                <select class="form-select" id="report_type" name="report_type" required>
                                    <option value="">Select Report Type</option>
                                    <option value="project_completion">Project Completion Report</option>
                                    <option value="advisor_performance">Advisor Performance Report</option>
                                    <option value="student_performance">Student Performance Report</option>
                                    <option value="department_overview">Department Overview</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $default_start; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $default_end; ?>" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-chart-bar me-2"></i> Generate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Report Results -->
                <?php if (isset($report_data) && count($report_data) > 0): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">
                                <i class="fas fa-chart-pie me-2 text-success"></i>
                                Report Results: <?php echo ucfirst(str_replace('_', ' ', $report_type)); ?>
                            </h5>
                            <button class="btn btn-sm btn-primary" onclick="window.print()">
                                <i class="fas fa-print me-1"></i> Print Report
                            </button>
                        </div>
                        <div class="card-body">
                            <?php if ($report_type === 'project_completion'): ?>
                                <div class="row mb-4">
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-primary"><?php echo $report_data[0]['total_projects']; ?></div>
                                            <div class="stat-label">Total Projects</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-success"><?php echo $report_data[0]['completed_projects']; ?></div>
                                            <div class="stat-label">Completed Projects</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-warning"><?php echo $report_data[0]['ongoing_projects']; ?></div>
                                            <div class="stat-label">Ongoing Projects</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-info"><?php echo number_format($report_data[0]['average_grade'], 2); ?>%</div>
                                            <div class="stat-label">Average Grade</div>
                                        </div>
                                    </div>
                                </div>
                                
                            <?php elseif ($report_type === 'advisor_performance'): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Advisor Name</th>
                                                <th>Username</th>
                                                <th>Total Projects</th>
                                                <th>Completed Projects</th>
                                                <th>Average Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($report_data as $advisor): ?>
                                            <tr>
                                                <td><?php echo $advisor['first_name'] . ' ' . $advisor['last_name']; ?></td>
                                                <td>@<?php echo $advisor['username']; ?></td>
                                                <td><?php echo $advisor['total_projects']; ?></td>
                                                <td><?php echo $advisor['completed_count']; ?></td>
                                                <td>
                                                    <span class="fw-bold text-success"><?php echo number_format($advisor['avg_grade'], 2); ?>%</span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                            <?php elseif ($report_type === 'student_performance'): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Student Name</th>
                                                <th>Username</th>
                                                <th>Project Title</th>
                                                <th>Advisor</th>
                                                <th>Status</th>
                                                <th>Final Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($report_data as $student): ?>
                                            <tr>
                                                <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                                                <td>@<?php echo $student['username']; ?></td>
                                                <td><?php echo $student['project_title']; ?></td>
                                                <td>
                                                    <?php if ($student['advisor_first']): ?>
                                                        <?php echo $student['advisor_first'] . ' ' . $student['advisor_last']; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not assigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch($student['status']) {
                                                        case 'completed': $status_class = 'bg-success'; break;
                                                        case 'under_review': $status_class = 'bg-warning'; break;
                                                        case 'in_progress': $status_class = 'bg-info'; break;
                                                        case 'concept_submitted': $status_class = 'bg-primary'; break;
                                                        default: $status_class = 'bg-secondary';
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $student['status'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($student['final_grade'] > 0): ?>
                                                        <span class="fw-bold text-success"><?php echo $student['final_grade']; ?>%</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not graded</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                            <?php elseif ($report_type === 'department_overview'): ?>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-primary"><?php echo $report_data[0]['total_students']; ?></div>
                                            <div class="stat-label">Total Students</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-info"><?php echo $report_data[0]['total_advisors']; ?></div>
                                            <div class="stat-label">Advisors</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-success"><?php echo $report_data[0]['total_projects']; ?></div>
                                            <div class="stat-label">Total Projects</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-warning"><?php echo $report_data[0]['completed_projects']; ?></div>
                                            <div class="stat-label">Completed Projects</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6 offset-md-3">
                                        <div class="report-card text-center">
                                            <div class="stat-number text-success"><?php echo number_format($report_data[0]['avg_grade'], 2); ?>%</div>
                                            <div class="stat-label">Average Grade (Completed Projects)</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-chart-bar fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No Report Generated</h4>
                            <p class="text-muted">Select a report type and date range to generate a report.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set max date for end date to today
        document.getElementById('end_date').max = new Date().toISOString().split("T")[0];
        
        // Set min date for start date based on end date
        document.getElementById('end_date').addEventListener('change', function() {
            document.getElementById('start_date').max = this.value;
        });
        
        // Initialize start date max
        document.getElementById('start_date').max = document.getElementById('end_date').value;
    </script>
</body>
</html>