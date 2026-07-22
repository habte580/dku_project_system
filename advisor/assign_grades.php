<?php
require_once '../config/config.php';

// Add the missing sendNotification function if not exists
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

// Add the missing updateProjectGrade function
if (!function_exists('updateProjectGrade')) {
    function updateProjectGrade($project_id) {
        global $db;
        
        try {
            // Get current grades
            $query = "SELECT advisor_grade, examiner_grade, final_grade FROM projects WHERE project_id = :project_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':project_id', $project_id);
            $stmt->execute();
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $advisor_grade = $project['advisor_grade'];
            $examiner_grade = $project['examiner_grade'];
            
            // Calculate final grade only if both grades are available
            if ($advisor_grade > 0 && $examiner_grade > 0) {
                $final_grade = ($advisor_grade * 0.3) + ($examiner_grade * 0.7);
                
                $update_query = "UPDATE projects SET final_grade = :final_grade, status = 'completed' WHERE project_id = :project_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':final_grade', $final_grade);
                $update_stmt->bindParam(':project_id', $project_id);
                return $update_stmt->execute();
            } elseif ($advisor_grade > 0 || $examiner_grade > 0) {
                // If only one grade is available, update status but not final grade
                $update_query = "UPDATE projects SET status = 'under_review' WHERE project_id = :project_id";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':project_id', $project_id);
                return $update_stmt->execute();
            }
            
            return false;
        } catch(PDOException $e) {
            error_log("Failed to update project grade: " . $e->getMessage());
            return false;
        }
    }
}

// Function to convert keyword to grade (1-30 scale for advisor)
function convertKeywordToGrade($keyword) {
    $keyword = strtolower(trim($keyword));
    
    $gradeMap = [
        // Excellent grades (25-30)
        'excellent' => 28, 'outstanding' => 29, 'perfect' => 30, 'exceptional' => 28,
        'a+' => 30, 'a' => 28,
        
        // Very good grades (20-24)
        'very good' => 23, 'verygood' => 23, 'great' => 22, 'very_good' => 23,
        'b+' => 24, 'b' => 22,
        
        // Good grades (15-19)
        'good' => 18, 'satisfactory' => 17, 'average' => 16, 'fair' => 16,
        'c+' => 19, 'c' => 17,
        
        // Passing grades (10-14)
        'pass' => 13, 'passing' => 13, 'adequate' => 12, 'sufficient' => 12,
        'd+' => 14, 'd' => 12,
        
        // Failing grades (1-9)
        'fail' => 8, 'failing' => 8, 'poor' => 7, 'unsatisfactory' => 6,
        'f' => 8, 'incomplete' => 5,
        
        // Numeric ranges
        'high' => 25, 'medium' => 16, 'low' => 9
    ];
    
    // Check if it's already a number
    if (is_numeric($keyword)) {
        $grade = floatval($keyword);
        return ($grade >= 1 && $grade <= 30) ? $grade : false;
    }
    
    // Check for keyword matches
    if (isset($gradeMap[$keyword])) {
        return $gradeMap[$keyword];
    }
    
    return false;
}

// Function to validate advisor grade (1-30 only)
function validateAdvisorGrade($grade) {
    if (!is_numeric($grade)) {
        return false;
    }
    
    $grade = floatval($grade);
    return ($grade >= 1 && $grade <= 30);
}

checkRole(['advisor']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Define the select query separately to avoid variable conflicts
$select_query = "SELECT p.*, u.first_name, u.last_name, u.username, u.email,
                 at.title as available_title
          FROM projects p 
          JOIN users u ON p.student_id = u.user_id 
          LEFT JOIN available_titles at ON p.title_id = at.title_id
          WHERE p.project_id = :project_id AND p.advisor_id = :advisor_id";

// Get project details
$project_id = $_GET['project_id'] ?? 0;
$stmt = $db->prepare($select_query);
$stmt->bindParam(":project_id", $project_id);
$stmt->bindParam(":advisor_id", $user_id);
$stmt->execute();
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header("Location: review_projects.php");
    exit;
}

