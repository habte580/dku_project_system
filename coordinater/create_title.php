<?php
require_once '../config/config.php';
checkRole(['coordinator']);

// Ensure session is started and variables are set
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize variables with default values
$user_id = $_SESSION['user_id'] ?? 0;
$department = $_SESSION['department'] ?? 'Unknown Department';
$first_name = $_SESSION['first_name'] ?? 'User';
$last_name = $_SESSION['last_name'] ?? '';
$success = '';
$error = '';

// Validation functions
function validateTitle($title) {
    // Title should be 10-200 characters, allow letters, numbers, spaces, and common punctuation
    return preg_match('/^[a-zA-Z0-9\s\-\.,:;!?()&+]{10,200}$/', $title);
}

function validateDescription($description) {
    // Description should be 50-1000 characters, allow letters, numbers, spaces, and common punctuation
    if (strlen($description) < 50 || strlen($description) > 1000) {
        return false;
    }
    // Check for reasonable word count (at least 10 words)
    $wordCount = str_word_count($description);
    return $wordCount >= 10 && $wordCount <= 200;
}

function validateCategory($category) {
    $valid_categories = ['project', 'research'];
    return in_array($category, $valid_categories);
}

function sanitizeText($text) {
    // Remove extra whitespace and sanitize
    $text = trim($text);
    $text = preg_replace('/\s+/', ' ', $text); // Replace multiple spaces with single space
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

if ($_POST) {
    $title = sanitizeText($_POST['title'] ?? '');
    $description = sanitizeText($_POST['description'] ?? '');
    $category = $_POST['category'] ?? '';
    
    // Server-side validation
    $errors = [];
    
    if (!validateTitle($title)) {
        $errors[] = "Title must be 10-200 characters long and contain only letters, numbers, spaces, and basic punctuation.";
    }
    
    if (!validateCategory($category)) {
        $errors[] = "Please select a valid category.";
    }
    
    if (!validateDescription($description)) {
        $errors[] = "Description must be 50-1000 characters long and contain at least 10 words (maximum 200 words).";
    }
    
    // Check for duplicate titles in the same department
    if (empty($errors)) {
        try {
            $check_query = "SELECT title_id FROM available_titles WHERE title = :title AND department = :department";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(":title", $title);
            $check_stmt->bindParam(":department", $department);
            $check_stmt->execute();
            
            if ($check_stmt->fetch()) {
                $errors[] = "A title with this name already exists in your department. Please choose a different title.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error while checking for duplicates.";
            error_log("Duplicate check error: " . $e->getMessage());
        }
    }
    
    if (empty($errors)) {
        try {
            $query = "INSERT INTO available_titles (title, description, category, department, created_by) 
                      VALUES (:title, :description, :category, :department, :created_by)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":title", $title);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":category", $category);
            $stmt->bindParam(":department", $department);
            $stmt->bindParam(":created_by", $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Title created successfully and made available for students!";
                if (function_exists('logActivity')) {
                    logActivity('create_title', "Created new available title: $title");
                }
            } else {
                $_SESSION['error'] = "Error creating title!";
            }
            
            header("Location: manage_titles.php");
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("Create title error: " . $e->getMessage());
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Title - DKU Project System</title>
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

        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: none;
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 0;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-weight: 600;
            color: var(--primary-blue);
            margin: 0;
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

        .form-control {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .form-control.is-invalid {
            border-color: #dc3545;
        }

        .form-control.is-valid {
            border-color: #198754;
        }

        .invalid-feedback {
            display: none;
            font-size: 0.875rem;
            color: #dc3545;
        }

        .was-validated .form-control:invalid ~ .invalid-feedback,
        .form-control.is-invalid ~ .invalid-feedback {
            display: block;
        }

        .valid-feedback {
            display: none;
            font-size: 0.875rem;
            color: #198754;
        }

        .was-validated .form-control:valid ~ .valid-feedback,
        .form-control.is-valid ~ .valid-feedback {
            display: block;
        }

        .character-count {
            font-size: 0.75rem;
            text-align: right;
            margin-top: 4px;
        }

        .character-count.warning {
            color: #ffc107;
        }

        .character-count.danger {
            color: #dc3545;
        }

        .character-count.success {
            color: #198754;
        }

        .word-count {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 4px;
        }

        .alert {
            border-radius: 8px;
            border: none;
        }

        .validation-hint {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 4px;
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
                        <h4><i class="fas fa-user-tie me-2"></i>Coordinator</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assign_advisors.php">
                                <i class="fas fa-user-check"></i> Assign Advisors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="create_schedule.php">
                                <i class="fas fa-calendar-alt"></i> Create Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="create_title.php">
                                <i class="fas fa-plus-circle"></i> Create Title
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_titles.php">
                                <i class="fas fa-edit"></i> Manage Titles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_pro_rease.php">
                                <i class="fas fa-tasks"></i> Manage Projects
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_commint.php">
                                <i class="fas fa-users"></i> Manage Committee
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Create New Available Title</h1>
                    <span class="badge bg-primary"><?php echo htmlspecialchars($department); ?> Department</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Create New Title</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="titleForm" novalidate>
                                    <div class="mb-3">
                                        <label class="form-label">Title *</label>
                                        <input type="text" class="form-control" name="title" id="title" required 
                                               pattern="[a-zA-Z0-9\s\-\.,:;!?()&+]{10,200}"
                                               placeholder="Enter a descriptive title for students (10-200 characters)..."
                                               maxlength="200">
                                        <div class="invalid-feedback">
                                            Title must be 10-200 characters long and contain only letters, numbers, spaces, hyphens, and basic punctuation.
                                        </div>
                                        <div class="valid-feedback">
                                            Title looks good!
                                        </div>
                                        <div class="character-count" id="titleCount">
                                            <span id="titleLength">0</span>/200 characters
                                        </div>
                                        <div class="validation-hint">
                                            Allowed characters: letters, numbers, spaces, - . , : ; ! ? ( ) & +
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Category *</label>
                                        <select class="form-control" name="category" id="category" required>
                                            <option value="">Select Category</option>
                                            <option value="project">Project</option>
                                            <option value="research">Research</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Please select a category.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Description *</label>
                                        <textarea class="form-control" name="description" id="description" rows="6" 
                                                  required placeholder="Provide a detailed description of what this title entails (50-1000 characters, 10-200 words)..."
                                                  maxlength="1000"></textarea>
                                        <div class="invalid-feedback">
                                            Description must be 50-1000 characters long and contain at least 10 words (maximum 200 words).
                                        </div>
                                        <div class="valid-feedback">
                                            Description meets requirements!
                                        </div>
                                        <div class="character-count" id="descCount">
                                            <span id="descLength">0</span>/1000 characters
                                        </div>
                                        <div class="word-count" id="wordCount">
                                            <span id="wordCountNum">0</span> words (10-200 words required)
                                        </div>
                                        <div class="validation-hint">
                                            Provide enough detail for students to understand the scope, requirements, and objectives.
                                        </div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-plus-circle"></i> Create Title
                                    </button>
                                    <a href="manage_titles.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0">Tips for Good Titles</h6>
                            </div>
                            <div class="card-body">
                                <ul class="small">
                                    <li><strong>Be Specific:</strong> "Web-based Inventory Management System" vs "Inventory System"</li>
                                    <li><strong>Include Technology:</strong> Mention key technologies like "React", "Python", "Machine Learning"</li>
                                    <li><strong>Define Scope:</strong> Clearly state what the project/research will accomplish</li>
                                    <li><strong>Use Proper Grammar:</strong> Check spelling and punctuation</li>
                                    <li><strong>Be Concise:</strong> Avoid unnecessary words while being descriptive</li>
                                    <li><strong>Current Trends:</strong> Consider modern technologies and methodologies</li>
                                </ul>
                                
                                <div class="alert alert-warning mt-3">
                                    <small>
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Note:</strong> Created titles will be available for all students in 
                                        <?php echo htmlspecialchars($department); ?> department to select.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Validation Rules Card -->
                        <div class="card mt-4">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0">Validation Rules</h6>
                            </div>
                            <div class="card-body">
                                <div class="small">
                                    <p><strong>Title Requirements:</strong></p>
                                    <ul class="mb-3">
                                        <li>10-200 characters</li>
                                        <li>Letters, numbers, spaces only</li>
                                        <li>Basic punctuation allowed</li>
                                        <li>No special symbols</li>
                                    </ul>
                                    
                                    <p><strong>Description Requirements:</strong></p>
                                    <ul>
                                        <li>50-1000 characters</li>
                                        <li>10-200 words</li>
                                        <li>Clear and detailed</li>
                                        <li>Proper English required</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Stats -->
                        <div class="card mt-4">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0">Available Titles Stats</h6>
                            </div>
                            <div class="card-body">
                                <?php
                                try {
                                    $stats_query = "SELECT 
                                        COUNT(*) as total_titles,
                                        SUM(CASE WHEN category = 'project' THEN 1 ELSE 0 END) as project_titles,
                                        SUM(CASE WHEN category = 'research' THEN 1 ELSE 0 END) as research_titles,
                                        SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned_titles
                                        FROM available_titles 
                                        WHERE department = :department";
                                    $stats_stmt = $db->prepare($stats_query);
                                    $stats_stmt->bindParam(":department", $department);
                                    $stats_stmt->execute();
                                    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    $stats = ['total_titles' => 0, 'project_titles' => 0, 'research_titles' => 0, 'assigned_titles' => 0];
                                }
                                ?>
                                <div class="text-center">
                                    <h4><?php echo $stats['total_titles']; ?></h4>
                                    <small class="text-muted">Total Available Titles</small>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-6 text-center">
                                        <h6 class="text-primary"><?php echo $stats['project_titles']; ?></h6>
                                        <small>Project Titles</small>
                                    </div>
                                    <div class="col-6 text-center">
                                        <h6 class="text-info"><?php echo $stats['research_titles']; ?></h6>
                                        <small>Research Titles</small>
                                    </div>
                                </div>
                                <div class="text-center mt-2">
                                    <h6 class="text-warning"><?php echo $stats['assigned_titles']; ?></h6>
                                    <small>Assigned Titles</small>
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
        document.addEventListener('DOMContentLoaded', function() {
            const titleInput = document.getElementById('title');
            const descriptionInput = document.getElementById('description');
            const titleCount = document.getElementById('titleCount');
            const titleLength = document.getElementById('titleLength');
            const descCount = document.getElementById('descCount');
            const descLength = document.getElementById('descLength');
            const wordCount = document.getElementById('wordCount');
            const wordCountNum = document.getElementById('wordCountNum');
            const form = document.getElementById('titleForm');

            // Title character count and validation
            titleInput.addEventListener('input', function() {
                const length = this.value.length;
                titleLength.textContent = length;
                
                // Update character count color
                if (length < 10) {
                    titleCount.className = 'character-count danger';
                } else if (length >= 10 && length <= 200) {
                    titleCount.className = 'character-count success';
                } else {
                    titleCount.className = 'character-count danger';
                }
                
                // Validate title pattern
                validateField(this, /^[a-zA-Z0-9\s\-\.,:;!?()&+]{10,200}$/);
            });

            // Description character count and word count
            descriptionInput.addEventListener('input', function() {
                const length = this.value.length;
                const text = this.value.trim();
                const words = text ? text.split(/\s+/).filter(word => word.length > 0) : [];
                const wordCountValue = words.length;
                
                descLength.textContent = length;
                wordCountNum.textContent = wordCountValue;
                
                // Update character count color
                if (length < 50) {
                    descCount.className = 'character-count danger';
                } else if (length >= 50 && length <= 1000) {
                    descCount.className = 'character-count success';
                } else {
                    descCount.className = 'character-count danger';
                }
                
                // Update word count color
                if (wordCountValue < 10) {
                    wordCount.className = 'word-count danger';
                } else if (wordCountValue >= 10 && wordCountValue <= 200) {
                    wordCount.className = 'word-count success';
                } else {
                    wordCount.className = 'word-count danger';
                }
                
                // Validate description
                validateDescription(this, length, wordCountValue);
            });

            // Form submission validation
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });

            // Real-time field validation
            function validateField(field, pattern) {
                if (field.value.match(pattern)) {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                } else {
                    field.classList.remove('is-valid');
                    field.classList.add('is-invalid');
                }
            }

            // Description validation
            function validateDescription(field, length, wordCount) {
                if (length >= 50 && length <= 1000 && wordCount >= 10 && wordCount <= 200) {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                } else {
                    field.classList.remove('is-valid');
                    field.classList.add('is-invalid');
                }
            }

            // Category validation
            const categorySelect = document.getElementById('category');
            categorySelect.addEventListener('change', function() {
                if (this.value) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });

            // Auto-capitalize first letter of each word in title
            titleInput.addEventListener('blur', function() {
                if (this.value) {
                    this.value = this.value.replace(/\b\w/g, function(char) {
                        return char.toUpperCase();
                    });
                }
            });

            // Auto-capitalize first letter of description
            descriptionInput.addEventListener('blur', function() {
                if (this.value) {
                    this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
                }
            });

            // Initialize counts on page load
            titleInput.dispatchEvent(new Event('input'));
            descriptionInput.dispatchEvent(new Event('input'));
        });
    </script>
</body>
</html>