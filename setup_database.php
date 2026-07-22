<?php
// Database setup script - Run this once to create the database and tables

$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'dku_project_research_db';

try {
    // Create connection
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");
    
    echo "Database created successfully!<br>";
    
    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            user_id INT PRIMARY KEY AUTO_INCREMENT,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            username VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'department_head', 'coordinator', 'advisor', 'examiner', 'student') NOT NULL,
            email VARCHAR(255),
            department VARCHAR(100),
            phone VARCHAR(20),
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    echo "Users table created successfully!<br>";
    
    // Create activity logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_activity_logs (
            log_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            activity_type VARCHAR(100),
            description TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
        )
    ");
    
    echo "Activity logs table created successfully!<br>";
    
    // Create notifications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            notification_id INT PRIMARY KEY AUTO_INCREMENT,
            receiver_id INT,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            status ENUM('unread', 'read') DEFAULT 'unread',
            FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
        )
    ");
    
    echo "Notifications table created successfully!<br>";
    
    // Insert default admin user
    $hashed_password = password_hash('password', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO users (first_name, last_name, username, password, role, email, department) 
        VALUES 
        ('System', 'Administrator', 'admin', ?, 'admin', 'admin@dku.edu.et', 'IT'),
        ('John', 'Doe', 'student1', ?, 'student', 'student1@dku.edu.et', 'Computer Science'),
        ('Dr. Sarah', 'Smith', 'advisor1', ?, 'advisor', 'sarah.smith@dku.edu.et', 'Computer Science'),
        ('Prof. Michael', 'Johnson', 'examiner1', ?, 'examiner', 'michael.johnson@dku.edu.et', 'Computer Science')
    ");
    
    $stmt->execute([$hashed_password, $hashed_password, $hashed_password, $hashed_password]);
    
    echo "Default users created successfully!<br>";
    echo "<h3>Default Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin / password</li>";
    echo "<li><strong>Student:</strong> student1 / password</li>";
    echo "<li><strong>Advisor:</strong> advisor1 / password</li>";
    echo "<li><strong>Examiner:</strong> examiner1 / password</li>";
    echo "</ul>";
    
    echo "<p style='color: green; font-weight: bold;'>Database setup completed successfully! You can now login.</p>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<p><a href="login.php" class="btn btn-primary">Go to Login Page</a></p>