// Handle grade submission
if ($_POST && isset($_POST['assign_grade'])) {
    $grade_input = $_POST['advisor_grade'];
    $comments = $_POST['comments'];
    
    // Validate the grade input first
    if (validateAdvisorGrade($grade_input)) {
        // If it's a valid number between 1-30, use it directly
        $advisor_grade = floatval($grade_input);
    } else {
        // Try to convert keyword to grade
        $advisor_grade = convertKeywordToGrade($grade_input);
    }
    
    if ($advisor_grade === false) {
        $error = "Invalid grade input! Please enter a number between 1 and 30 or use keywords like 'excellent', 'good', 'pass', etc.";
    } elseif ($advisor_grade < 1 || $advisor_grade > 30) {
        $error = "Grade must be between 1 and 30! This represents your 30% contribution to the final grade.";
    } else {
        // Calculate the percentage equivalent for storage (out of 100)
        $advisor_grade_percentage = ($advisor_grade / 30) * 100;
        
        // Update project grade
        $update_query = "UPDATE projects SET advisor_grade = :advisor_grade, status = 'under_review' WHERE project_id = :project_id";
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(":advisor_grade", $advisor_grade_percentage);
        $stmt->bindParam(":project_id", $project_id);
        
        if ($stmt->execute()) {
            // Add comment if provided
            if (!empty($comments)) {
                $comment_query = "INSERT INTO comments (project_id, user_id, comment_type, comment_text) 
                          VALUES (:project_id, :user_id, 'advisor_feedback', :comment_text)";
                $comment_stmt = $db->prepare($comment_query);
                $comment_stmt->bindParam(":project_id", $project_id);
                $comment_stmt->bindParam(":user_id", $user_id);
                $comment_stmt->bindParam(":comment_text", $comments);
                $comment_stmt->execute();
            }
            
            $success = "Grade assigned successfully! ($advisor_grade/30 - 30% weight applied)";
            logActivity('assign_advisor_grade', "Assigned grade $advisor_grade/30 to project $project_id");
            
            // Send notification to student
            sendNotification($project['student_id'], "Your advisor has assigned a grade of $advisor_grade/30 to your project (30% weight).");
            
            // Update final grade if examiner has also graded
            updateProjectGrade($project_id);
            
            // Refresh project data using the original select query
            $stmt = $db->prepare($select_query);
            $stmt->bindParam(":project_id", $project_id);
            $stmt->bindParam(":advisor_id", $user_id);
            $stmt->execute();
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Error assigning grade!";
        }
    }
}

// Get existing comments for this project
$comments_query = "SELECT c.*, u.first_name, u.last_name 
                   FROM comments c 
                   JOIN users u ON c.user_id = u.user_id 
                   WHERE c.project_id = :project_id 
                   ORDER BY c.commented_on DESC";
