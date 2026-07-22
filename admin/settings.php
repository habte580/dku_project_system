<?php
require_once '../config/config.php';
checkRole(['admin']);

$error = '';
$success = '';

// Create settings table if it doesn't exist
try {
    $create_table_query = "
    CREATE TABLE IF NOT EXISTS system_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_description TEXT,
        updated_by INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES users(user_id)
    )";
    $db->exec($create_table_query);
    
    // Insert default settings if they don't exist
    $default_settings = [
        ['site_name', 'DKU Project System', 'The name of the application'],
        ['site_email', 'admin@dku.edu.et', 'System administrator email'],
        ['max_file_size', '10', 'Maximum file upload size in MB'],
        ['allowed_file_types', 'pdf,doc,docx,zip', 'Allowed file extensions for upload'],
        ['backup_retention', '30', 'Number of days to keep backup files'],
        ['session_timeout', '60', 'Session timeout in minutes'],
        ['notifications_enabled', '1', 'Enable system notifications'],
        ['maintenance_mode', '0', 'Put system in maintenance mode']
    ];
    
    foreach ($default_settings as $setting) {
        $check_query = "SELECT COUNT(*) FROM system_settings WHERE setting_key = ?";
        $stmt = $db->prepare($check_query);
        $stmt->execute([$setting[0]]);
        $count = $stmt->fetchColumn();
        
        if ($count == 0) {
            $insert_query = "INSERT INTO system_settings (setting_key, setting_value, setting_description) VALUES (?, ?, ?)";
            $stmt = $db->prepare($insert_query);
            $stmt->execute([$setting[0], $setting[1], $setting[2]]);
        }
    }
} catch (PDOException $e) {
    $error = "Error initializing settings: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach ($_POST['settings'] as $key => $value) {
            $update_query = "UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?";
            $stmt = $db->prepare($update_query);
            $stmt->execute([$value, $_SESSION['user_id'], $key]);
        }
        
        // Log the action
        logActivity('update_settings', 'Updated system settings');
        
        $success = "Settings updated successfully!";
        
    } catch (PDOException $e) {
        $error = "Error updating settings: " . $e->getMessage();
    }
}

