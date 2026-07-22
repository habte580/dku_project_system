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

// Handle results submission
if ($_POST && isset($_POST['submit_results'])) {
    try {
        // Get department head
        $head_query = "SELECT user_id FROM users WHERE role = 'department_head' AND department = :department LIMIT 1";
        $head_stmt = $db->prepare($head_query);
        $head_stmt->bindParam(":department", $department);
        $head_stmt->execute();
        $department_head = $head_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($department_head) {
            // Create notification for department head
            $message = "Examiner " . $_SESSION['first_name'] . " " . $_SESSION['last_name'] . " has submitted final evaluation results for review.";
            
            if (function_exists('sendNotification')) {
                sendNotification($department_head['user_id'], $message);
            }
            
            // Log the submission
            if (function_exists('logActivity')) {
                logActivity('submit_results', "Submitted final results to department head");
            }
            
            $success = "Results submitted successfully to department head!";
        } else {
            $error = "Department head not found. Cannot submit results.";
        }
        
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
        error_log("Results submission error: " . $e->getMessage());
    }
}

// Get completed projects with grades
$completed_projects = [];
try {
    $query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                     ua.first_name as advisor_first, ua.last_name as advisor_last,
                     at.title as available_title
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN users ua ON p.advisor_id = ua.user_id
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.examiner_id = :user_id AND p.status = 'completed'
              ORDER BY p.final_grade DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $completed_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching completed projects: " . $e->getMessage());
}

// Get grading statistics
$grading_stats = [
    'total_graded' => 0,
    'average_grade' => 0,
    'highest_grade' => 0,
    'lowest_grade' => 100
];

if (count($completed_projects) > 0) {
    $grading_stats['total_graded'] = count($completed_projects);
    
    $grades = array_column($completed_projects, 'final_grade');
    $grading_stats['average_grade'] = round(array_sum($grades) / count($grades), 2);
    $grading_stats['highest_grade'] = max($grades);
    $grading_stats['lowest_grade'] = min($grades);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Results - DKU Project System</title>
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

        .grade-A { background: linear-gradient(135deg, #28a745, #20c997); color: white; }
        .grade-B { background: linear-gradient(135deg, #17a2b8, #0dcaf0); color: white; }
        .grade-C { background: linear-gradient(135deg, #ffc107, #ffca2c); color: black; }
        .grade-D { background: linear-gradient(135deg, #fd7e14, #ff922b); color: white; }
        .grade-F { background: linear-gradient(135deg, #dc3545, #e35d6a); color: white; }

        .grade-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
                            <a class="nav-link active" href="submit_results.php">
                                <i class="fas fa-paper-plane"></i> Submit Results
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="project_comments.php">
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
                            <h1 class="h2 mb-2">Submit Final Results</h1>
                            <p class="text-muted mb-0">Finalize and submit evaluation results to department head</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-success text-dark ms-2">
                                    <i class="fas fa-paper-plane me-1"></i>Final Submission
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

                <!-- Grading Statistics -->
                <div class="row fade-in">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $grading_stats['total_graded']; ?></div>
                            <div class="stat-label">Total Graded</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $grading_stats['average_grade']; ?>%</div>
                            <div class="stat-label">Average Grade</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $grading_stats['highest_grade']; ?>%</div>
                            <div class="stat-label">Highest Grade</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $grading_stats['lowest_grade']; ?>%</div>
                            <div class="stat-label">Lowest Grade</div>
                        </div>
                    </div>
                </div>

                <!-- Results Summary -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-chart-bar me-2 text-info"></i>Final Results Summary
                        </h5>
                        <span class="badge bg-info"><?php echo count($completed_projects); ?> Projects</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($completed_projects) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Advisor Grade (30%)</th>
                                            <th>Examiner Grade (70%)</th>
                                            <th>Final Grade</th>
                                            <th>Grade Letter</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($completed_projects as $project): 
                                            $final_grade = $project['final_grade'];
                                            if ($final_grade >= 90) {
                                                $grade_class = 'grade-A';
                                                $grade_letter = 'A';
                                            } elseif ($final_grade >= 80) {
                                                $grade_class = 'grade-B';
                                                $grade_letter = 'B';
                                            } elseif ($final_grade >= 70) {
                                                $grade_class = 'grade-C';
                                                $grade_letter = 'C';
                                            } elseif ($final_grade >= 60) {
                                                $grade_class = 'grade-D';
                                                $grade_letter = 'D';
                                            } else {
                                                $grade_class = 'grade-F';
                                                $grade_letter = 'F';
                                            }
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($project['email']); ?></small>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?></strong></td>
                                            <td>
                                                <span class="badge bg-success p-2"><?php echo $project['advisor_grade']; ?>%</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info p-2"><?php echo $project['examiner_grade']; ?>%</span>
                                            </td>
                                            <td>
                                                <strong class="text-primary fs-6"><?php echo $final_grade; ?>%</strong>
                                            </td>
                                            <td>
                                                <span class="grade-badge <?php echo $grade_class; ?>"><?php echo $grade_letter; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success p-2">Completed</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-folder-open fa-3x mb-3"></i>
                                <h5>No Completed Projects</h5>
                                <p>No completed projects to submit yet. Complete grading projects first.</p>
                                <a href="assign_grades.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-percentage me-2"></i> Assign Grades
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Submit Results -->
                <?php if (count($completed_projects) > 0): ?>
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-paper-plane me-2 text-success"></i>Submit Results to Department Head
                        </h5>
                        <span class="badge bg-success">Ready to Submit</span>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-exclamation-triangle me-3 fs-4 text-warning"></i>
                                <div>
                                    <h6 class="mb-2">Important Notice</h6>
                                    <p class="mb-2">By submitting the results:</p>
                                    <ul class="mb-0">
                                        <li>All graded projects will be marked as finalized</li>
                                        <li>The department head will be notified for final approval</li>
                                        <li>Students will be able to view their final grades</li>
                                        <li>No further changes can be made to the grades</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label fw-bold">Additional Notes (Optional)</label>
                                <textarea class="form-control" name="submission_notes" rows="3" 
                                          placeholder="Add any additional notes for the department head..."></textarea>
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="submit_results" class="btn btn-success btn-lg py-3" 
                                        onclick="return confirm('Are you sure you want to submit all results to the department head? This action cannot be undone.')">
                                    <i class="fas fa-paper-plane me-2"></i> Submit All Results to Department Head
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Export Options -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-download me-2 text-primary"></i>Export Results
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <a href="export_results.php?format=pdf" class="btn btn-outline-danger w-100 py-3">
                                    <i class="fas fa-file-pdf me-2"></i> Export as PDF
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="export_results.php?format=excel" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-file-excel me-2"></i> Export as Excel
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="export_results.php?format=csv" class="btn btn-outline-info w-100 py-3">
                                    <i class="fas fa-file-csv me-2"></i> Export as CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                    this.style.transition = 'all 0.3s ease';
                    this.style.backgroundColor = '#f8f9ff';
                });
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                    this.style.backgroundColor = '';
                });
            });

            // Add confirmation for export buttons
            const exportButtons = document.querySelectorAll('.btn-outline-danger, .btn-outline-success, .btn-outline-info');
            exportButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('This will generate an export file. Continue?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>