<?php
require_once 'includes/config.php';

// Database setup script
try {
    // First connect without database to create it
    $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE " . DB_NAME);
    
    // Create users table
    $userTable = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        bio TEXT,
        phone VARCHAR(20),
        profile_image VARCHAR(255) DEFAULT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL
    )";
    
    $pdo->exec($userTable);
    
    // Create sessions table for session management
    $sessionTable = "
    CREATE TABLE IF NOT EXISTS user_sessions (
        id VARCHAR(255) PRIMARY KEY,
        user_id INT NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($sessionTable);
    
    // Create activity log table
    $activityTable = "
    CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        description TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($activityTable);
    
    // Insert default admin user if no users exist
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    
    if ($userCount == 0) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $userPassword = password_hash('user123', PASSWORD_DEFAULT);
        
        // Insert admin user
        $pdo->prepare("
            INSERT INTO users (username, email, password, first_name, last_name, role) 
            VALUES (?, ?, ?, ?, ?, 'admin')
        ")->execute(['admin', 'admin@example.com', $adminPassword, 'Admin', 'User']);
        
        // Insert sample users
        $users = [
            ['john_doe', 'john@example.com', $userPassword, 'John', 'Doe'],
            ['jane_smith', 'jane@example.com', $userPassword, 'Jane', 'Smith'],
            ['mike_jones', 'mike@example.com', $userPassword, 'Mike', 'Jones'],
            ['sarah_wilson', 'sarah@example.com', $userPassword, 'Sarah', 'Wilson'],
            ['david_brown', 'david@example.com', $userPassword, 'David', 'Brown']
        ];
        
        foreach ($users as $user) {
            $pdo->prepare("
                INSERT INTO users (username, email, password, first_name, last_name, role) 
                VALUES (?, ?, ?, ?, ?, 'user')
            ")->execute($user);
        }
        
        echo "<h2>✅ Database setup completed successfully!</h2>";
        echo "<p><strong>Default Admin Account:</strong></p>";
        echo "<ul>";
        echo "<li>Username: <strong>admin</strong></li>";
        echo "<li>Password: <strong>admin123</strong></li>";
        echo "</ul>";
        echo "<p><strong>Sample User Accounts:</strong></p>";
        echo "<ul>";
        echo "<li>Username: <strong>john_doe</strong> / Password: <strong>user123</strong></li>";
        echo "<li>Username: <strong>jane_smith</strong> / Password: <strong>user123</strong></li>";
        echo "<li>Username: <strong>mike_jones</strong> / Password: <strong>user123</strong></li>";
        echo "<li>Username: <strong>sarah_wilson</strong> / Password: <strong>user123</strong></li>";
        echo "<li>Username: <strong>david_brown</strong> / Password: <strong>user123</strong></li>";
        echo "</ul>";
        echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    } else {
        echo "<h2>✅ Database already exists and populated!</h2>";
        echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    }
    
} catch(PDOException $e) {
    echo "<h2>❌ Database setup failed!</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in includes/config.php</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - User Management System</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        
        h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        
        ul {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        li {
            margin: 10px 0;
            padding: 5px 0;
        }
        
        strong {
            color: #007bff;
        }
        
        a {
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>
</body>
</html>