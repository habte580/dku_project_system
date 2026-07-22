<?php
require_once '../config/config.php';
checkRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $backup_name = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backup_file = '../backups/' . $backup_name;
        
        // Create backups directory if it doesn't exist
        if (!is_dir('../backups')) {
            mkdir('../backups', 0755, true);
        }
        
        // Get database configuration
        $host = DB_HOST;
        $user = DB_USER;
        $pass = DB_PASS;
        $dbname = DB_NAME;
        
        // Create backup using mysqldump (if available)
        $command = "mysqldump --host=$host --user=$user --password=$pass $dbname > $backup_file";
        system($command, $output);
        
        if ($output === 0 && file_exists($backup_file)) {
            // Log the action
            logActivity('backup', 'Created database backup: ' . $backup_name);
            
            $_SESSION['success'] = "Database backup created successfully: " . $backup_name;
        } else {
            // Manual backup creation
            $tables = array(
                'users', 'projects', 'available_titles', 'comments', 
                'documents', 'notifications', 'project_progress', 
                'schedules', 'assignments', 'user_activity_logs'
            );
            
            $backup_content = "-- DKU Project System Database Backup\n";
            $backup_content .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            
            foreach ($tables as $table) {
                // Get table structure
                $stmt = $db->query("SHOW CREATE TABLE $table");
                $create_table = $stmt->fetch(PDO::FETCH_ASSOC);
                $backup_content .= $create_table['Create Table'] . ";\n\n";
                
                // Get table data
                $stmt = $db->query("SELECT * FROM $table");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($rows) > 0) {
                    $backup_content .= "INSERT INTO `$table` VALUES \n";
                    $insert_values = array();
                    foreach ($rows as $row) {
                        $values = array_map(function($value) use ($db) {
                            if ($value === null) return 'NULL';
                            return $db->quote($value);
                        }, $row);
                        $insert_values[] = "(" . implode(', ', $values) . ")";
                    }
                    $backup_content .= implode(",\n", $insert_values) . ";\n\n";
                }
            }
            
            file_put_contents($backup_file, $backup_content);
            
            // Log the action
            logActivity('backup', 'Created database backup: ' . $backup_name);
            
            $_SESSION['success'] = "Database backup created successfully: " . $backup_name;
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error creating backup: " . $e->getMessage();
    }
    
    header("Location: backup.php");
    exit;
}

// Display backup page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup - DKU Project System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            font-family: 'Montserrat', sans-serif;
            background-color: #f5f7fb;
            color: #333;
            overflow-x: hidden;
        }

        .back-home {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .back-home:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
            color: var(--gold);
        }

        .sidebar {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
            border-right: 2px solid var(--gold);
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            width: 25px;
            text-align: center;
            margin-right: 10px;
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: var(--primary-blue);
            font-weight: 600;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
            border-left: 4px solid var(--gold);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold), var(--accent-blue));
        }

        .backup-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .backup-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .btn-backup {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: none;
            padding: 15px 40px;
            font-size: 1.1rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-backup:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            background: linear-gradient(135deg, #20c997, #28a745);
        }

        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .backup-icon {
            font-size: 4rem;
            color: var(--primary-blue);
            margin-bottom: 20px;
        }

        .feature-list {
            text-align: left;
            margin-top: 30px;
        }

        .feature-list li {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .feature-list li:last-child {
            border-bottom: none;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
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
            width: 8px;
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
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-graduation-cap me-2"></i>DKU Admin</h4>
                        <hr style="border-color: rgba(255,255,255,0.2);">
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_users.php">
                                <i class="fas fa-users"></i> User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="activity_logs.php">
                                <i class="fas fa-history"></i> Activity Logs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="system_monitoring.php">
                                <i class="fas fa-chart-line"></i> System Monitoring
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="backup.php">
                                <i class="fas fa-database"></i> Backup & Restore
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cogs"></i> System Settings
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
                            <h1 class="h3 mb-1">Database Backup</h1>
                            <p class="text-muted mb-0">Create and manage system backups</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last backup:</small>
                                    <div><?php echo date('M j, Y g:i A'); ?></div>
                                </div>
                                <div class="user-avatar" style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue)); display: flex; align-items: center; justify-content: center; font-weight: 600; color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-8 mx-auto">
                        <div class="backup-card">
                            <div class="backup-icon">
                                <i class="fas fa-database"></i>
                            </div>
                            <h3>Create Database Backup</h3>
                            <p class="text-muted mb-4">This will create a complete backup of the system database including all user data, projects, and settings.</p>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Warning:</strong> The backup file will be stored on the server. For maximum security, download and store backups in a safe location.
                            </div>
                            
                            <form method="POST" class="mt-4">
                                <button type="submit" class="btn btn-backup text-white mb-3" onclick="return confirm('Are you sure you want to create a database backup?')">
                                    <i class="fas fa-download me-2"></i> Create Backup Now
                                </button>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <a href="system_monitoring.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i> Back to Monitoring
                                    </a>
                                    <a href="settings.php" class="btn btn-outline-primary">
                                        <i class="fas fa-cogs me-2"></i> System Settings
                                    </a>
                                </div>
                            </form>
                            
                            <div class="feature-list mt-4">
                                <h5 class="text-center mb-3">Backup Information</h5>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i> Includes all user accounts and profiles</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Includes all projects and research data</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Includes activity logs and system data</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Backup files are stored in /backups/ directory</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Automatic timestamp naming convention</li>
                                    <li><i class="fas fa-check text-success me-2"></i> Complete database structure and data</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animation for backup card
        document.addEventListener('DOMContentLoaded', function() {
            const backupCard = document.querySelector('.backup-card');
            if (backupCard) {
                backupCard.style.opacity = '0';
                backupCard.style.transform = 'scale(0.9)';
                
                setTimeout(() => {
                    backupCard.style.transition = 'all 0.5s ease';
                    backupCard.style.opacity = '1';
                    backupCard.style.transform = 'scale(1)';
                }, 200);
            }

            // Add hover effect to backup button
            const backupBtn = document.querySelector('.btn-backup');
            if (backupBtn) {
                backupBtn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px) scale(1.05)';
                });
                backupBtn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(-3px) scale(1)';
                });
            }
        });
    </script>
</body>
</html>