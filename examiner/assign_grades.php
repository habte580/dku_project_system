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

// Function to convert keyword to grade (1-70 scale for examiner)
function convertKeywordToExaminerGrade($keyword) {
    $keyword = strtolower(trim($keyword));
    
    $gradeMap = [
        // Excellent grades (60-70)
        'excellent' => 65, 'outstanding' => 67, 'perfect' => 70, 'exceptional' => 66,
        'a+' => 68, 'a' => 65,
        
        // Very good grades (50-59)
        'very good' => 55, 'verygood' => 55, 'great' => 54, 'very_good' => 55,
        'b+' => 57, 'b' => 53,
        
        // Good grades (40-49)
        'good' => 45, 'satisfactory' => 44, 'average' => 43, 'fair' => 42,
        'c+' => 47, 'c' => 44,
        
        // Passing grades (30-39)
        'pass' => 35, 'passing' => 35, 'adequate' => 34, 'sufficient' => 33,
        'd+' => 37, 'd' => 34,
        
        // Failing grades (1-29)
        'fail' => 25, 'failing' => 25, 'poor' => 22, 'unsatisfactory' => 20,
        'f' => 25, 'incomplete' => 18,
        
        // Numeric ranges
        'high' => 58, 'medium' => 42, 'low' => 26
    ];
    
    // Check if it's already a number
    if (is_numeric($keyword)) {
        $grade = floatval($keyword);
        return ($grade >= 1 && $grade <= 70) ? $grade : false;
    }
    
    // Check for keyword matches
    if (isset($gradeMap[$keyword])) {
        return $gradeMap[$keyword];
    }
    
    return false;
}

// Function to validate examiner grade (1-70 only)
function validateExaminerGrade($grade) {
    if (!is_numeric($grade)) {
        return false;
    }
    
    $grade = floatval($grade);
    return ($grade >= 1 && $grade <= 70);
}

// Handle grade assignment
if ($_POST && isset($_POST['assign_grade'])) {
    $project_id = $_POST['project_id'] ?? 0;
    $grade_input = $_POST['examiner_grade'] ?? 0;
    $feedback = $_POST['feedback'] ?? '';
    
    // Validate the grade input first
    if (validateExaminerGrade($grade_input)) {
        // If it's a valid number between 1-70, use it directly
        $examiner_grade_input = floatval($grade_input);
    } else {
        // Try to convert keyword to grade
        $examiner_grade_input = convertKeywordToExaminerGrade($grade_input);
    }
    
    if ($examiner_grade_input === false) {
        $error = "Invalid grade input! Please enter a number between 1 and 70 or use keywords like 'excellent', 'good', 'pass', etc.";
    } elseif ($examiner_grade_input < 1 || $examiner_grade_input > 70) {
        $error = "Grade must be between 1 and 70! This represents your 70% contribution to the final grade.";
    } else {
        // Calculate the percentage equivalent for storage (out of 100)
        $examiner_grade_percentage = ($examiner_grade_input / 70) * 100;
        
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Update examiner grade
            $query = "UPDATE projects SET examiner_grade = :examiner_grade WHERE project_id = :project_id AND examiner_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":examiner_grade", $examiner_grade_percentage);
            $stmt->bindParam(":project_id", $project_id);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
            
            // Calculate final grade (70% examiner + 30% advisor)
            $grade_query = "SELECT advisor_grade, examiner_grade FROM projects WHERE project_id = :project_id";
            $grade_stmt = $db->prepare($grade_query);
            $grade_stmt->bindParam(":project_id", $project_id);
            $grade_stmt->execute();
            $grades = $grade_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($grades['advisor_grade'] > 0 && $examiner_grade_percentage > 0) {
                $final_grade = ($grades['advisor_grade'] * 0.3) + ($examiner_grade_percentage * 0.7);
                $final_grade = round($final_grade, 2);
                
                $update_query = "UPDATE projects SET final_grade = :final_grade, status = 'completed' WHERE project_id = :project_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(":final_grade", $final_grade);
                $update_stmt->bindParam(":project_id", $project_id);
                $update_stmt->execute();
            }
            
            // Add feedback comment if provided
            if (!empty($feedback)) {
                $comment_query = "INSERT INTO comments (project_id, user_id, comment_type, comment_text, is_public) 
                                 VALUES (:project_id, :user_id, 'examiner_feedback', :feedback, 1)";
                $comment_stmt = $db->prepare($comment_query);
                $comment_stmt->bindParam(":project_id", $project_id);
                $comment_stmt->bindParam(":user_id", $user_id);
                $comment_stmt->bindParam(":feedback", $feedback);
                $comment_stmt->execute();
            }
            
            $db->commit();
            
            $success = "Grade assigned successfully! ($examiner_grade_input/70 - 70% weight applied)";
            if (function_exists('logActivity')) {
                logActivity('assign_examiner_grade', "Assigned grade $examiner_grade_input/70 to project $project_id");
            }
            
        } catch (PDOException $e) {
            $db->rollBack();
            $error = "Database error: " . $e->getMessage();
            error_log("Grade assignment error: " . $e->getMessage());
        }
    }
}

