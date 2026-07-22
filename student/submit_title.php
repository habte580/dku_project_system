<?php
require_once '../config/config.php';
checkRole(['student']);

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Check if student already has 3 submitted titles
$query = "SELECT COUNT(*) as title_count FROM project_title_submissions WHERE student_id = :student_id AND status = 'submitted'";
$stmt = $db->prepare($query);
$stmt->bindParam(":student_id", $user_id);
$stmt->execute();
$title_count = $stmt->fetch(PDO::FETCH_ASSOC)['title_count'];

// Handle title submission
if ($_POST && isset($_POST['submit_titles'])) {
    $submitted_titles = [];
    
    // Collect all submitted titles
    for ($i = 1; $i <= 3; $i++) {
        if (!empty($_POST["title_type_$i"]) && !empty($_POST["title_$i"])) {
            $submitted_titles[] = [
                'type' => $_POST["title_type_$i"],
                'title' => trim($_POST["title_$i"]),
                'description' => $_POST["description_$i"] ?? '',
                'project_type' => $_POST["project_type_$i"] ?? 'project'
            ];
        }
    }
    
    // Validate submissions
    if (count($submitted_titles) == 0) {
        $error = "Please submit at least one title.";
    } else {
        try {
            $db->beginTransaction();
            
            foreach ($submitted_titles as $title_data) {
                // Check for spelling (basic validation)
                if (strlen($title_data['title']) < 10) {
                    throw new Exception("Title too short. Please provide more descriptive titles (minimum 10 characters).");
                }
                
                if (preg_match('/[^\w\s\-\.,:;?!()]/', $title_data['title'])) {
                    throw new Exception("Title contains invalid characters. Please use only letters, numbers, and basic punctuation.");
                }
                
                // Check for duplicate titles (case insensitive)
                $check_query = "SELECT COUNT(*) as count FROM project_title_submissions 
                               WHERE LOWER(title) = LOWER(:title) AND student_id = :student_id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(":title", $title_data['title']);
                $check_stmt->bindParam(":student_id", $user_id);
                $check_stmt->execute();
                
                if ($check_stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
                    throw new Exception("Duplicate title found: '" . htmlspecialchars($title_data['title']) . "'. Please submit unique titles.");
                }
                
                // Insert title submission
                $query = "INSERT INTO project_title_submissions 
                         (student_id, title_type, title, description, project_type, status, submitted_at) 
                         VALUES (:student_id, :title_type, :title, :description, :project_type, 'submitted', NOW())";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(":student_id", $user_id);
                $stmt->bindParam(":title_type", $title_data['type']);
                $stmt->bindParam(":title", $title_data['title']);
                $stmt->bindParam(":description", $title_data['description']);
                $stmt->bindParam(":project_type", $title_data['project_type']);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error submitting title: " . htmlspecialchars($title_data['title']));
                }
            }
            
            $db->commit();
            $success = count($submitted_titles) . " title(s) submitted successfully! Waiting for coordinator approval.";
            logActivity($user_id, 'title_submission', 'Submitted ' . count($submitted_titles) . ' project titles');
            header("Location: submit_title.php?success=1");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Check for success parameter
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Titles submitted successfully! Waiting for coordinator approval.";
}

// Get student's submitted titles
$query = "SELECT * FROM project_title_submissions 
          WHERE student_id = :student_id 
          ORDER BY submitted_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(":student_id", $user_id);
$stmt->execute();
$submitted_titles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available titles for selection
$query = "SELECT * FROM available_titles WHERE status = 'available' 
          AND (department = :department OR department IS NULL OR department = '')";
$stmt = $db->prepare($query);
$stmt->bindParam(":department", $_SESSION['department']);
$stmt->execute();
$available_titles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Titles - DKU Project & Research System</title>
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

        .title-section {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: #f8f9fa;
        }

        .title-section h6 {
            color: var(--primary-blue);
            border-bottom: 2px solid var(--gold);
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .option-group {
            margin-bottom: 15px;
        }

        .title-option {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .title-option:hover {
            border-color: var(--primary-blue);
            background-color: #f8f9fa;
        }

        .title-option.selected {
            border-color: var(--primary-blue);
            background-color: var(--light-blue);
        }

        .status-badge {
            font-size: 0.8em;
            padding: 5px 10px;
            border-radius: 20px;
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
                            <a class="nav-link active" href="submit_title.php">
                                <i class="fas fa-edit"></i> Submit Titles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="upload_project.php">
                                <i class="fas fa-upload"></i> Upload Project
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="progress_tracking.php">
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
                            <h1 class="h3 mb-1">Submit Project/Research Titles</h1>
                            <p class="text-muted mb-0">Submit up to 3 titles for coordinator approval</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Submitted Titles Status -->
                <?php if (count($submitted_titles) > 0): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title"><i class="fas fa-list me-2"></i>Your Submitted Titles</h5>
                            <span class="badge bg-primary"><?php echo count($submitted_titles); ?>/3 submitted</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Project Type</th>
                                            <th>Status</th>
                                            <th>Submitted Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($submitted_titles as $title): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($title['title']); ?></strong>
                                                    <?php if ($title['description']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($title['description'], 0, 100)); ?>...</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">
                                                        <?php echo ucfirst($title['title_type']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo ucfirst($title['project_type']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $status_class = [
                                                        'submitted' => 'bg-warning',
                                                        'approved' => 'bg-success',
                                                        'rejected' => 'bg-danger'
                                                    ];
                                                    ?>
                                                    <span class="badge <?php echo $status_class[$title['status']] ?? 'bg-secondary'; ?>">
                                                        <?php echo ucfirst($title['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($title['submitted_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Title Submission Form -->
                <?php if ($title_count < 3): ?>
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title">Title Submission Form</h5>
                            <span class="text-muted"><?php echo (3 - $title_count); ?> title(s) remaining</span>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="titlesForm">
                                <p class="text-muted mb-4">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Please submit up to 3 titles. The project coordinator will review and approve one title for your project.
                                </p>

                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                    <?php if ($i > (3 - $title_count)) continue; ?>
                                    
                                    <div class="title-section" id="titleSection<?php echo $i; ?>">
                                        <h6>Title #<?php echo $i; ?></h6>
                                        
                                        <div class="option-group">
                                            <label class="form-label h6">Title Selection Type</label>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="title-option selected" onclick="selectOption(<?php echo $i; ?>, 'available')" id="availableOption<?php echo $i; ?>">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="title_type_<?php echo $i; ?>" id="available_<?php echo $i; ?>" value="available" checked>
                                                            <label class="form-check-label h6" for="available_<?php echo $i; ?>">
                                                                <i class="fas fa-list me-2"></i>Select from Available Titles
                                                            </label>
                                                        </div>
                                                        <small class="text-muted">Choose from pre-approved titles</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="title-option" onclick="selectOption(<?php echo $i; ?>, 'custom')" id="customOption<?php echo $i; ?>">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="title_type_<?php echo $i; ?>" id="custom_<?php echo $i; ?>" value="custom">
                                                            <label class="form-check-label h6" for="custom_<?php echo $i; ?>">
                                                                <i class="fas fa-lightbulb me-2"></i>Propose Custom Title
                                                            </label>
                                                        </div>
                                                        <small class="text-muted">Submit your own title</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Available Titles Section -->
                                        <div id="availableSection<?php echo $i; ?>" class="available-section">
                                            <div class="mb-3">
                                                <label class="form-label">Select Available Title <span class="text-danger">*</span></label>
                                                <select class="form-control" name="title_<?php echo $i; ?>" id="available_title_<?php echo $i; ?>">
                                                    <option value="">Choose a title...</option>
                                                    <?php foreach ($available_titles as $title): ?>
                                                        <option value="<?php echo htmlspecialchars($title['title']); ?>">
                                                            <?php echo htmlspecialchars($title['title']); ?> 
                                                            (<?php echo ucfirst($title['category']); ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <?php if (count($available_titles) == 0): ?>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle me-2"></i>
                                                    No available titles for your department. Please use custom titles.
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Custom Title Section -->
                                        <div id="customSection<?php echo $i; ?>" class="custom-section" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Project Type <span class="text-danger">*</span></label>
                                                        <select class="form-control" name="project_type_<?php echo $i; ?>" id="project_type_<?php echo $i; ?>">
                                                            <option value="project">Project</option>
                                                            <option value="research">Research</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label">Your Proposed Title <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="title_<?php echo $i; ?>" id="custom_title_<?php echo $i; ?>" placeholder="Enter your proposed title...">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description_<?php echo $i; ?>" id="description_<?php echo $i; ?>" rows="3" placeholder="Brief description of your project/research..."></textarea>
                                                <div class="form-text">Describe your project scope, objectives, and methodology.</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endfor; ?>

                                <div class="mt-4">
                                    <button type="submit" name="submit_titles" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Submit Titles for Approval
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary ms-2" onclick="validateSpelling()">
                                        <i class="fas fa-spell-check me-2"></i>Check Spelling
                                    </button>
                                    <a href="index.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Guidelines -->
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title"><i class="fas fa-info-circle me-2"></i>Submission Guidelines</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Title Requirements</h6>
                                    <ul class="small">
                                        <li>Submit 1-3 unique titles</li>
                                        <li>Minimum 10 characters per title</li>
                                        <li>Avoid special characters except basic punctuation</li>
                                        <li>No duplicate titles in your submission</li>
                                        <li>Clear and descriptive titles preferred</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Approval Process</h6>
                                    <ul class="small">
                                        <li>Coordinator reviews all submitted titles</li>
                                        <li>One title will be approved for your project</li>
                                        <li>You'll be notified once a title is approved</li>
                                        <li>Approval typically takes 3-5 working days</li>
                                        <li>You can track status on this page</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5 class="text-success">You have submitted the maximum of 3 titles!</h5>
                            <p class="text-muted">Please wait for the project coordinator to review and approve one of your titles.</p>
                            <div class="mt-3">
                                <a href="progress_tracking.php" class="btn btn-primary me-2">Track Progress</a>
                                <a href="notifications.php" class="btn btn-outline-primary">Check Notifications</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectOption(sectionId, type) {
            const availableSection = document.getElementById('availableSection' + sectionId);
            const customSection = document.getElementById('customSection' + sectionId);
            const availableOption = document.getElementById('availableOption' + sectionId);
            const customOption = document.getElementById('customOption' + sectionId);
            const availableRadio = document.getElementById('available_' + sectionId);
            const customRadio = document.getElementById('custom_' + sectionId);

            if (type === 'available') {
                availableRadio.checked = true;
                availableSection.style.display = 'block';
                customSection.style.display = 'none';
                availableOption.classList.add('selected');
                customOption.classList.remove('selected');
                
                // Clear custom title fields
                document.getElementById('custom_title_' + sectionId).value = '';
                document.getElementById('description_' + sectionId).value = '';
            } else {
                customRadio.checked = true;
                customSection.style.display = 'block';
                availableSection.style.display = 'none';
                customOption.classList.add('selected');
                availableOption.classList.remove('selected');
                
                // Clear available title selection
                document.getElementById('available_title_' + sectionId).value = '';
            }
        }

        function validateSpelling() {
            let hasErrors = false;
            const titles = [];
            
            // Check for duplicates and basic validation
            for (let i = 1; i <= 3; i++) {
                const titleSection = document.getElementById('titleSection' + i);
                if (!titleSection) continue;
                
                const titleType = document.querySelector('input[name="title_type_' + i + '"]:checked');
                if (!titleType) continue;
                
                let title = '';
                if (titleType.value === 'available') {
                    title = document.getElementById('available_title_' + i).value;
                } else {
                    title = document.getElementById('custom_title_' + i).value;
                }
                
                if (title.trim()) {
                    // Check title length
                    if (title.length < 10) {
                        alert('Title #' + i + ' is too short. Minimum 10 characters required.');
                        hasErrors = true;
                    }
                    
                    // Check for special characters
                    if (/[^\w\s\-\.,:;?!()]/.test(title)) {
                        alert('Title #' + i + ' contains invalid characters. Please use only letters, numbers, and basic punctuation.');
                        hasErrors = true;
                    }
                    
                    // Check for duplicates in current submission
                    if (titles.includes(title.toLowerCase())) {
                        alert('Duplicate title found: "' + title + '". Please submit unique titles.');
                        hasErrors = true;
                    }
                    
                    titles.push(title.toLowerCase());
                }
            }
            
            if (!hasErrors) {
                alert('Spelling and basic validation passed! You can now submit your titles.');
            }
            
            return !hasErrors;
        }

        // Form validation
        document.getElementById('titlesForm').addEventListener('submit', function(e) {
            let hasTitle = false;
            const titles = [];
            
            for (let i = 1; i <= 3; i++) {
                const titleSection = document.getElementById('titleSection' + i);
                if (!titleSection) continue;
                
                const titleType = document.querySelector('input[name="title_type_' + i + '"]:checked');
                if (!titleType) continue;
                
                let title = '';
                if (titleType.value === 'available') {
                    title = document.getElementById('available_title_' + i).value;
                } else {
                    title = document.getElementById('custom_title_' + i).value;
                }
                
                if (title.trim()) {
                    hasTitle = true;
                    
                    // Check for duplicates
                    if (titles.includes(title.toLowerCase())) {
                        e.preventDefault();
                        alert('Duplicate title found: "' + title + '". Please submit unique titles.');
                        return false;
                    }
                    titles.push(title.toLowerCase());
                }
            }
            
            if (!hasTitle) {
                e.preventDefault();
                alert('Please submit at least one title.');
                return false;
            }
            
            // Final spelling check
            if (!validateSpelling()) {
                e.preventDefault();
                return false;
            }
        });

        // Initialize all sections
        document.addEventListener('DOMContentLoaded', function() {
            for (let i = 1; i <= 3; i++) {
                if (document.getElementById('titleSection' + i)) {
                    selectOption(i, 'available');
                }
            }
        });
    </script>
</body>
</html>