$comments_stmt = $db->prepare($comments_query);
$comments_stmt->bindParam(":project_id", $project_id);
$comments_stmt->execute();
$existing_comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to convert stored percentage back to 1-30 scale for display
function getAdvisorGradeOutOf30($percentage) {
    return round(($percentage / 100) * 30, 1);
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
            padding: 10px 20px;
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
            padding: 10px 20px;
            font-weight: 500;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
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

        .grading-section {
            background: linear-gradient(135deg, #f8f9ff, #f0f2ff);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-blue);
        }

        .guideline-item {
            padding: 10px 0;
            border-bottom: 1px solid #eaeaea;
        }

        .guideline-item:last-child {
            border-bottom: none;
        }

        .progress {
            height: 8px;
            border-radius: 4px;
        }

        .grade-display {
            font-size: 3rem;
            font-weight: 700;
            text-align: center;
            margin: 20px 0;
        }

        .grade-excellent { color: #28a745; }
        .grade-very-good { color: #17a2b8; }
        .grade-good { color: #ffc107; }
        .grade-satisfactory { color: #fd7e14; }
        .grade-poor { color: #dc3545; }

        .comment-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid var(--light-blue);
        }

        .comment-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 10px;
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
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #2196f3;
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
                            <a class="nav-link active" href="assign_grades.php">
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
                            <h1 class="h3 mb-1">Assign Grade (30% Weight)</h1>
                            <p class="text-muted mb-0">Evaluate student project - Use numbers (1-30) or keywords</p>
                            <span class="badge bg-warning mt-2">Advisor Evaluation - 30% Weight</span>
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
                    <div class="col-lg-8">
                        <!-- Project Details -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-file-alt me-2 text-primary"></i>Project Details</h5>
                            </div>
                            <div class="card-body">
                                <table class="table">
                                    <tr>
                                        <th width="30%">Student:</th>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-3" style="width: 45px; height: 45px;">
                                                    <?php echo strtoupper(substr($project['first_name'], 0, 1) . substr($project['last_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold fs-6"><?php echo $project['first_name'] . ' ' . $project['last_name']; ?></div>
                                                    <small class="text-muted">@<?php echo $project['username']; ?> • <?php echo $project['email']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Project Title:</th>
                                        <td><strong class="text-primary fs-6"><?php echo $project['custom_title'] ?: $project['available_title']; ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th>Project Type:</th>
                                        <td>
                                            <span class="project-status-badge bg-<?php echo $project['project_type'] == 'project' ? 'primary' : 'info'; ?>">
                                                <i class="fas fa-<?php echo $project['project_type'] == 'project' ? 'project-diagram' : 'flask'; ?> me-1"></i>
                                                <?php echo ucfirst($project['project_type']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Current Status:</th>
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
                                                <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php if ($project['advisor_grade'] > 0): ?>
                                    <tr>
                                        <th>Current Grade:</th>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php
                                                $current_grade_out_of_30 = getAdvisorGradeOutOf30($project['advisor_grade']);
                                                $grade_class = '';
                                                if ($current_grade_out_of_30 >= 25) $grade_class = 'grade-excellent';
                                                elseif ($current_grade_out_of_30 >= 20) $grade_class = 'grade-very-good';
                                                elseif ($current_grade_out_of_30 >= 15) $grade_class = 'grade-good';
                                                elseif ($current_grade_out_of_30 >= 10) $grade_class = 'grade-satisfactory';
                                                else $grade_class = 'grade-poor';
                                                ?>
                                                <span class="fw-bold fs-4 me-3 <?php echo $grade_class; ?>"><?php echo $current_grade_out_of_30; ?>/30</span>
                                                <div class="progress flex-grow-1">
                                                    <div class="progress-bar bg-success" role="progressbar" 
                                                         style="width: <?php echo ($current_grade_out_of_30 / 30) * 100; ?>%"></div>
                                                </div>
                                            </div>
                                            <small class="text-muted">Equivalent to <?php echo round($project['advisor_grade'], 1); ?>% of your 30% contribution</small>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                                
                                <?php if ($project['description']): ?>
                                <div class="mt-4">
                                    <h6 class="fw-bold text-primary">Project Description:</h6>
                                    <p class="text-muted"><?php echo $project['description']; ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Grade Assignment Form -->
                        <div class="grading-section">
                            <h4 class="mb-4"><i class="fas fa-percentage me-2 text-success"></i>Assign Grade (1-30 Scale)</h4>
                            
                            <div class="grade-input-info">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle me-3 fs-4 text-primary"></i>
                                    <div>
                                        <h6 class="mb-1 fw-bold">Important: Grade Scale 1-30</h6>
                                        <p class="mb-0 small">You are assigning a grade on a <strong>1 to 30 scale</strong>. This represents your 30% contribution to the final grade. The system will automatically convert this to the appropriate percentage.</p>
                                    </div>
                                </div>
                            </div>

                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label fw-bold">Grade Input (1-30)</label>
                                        <input type="text" class="form-control form-control-lg" name="advisor_grade" 
                                               placeholder="Enter number (1-30) or keyword" 
                                               value="<?php 
                                                   if ($project['advisor_grade'] > 0) {
                                                       echo getAdvisorGradeOutOf30($project['advisor_grade']);
                                                   }
                                               ?>" 
                                               required>
                                        <div class="form-text text-muted mt-2">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Enter a number <strong>between 1 and 30</strong> or use keywords like: 
                                            <span class="keyword-badge keyword-excellent">excellent</span>
                                            <span class="keyword-badge keyword-very-good">very good</span>
                                            <span class="keyword-badge keyword-good">good</span>
                                            <span class="keyword-badge keyword-satisfactory">pass</span>
                                            <span class="keyword-badge keyword-poor">fail</span>
                                        </div>
                                    </div>
                                    <div class="col-md-12 mb-4">
                                        <label class="form-label fw-bold">Comments & Feedback</label>
                                        <textarea class="form-control" name="comments" rows="5" 
                                                  placeholder="Provide constructive feedback for the student..."><?php 
                                            // Get the latest advisor comment if exists
                                            $latest_comment = '';
                                            foreach ($existing_comments as $comment) {
                                                if ($comment['user_id'] == $user_id && $comment['comment_type'] == 'advisor_feedback') {
                                                    $latest_comment = $comment['comment_text'];
                                                    break;
                                                }
                                            }
                                            echo $latest_comment;
                                        ?></textarea>
                                        <div class="form-text text-muted mt-2">
                                            <i class="fas fa-lightbulb me-1"></i>
                                            Your feedback will help the student improve their work.
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end gap-3">
                                    <a href="review_projects.php" class="btn btn-outline-secondary px-4">
                                        <i class="fas fa-arrow-left me-2"></i> Back to Projects
                                    </a>
                                    <button type="submit" name="assign_grade" class="btn btn-success px-4">
                                        <i class="fas fa-percentage me-2"></i> Assign Grade (1-30 Scale)
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Previous Comments -->
                        <?php if (count($existing_comments) > 0): ?>
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-comments me-2 text-info"></i>Previous Feedback</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($existing_comments as $comment): ?>
                                <div class="comment-card">
                                    <div class="comment-header">
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-2" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                                <?php echo strtoupper(substr($comment['first_name'], 0, 1) . substr($comment['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo $comment['first_name'] . ' ' . $comment['last_name']; ?></div>
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y g:i A', strtotime($comment['commented_on'])); ?>
                                                    • <?php echo ucfirst(str_replace('_', ' ', $comment['comment_type'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="comment-text">
                                        <?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Grading Guidelines -->
                    <div class="col-lg-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-keyboard me-2 text-info"></i>Keyword Grading (1-30 Scale)</h5>
                            </div>
                            <div class="card-body">
                                <h6 class="fw-bold mb-3 text-primary">Supported Keywords:</h6>
                                
                                <div class="guideline-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="keyword-badge keyword-excellent">excellent</span>
                                            <span class="keyword-badge keyword-excellent">outstanding</span>
                                            <span class="keyword-badge keyword-excellent">perfect</span>
                                        </div>
                                        <strong class="text-success">25-30</strong>
                                    </div>
                                    <small class="text-muted d-block mt-1">Outstanding quality in all aspects</small>
                                </div>
                                
                                <div class="guideline-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="keyword-badge keyword-very-good">very good</span>
                                            <span class="keyword-badge keyword-very-good">great</span>
                                            <span class="keyword-badge keyword-very-good">verygood</span>
                                        </div>
                                        <strong class="text-primary">20-24</strong>
                                    </div>
                                    <small class="text-muted d-block mt-1">High quality with minor improvements needed</small>
                                </div>
                                
                                <div class="guideline-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="keyword-badge keyword-good">good</span>
                                            <span class="keyword-badge keyword-good">satisfactory</span>
                                            <span class="keyword-badge keyword-good">average</span>
                                        </div>
                                        <strong class="text-info">15-19</strong>
                                    </div>
                                    <small class="text-muted d-block mt-1">Solid work meeting all requirements</small>
                                </div>
                                
                                <div class="guideline-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="keyword-badge keyword-satisfactory">pass</span>
                                            <span class="keyword-badge keyword-satisfactory">adequate</span>
                                            <span class="keyword-badge keyword-satisfactory">sufficient</span>
                                        </div>
                                        <strong class="text-warning">10-14</strong>
                                    </div>
                                    <small class="text-muted d-block mt-1">Meets basic requirements</small>
                                </div>
                                
                                <div class="guideline-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="keyword-badge keyword-poor">fail</span>
                                            <span class="keyword-badge keyword-poor">poor</span>
                                            <span class="keyword-badge keyword-poor">failing</span>
                                        </div>
                                        <strong class="text-danger">1-9</strong>
                                    </div>
                                    <small class="text-muted d-block mt-1">Does not meet expectations</small>
                                </div>

                                <hr class="my-4">
                                
                                <h6 class="fw-bold mb-3 text-primary">Letter Grades:</h6>
                                <div class="row text-center">
                                    <div class="col-4 mb-2">
                                        <span class="keyword-badge keyword-excellent">A / A+</span>
                                        <div class="small text-muted">27-30</div>
                                    </div>
                                    <div class="col-4 mb-2">
                                        <span class="keyword-badge keyword-very-good">B / B+</span>
                                        <div class="small text-muted">22-26</div>
                                    </div>
                                    <div class="col-4 mb-2">
                                        <span class="keyword-badge keyword-good">C / C+</span>
                                        <div class="small text-muted">17-21</div>
                                    </div>
                                    <div class="col-4 mb-2">
                                        <span class="keyword-badge keyword-satisfactory">D / D+</span>
                                        <div class="small text-muted">12-16</div>
                                    </div>
                                    <div class="col-4 mb-2">
                                        <span class="keyword-badge keyword-poor">F</span>
                                        <div class="small text-muted">1-11</div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-warning mt-3">
                                    <div class="d-flex">
                                        <i class="fas fa-lightbulb me-2 mt-1 text-warning"></i>
                                        <div class="small">
                                            <strong>Important:</strong> You must enter grades between <strong>1 and 30</strong> only. 
                                            This represents your 30% contribution to the final grade.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Grade Weight Information -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="card-title"><i class="fas fa-scale-balanced me-2 text-success"></i>Grade Weight System</h5>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-4">
                                    <div class="grade-display grade-very-good">1-30</div>
                                    <p class="text-muted">Your grade scale: 1 to 30 points</p>
                                </div>
                                
                                <div class="mb-3">
                                    <h6 class="fw-bold text-primary mb-3">How it works:</h6>
                                    <div class="small">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Your assigned grade (1-30):</span>
                                            <span class="fw-bold">X/30</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Converted to percentage:</span>
                                            <span class="fw-bold">(X ÷ 30) × 100</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Applied 30% weight:</span>
                                            <span class="fw-bold">(X ÷ 30) × 30</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Final contribution:</span>
                                            <span class="fw-bold text-success">X points</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="progress mb-3">
                                    <div class="progress-bar bg-success" style="width: 30%">Advisor (30%)</div>
                                    <div class="progress-bar bg-info" style="width: 70%">Examiner (70%)</div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    The final grade is calculated as: (Your Grade) + (Examiner Grade × 0.7)
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animation for form elements
        document.addEventListener('DOMContentLoaded', function() {
            const formElements = document.querySelectorAll('.form-control');
            formElements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(10px)';
                
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Grade input validation and suggestions
            const gradeInput = document.querySelector('input[name="advisor_grade"]');
            if (gradeInput) {
                gradeInput.addEventListener('focus', function() {
                    this.setAttribute('placeholder', 'Try: excellent (28), good (18), pass (13), etc.');
                });
                
                gradeInput.addEventListener('blur', function() {
                    this.setAttribute('placeholder', 'Enter number (1-30) or keyword');
                });

                // Real-time validation
                gradeInput.addEventListener('input', function() {
                    const value = this.value.trim();
                    if (value === '') return;
                    
                    // Check if it's a number
                    if (!isNaN(value)) {
                        const numValue = parseFloat(value);
                        if (numValue < 1 || numValue > 30) {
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
            }
        });
    </script>
</body>
</html>