// Get project details if project_id is provided
$project = null;
if (isset($_GET['project_id'])) {
    $project_id = $_GET['project_id'];
    
    try {
        $query = "SELECT p.*, u.first_name, u.last_name, at.title as available_title
                  FROM projects p 
                  JOIN users u ON p.student_id = u.user_id 
                  LEFT JOIN available_titles at ON p.title_id = at.title_id
                  WHERE p.project_id = :project_id AND p.examiner_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":project_id", $project_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching project details: " . $e->getMessage());
    }
}

// Get all assigned projects for grading
$grading_projects = [];
try {
    $query = "SELECT p.project_id, p.custom_title, at.title as available_title, u.first_name, u.last_name,
                     p.advisor_grade, p.examiner_grade, p.final_grade
              FROM projects p 
              JOIN users u ON p.student_id = u.user_id 
              LEFT JOIN available_titles at ON p.title_id = at.title_id
              WHERE p.examiner_id = :user_id AND p.status = 'under_review'
              ORDER BY p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    $grading_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching grading projects: " . $e->getMessage());
}

// Function to convert stored percentage back to 1-70 scale for display
function getExaminerGradeOutOf70($percentage) {
    return round(($percentage / 100) * 70, 1);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Grades - DKU Project System</title>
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

        .keyword-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
            margin: 2px;
            border-radius: 12px;
            display: inline-block;
        }

        .keyword-excellent { background: #d4edda; color: #155724; }
        .keyword-very-good { background: #d1ecf1; color: #0c5460; }
        .keyword-good { background: #fff3cd; color: #856404; }
        .keyword-satisfactory { background: #ffeaa7; color: #8d6e00; }
        .keyword-poor { background: #f8d7da; color: #721c24; }

        .grade-input-info {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }

        .guideline-item {
            padding: 10px 0;
            border-bottom: 1px solid #eaeaea;
        }

        .guideline-item:last-child {
            border-bottom: none;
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
                            <a class="nav-link active" href="assign_grades.php">
                                <i class="fas fa-percentage"></i> Assign Grades (70%)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="submit_results.php">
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
                            <h1 class="h2 mb-2">Assign Grades (70% Weight)</h1>
                            <p class="text-muted mb-0">Assign examination grades to student projects</p>
                            <div class="mt-3">
                                <span class="department-badge">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($department); ?> Department
                                </span>
                                <span class="badge bg-warning text-dark ms-2">
                                    <i class="fas fa-percentage me-1"></i>70% Grade Weight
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

                <!-- Projects Needing Grades -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-clock me-2 text-warning"></i>Projects Awaiting Your Grade
                        </h5>
                        <span class="badge bg-warning"><?php echo count($grading_projects); ?> Projects</span>
                    </div>
                    <div class="card-body">
                        <?php if (count($grading_projects) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Project Title</th>
                                            <th>Advisor Grade</th>
                                            <th>Your Grade</th>
                                            <th>Final Grade</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($grading_projects as $proj): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($proj['first_name'] . ' ' . $proj['last_name']); ?></div>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($proj['custom_title'] ?: ($proj['available_title'] ?? 'No Title')); ?></strong></td>
                                            <td>
                                                <?php if ($proj['advisor_grade'] > 0): ?>
                                                    <span class="badge bg-success p-2">
                                                        <?php echo getExaminerGradeOutOf70(($proj['advisor_grade'] / 30) * 100); ?>/30
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary p-2">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($proj['examiner_grade'] > 0): ?>
                                                    <span class="badge bg-info p-2">
                                                        <?php echo getExaminerGradeOutOf70($proj['examiner_grade']); ?>/70
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning p-2">Not graded</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($proj['final_grade'] > 0): ?>
                                                    <strong class="text-primary"><?php echo $proj['final_grade']; ?>%</strong>
                                                <?php else: ?>
                                                    <span class="text-muted">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="assign_grades.php?project_id=<?php echo $proj['project_id']; ?>" 
                                                   class="btn btn-success btn-sm">
                                                    <i class="fas fa-percentage"></i> Assign Grade
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                <h5>All Projects Graded</h5>
                                <p>No projects currently awaiting your grade.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($project): ?>
                <!-- Grade Assignment Form -->
                <div class="dashboard-card fade-in">
                    <div class="card-header">
                        <h5 class="card-title">
                            <i class="fas fa-percentage me-2 text-primary"></i>Assign Grade for: <?php echo htmlspecialchars($project['custom_title'] ?: ($project['available_title'] ?? 'No Title')); ?>
                        </h5>
                        <span class="badge bg-primary">Student: <?php echo htmlspecialchars($project['first_name'] . ' ' . $project['last_name']); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="grade-input-info">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-info-circle me-3 fs-4 text-primary"></i>
                                        <div>
                                            <h6 class="mb-1 fw-bold">Important: Grade Scale 1-70</h6>
                                            <p class="mb-0 small">You are assigning a grade on a <strong>1 to 70 scale</strong>. This represents your 70% contribution to the final grade. The system will automatically convert this to the appropriate percentage.</p>
                                        </div>
                                    </div>
                                </div>

                                <form method="POST">
                                    <input type="hidden" name="project_id" value="<?php echo $project['project_id']; ?>">
                                    
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Examiner Grade Input (1-70)</label>
                                        <input type="text" class="form-control form-control-lg" name="examiner_grade" 
                                               placeholder="Enter number (1-70) or keyword" 
                                               value="<?php 
                                                   if ($project['examiner_grade'] > 0) {
                                                       echo getExaminerGradeOutOf70($project['examiner_grade']);
                                                   }
                                               ?>" 
                                               required>
                                        <div class="form-text text-muted mt-2">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Enter a number <strong>between 1 and 70</strong> or use keywords like: 
                                            <span class="keyword-badge keyword-excellent">excellent</span>
                                            <span class="keyword-badge keyword-very-good">very good</span>
                                            <span class="keyword-badge keyword-good">good</span>
                                            <span class="keyword-badge keyword-satisfactory">pass</span>
                                            <span class="keyword-badge keyword-poor">fail</span>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Additional Feedback (Optional)</label>
                                        <textarea class="form-control" name="feedback" rows="3" 
                                                  placeholder="Provide additional feedback for the student..."></textarea>
                                    </div>

                                    <button type="submit" name="assign_grade" class="btn btn-success w-100 py-2">
                                        <i class="fas fa-check-circle me-2"></i> Assign Grade (1-70 Scale) & Calculate Final Score
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card bg-light">
                                    <div class="text-center">
                                        <h6 class="stat-label">Grade Preview</h6>
                                        <div class="mb-3">
                                            <small>Advisor Grade (30%)</small>
                                            <div class="h5 text-primary">
                                                <?php 
                                                if ($project['advisor_grade'] > 0) {
                                                    echo getExaminerGradeOutOf70(($project['advisor_grade'] / 30) * 100) . '/30';
                                                } else {
                                                    echo 'Pending';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <small>Your Grade (70%)</small>
                                            <div class="h5 text-info" id="previewGrade">
                                                <?php 
                                                if ($project['examiner_grade'] > 0) {
                                                    echo getExaminerGradeOutOf70($project['examiner_grade']) . '/70';
                                                } else {
                                                    echo '0/70';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <hr>
                                        <div>
                                            <small>Final Grade</small>
                                            <div class="h4 text-success" id="finalGradePreview">
                                                <?php 
                                                if ($project['advisor_grade'] > 0 && $project['examiner_grade'] > 0) {
                                                    $final = ($project['advisor_grade'] * 0.3) + ($project['examiner_grade'] * 0.7);
                                                    echo round($final, 2) . '%';
                                                } else {
                                                    echo 'Pending';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Grading Guidelines -->
                                <div class="dashboard-card mt-3">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0"><i class="fas fa-keyboard me-2 text-info"></i>Keyword Grading (1-70)</h6>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="guideline-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="keyword-badge keyword-excellent">excellent</span>
                                                    <span class="keyword-badge keyword-excellent">perfect</span>
                                                </div>
                                                <strong class="text-success">60-70</strong>
                                            </div>
                                        </div>
                                        <div class="guideline-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="keyword-badge keyword-very-good">very good</span>
                                                    <span class="keyword-badge keyword-very-good">great</span>
                                                </div>
                                                <strong class="text-primary">50-59</strong>
                                            </div>
                                        </div>
                                        <div class="guideline-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="keyword-badge keyword-good">good</span>
                                                    <span class="keyword-badge keyword-good">average</span>
                                                </div>
                                                <strong class="text-info">40-49</strong>
                                            </div>
                                        </div>
                                        <div class="guideline-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="keyword-badge keyword-satisfactory">pass</span>
                                                    <span class="keyword-badge keyword-satisfactory">adequate</span>
                                                </div>
                                                <strong class="text-warning">30-39</strong>
                                            </div>
                                        </div>
                                        <div class="guideline-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="keyword-badge keyword-poor">fail</span>
                                                    <span class="keyword-badge keyword-poor">poor</span>
                                                </div>
                                                <strong class="text-danger">1-29</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="alert alert-info mt-3">
                                    <small>
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Grading Formula:</strong><br>
                                        Final Grade = (Advisor Grade × 30%) + (Your Grade × 70%)
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Real-time validation for grade input
        document.addEventListener('DOMContentLoaded', function() {
            const gradeInput = document.querySelector('input[name="examiner_grade"]');
            
            if (gradeInput) {
                gradeInput.addEventListener('input', function() {
                    const value = this.value.trim();
                    if (value === '') return;
                    
                    // Check if it's a number
                    if (!isNaN(value)) {
                        const numValue = parseFloat(value);
                        if (numValue < 1 || numValue > 70) {
                            this.style.borderColor = '#dc3545';
                            this.style.boxShadow = '0 0 0 0.2rem rgba(220, 53, 69, 0.25)';
                        } else {
                            this.style.borderColor = '#28a745';
                            this.style.boxShadow = '0 0 0 0.2rem rgba(40, 167, 69, 0.25)';
                        }
                    } else {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                    }
                });

                gradeInput.addEventListener('focus', function() {
                    this.setAttribute('placeholder', 'Try: excellent (65), good (45), pass (35), etc.');
                });
                
                gradeInput.addEventListener('blur', function() {
                    this.setAttribute('placeholder', 'Enter number (1-70) or keyword');
                });
            }
        });
    </script>
</body>
</html>