// Get current settings
try {
    $settings_query = "SELECT * FROM system_settings";
    $settings_stmt = $db->prepare($settings_query);
    $settings_stmt->execute();
    $settings = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to key-value pairs for easier access
    $settings_array = [];
    foreach ($settings as $setting) {
        $settings_array[$setting['setting_key']] = $setting;
    }
} catch (PDOException $e) {
    $error = "Error loading settings: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - DKU Project System</title>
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

        .settings-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
        }

        .settings-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-blue), var(--gold));
        }

        .setting-item {
            border-bottom: 1px solid #e9ecef;
            padding: 20px 0;
            transition: all 0.3s ease;
        }

        .setting-item:hover {
            background: rgba(232, 234, 246, 0.3);
            border-radius: 8px;
            padding-left: 15px;
            padding-right: 15px;
        }

        .setting-item:last-child {
            border-bottom: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border: none;
            border-radius: 8px;
            padding: 10px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 35, 126, 0.3);
            background: linear-gradient(135deg, var(--accent-blue), var(--primary-blue));
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.15);
        }

        .form-check-input:checked {
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
        }

        .form-check-input:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.25);
        }

        .form-switch .form-check-input:checked {
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
        }

        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .system-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid var(--primary-blue);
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
                            <a class="nav-link" href="backup.php">
                                <i class="fas fa-database"></i> Backup & Restore
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="settings.php">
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
                            <h1 class="h3 mb-1">System Settings</h1>
                            <p class="text-muted mb-0">Configure system preferences and application settings</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="me-3 text-end">
                                    <small class="text-muted">Last updated:</small>
                                    <div><?php echo date('M j, Y g:i A'); ?></div>
                                </div>
                                <div class="user-avatar" style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue)); display: flex; align-items: center; justify-content: center; font-weight: 600; color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="settings-card">
                                <h4 class="mb-4">
                                    <i class="fas fa-cogs me-2 text-primary"></i>General Settings
                                </h4>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Site Name</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['site_name']['setting_description'] ?? ''); ?></p>
                                    <input type="text" class="form-control" name="settings[site_name]" 
                                           value="<?php echo htmlspecialchars($settings_array['site_name']['setting_value'] ?? ''); ?>">
                                </div>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Admin Email</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['site_email']['setting_description'] ?? ''); ?></p>
                                    <input type="email" class="form-control" name="settings[site_email]" 
                                           value="<?php echo htmlspecialchars($settings_array['site_email']['setting_value'] ?? ''); ?>">
                                </div>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Max File Upload Size (MB)</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['max_file_size']['setting_description'] ?? ''); ?></p>
                                    <input type="number" class="form-control" name="settings[max_file_size]" 
                                           value="<?php echo htmlspecialchars($settings_array['max_file_size']['setting_value'] ?? ''); ?>" min="1" max="100">
                                </div>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Allowed File Types</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['allowed_file_types']['setting_description'] ?? ''); ?></p>
                                    <input type="text" class="form-control" name="settings[allowed_file_types]" 
                                           value="<?php echo htmlspecialchars($settings_array['allowed_file_types']['setting_value'] ?? ''); ?>">
                                </div>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Session Timeout (minutes)</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['session_timeout']['setting_description'] ?? ''); ?></p>
                                    <input type="number" class="form-control" name="settings[session_timeout]" 
                                           value="<?php echo htmlspecialchars($settings_array['session_timeout']['setting_value'] ?? ''); ?>" min="5" max="480">
                                </div>
                                
                                <div class="setting-item">
                                    <label class="form-label fw-bold">Backup Retention (days)</label>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($settings_array['backup_retention']['setting_description'] ?? ''); ?></p>
                                    <input type="number" class="form-control" name="settings[backup_retention]" 
                                           value="<?php echo htmlspecialchars($settings_array['backup_retention']['setting_value'] ?? ''); ?>" min="1" max="365">
                                </div>
                                
                                <div class="setting-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="settings[notifications_enabled]" value="1" 
                                               <?php echo ($settings_array['notifications_enabled']['setting_value'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold">Enable Notifications</label>
                                        <p class="text-muted small mb-0"><?php echo htmlspecialchars($settings_array['notifications_enabled']['setting_description'] ?? ''); ?></p>
                                    </div>
                                </div>
                                
                                <div class="setting-item">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="settings[maintenance_mode]" value="1" 
                                               <?php echo ($settings_array['maintenance_mode']['setting_value'] ?? '0') == '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold">Maintenance Mode</label>
                                        <p class="text-muted small mb-0"><?php echo htmlspecialchars($settings_array['maintenance_mode']['setting_description'] ?? ''); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="settings-card">
                                <h5 class="mb-3">
                                    <i class="fas fa-sliders-h me-2 text-primary"></i>Quick Actions
                                </h5>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i> Save Settings
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                                    </a>
                                    <a href="backup.php" class="btn btn-outline-success">
                                        <i class="fas fa-download me-2"></i> Create Backup
                                    </a>
                                </div>
                                
                                <div class="mt-4 pt-3 border-top">
                                    <h6 class="fw-bold">System Information</h6>
                                    <div class="system-info mt-3">
                                        <div class="small">
                                            <div class="d-flex justify-content-between">
                                                <span class="text-muted">PHP Version:</span>
                                                <span class="fw-bold"><?php echo phpversion(); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mt-2">
                                                <span class="text-muted">Database:</span>
                                                <span class="fw-bold">MySQL</span>
                                            </div>
                                            <div class="d-flex justify-content-between mt-2">
                                                <span class="text-muted">Server:</span>
                                                <span class="fw-bold"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced form interactions
        document.addEventListener('DOMContentLoaded', function() {
            const formControls = document.querySelectorAll('.form-control, .form-select');
            formControls.forEach(control => {
                control.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                control.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });

            // Add animation to settings card
            const settingsCard = document.querySelector('.settings-card');
            if (settingsCard) {
                settingsCard.style.opacity = '0';
                settingsCard.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    settingsCard.style.transition = 'all 0.5s ease';
                    settingsCard.style.opacity = '1';
                    settingsCard.style.transform = 'translateY(0)';
                }, 200);
            }
        });
    </script>
</body>
</html>