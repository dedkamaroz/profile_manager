<?php
/**
 * Client Profile Manager Installation Script
 * Run this file once to set up the database and create admin user
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/config.php';

// Database connection without selecting database first
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$messages = [];
$errors = [];

// Handle form submission
if ($_POST) {
    try {
        // Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE " . DB_NAME);
        $messages[] = "Database '" . DB_NAME . "' created successfully";
        
        // Create users table
        $usersSql = "
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $pdo->exec($usersSql);
        $messages[] = "Users table created successfully";
        
        // Create client_profiles table
        $clientsSql = "
        CREATE TABLE IF NOT EXISTS client_profiles (
            id INT PRIMARY KEY AUTO_INCREMENT,
            full_name VARCHAR(255) NOT NULL,
            date_of_birth DATE NOT NULL,
            current_address TEXT NOT NULL,
            previous_address_1 TEXT,
            previous_address_2 TEXT,
            previous_address_3 TEXT,
            mobile_number VARCHAR(20) NOT NULL,
            esim_location VARCHAR(255) NOT NULL,
            primary_email VARCHAR(255) NOT NULL,
            primary_id_type ENUM('Driver Licence', 'Passport') NOT NULL,
            secondary_id_type ENUM('Driver Licence', 'Passport', 'Medicare', 'None') DEFAULT 'None',
            tertiary_id_type ENUM('Driver Licence', 'Passport', 'Medicare', 'None') DEFAULT 'None',
            
            -- Driver Licence fields
            dl_state ENUM('ACT', 'NSW', 'NT', 'QLD', 'SA', 'TAS', 'VIC', 'WA'),
            dl_number VARCHAR(50),
            dl_expiry DATE,
            dl_card_number VARCHAR(50),
            
            -- Passport fields
            pp_number VARCHAR(50),
            pp_issue_date DATE,
            pp_expiry_date DATE,
            pp_place_of_birth VARCHAR(255),
            
            -- Medicare fields
            medicare_number BIGINT,
            medicare_inr TINYINT CHECK (medicare_inr IN (1,2,3,4,5)),
            medicare_name_on_card VARCHAR(255),
            medicare_expiry VARCHAR(7), -- MM/YYYY format
            
            -- Business fields
            abn_type ENUM('Company', 'Sole Prop') NOT NULL,
            abn_number BIGINT NOT NULL,
            abn_name VARCHAR(255) NOT NULL,
            gst ENUM('Yes', 'No') NOT NULL,
            registered_address TEXT NOT NULL,
            principal_place_of_business TEXT NOT NULL,
            industry VARCHAR(255),
            registered_domain_name VARCHAR(255),
            domain_email VARCHAR(255),
            myob_status ENUM('Not Started', 'Applied', 'Bank Statement sent', 'Client ID complete', 'Live') NOT NULL,
            
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_full_name (full_name),
            INDEX idx_email (primary_email),
            INDEX idx_abn_name (abn_name),
            INDEX idx_myob_status (myob_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $pdo->exec($clientsSql);
        $messages[] = "Client profiles table created successfully";
        
        // Create tasks table
        $tasksSql = "
        CREATE TABLE IF NOT EXISTS tasks (
            id INT PRIMARY KEY AUTO_INCREMENT,
            client_id INT NOT NULL,
            assigned_user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            status ENUM('Pending', 'In Progress', 'Completed', 'Blocked') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            FOREIGN KEY (client_id) REFERENCES client_profiles(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_user_id) REFERENCES users(id),
            
            INDEX idx_client_id (client_id),
            INDEX idx_assigned_user (assigned_user_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $pdo->exec($tasksSql);
        $messages[] = "Tasks table created successfully";
        
        // Create admin user
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminName = trim($_POST['admin_name'] ?? '');
        $adminPassword = $_POST['admin_password'] ?? '';
        
        if (!$adminEmail || !$adminName || !$adminPassword) {
            throw new Exception("Please fill in all admin user fields");
        }
        
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid admin email address");
        }
        
        if (strlen($adminPassword) < 8) {
            throw new Exception("Admin password must be at least 8 characters");
        }
        
        // Check if admin user already exists
        $checkAdmin = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkAdmin->execute([$adminEmail]);
        
        if ($checkAdmin->fetch()) {
            $messages[] = "Admin user already exists";
        } else {
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            $insertAdmin = $pdo->prepare("
                INSERT INTO users (email, password_hash, full_name, is_active) 
                VALUES (?, ?, ?, 1)
            ");
            $insertAdmin->execute([$adminEmail, $hashedPassword, $adminName]);
            $messages[] = "Admin user created successfully";
        }
        
        // Create second user if provided
        $user2Email = trim($_POST['user2_email'] ?? '');
        $user2Name = trim($_POST['user2_name'] ?? '');
        $user2Password = $_POST['user2_password'] ?? '';
        
        if ($user2Email && $user2Name && $user2Password) {
            if (!filter_var($user2Email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid second user email address");
            }
            
            if (strlen($user2Password) < 8) {
                throw new Exception("Second user password must be at least 8 characters");
            }
            
            $checkUser2 = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $checkUser2->execute([$user2Email]);
            
            if ($checkUser2->fetch()) {
                $messages[] = "Second user already exists";
            } else {
                $hashedPassword2 = password_hash($user2Password, PASSWORD_DEFAULT);
                $insertUser2 = $pdo->prepare("
                    INSERT INTO users (email, password_hash, full_name, is_active) 
                    VALUES (?, ?, ?, 1)
                ");
                $insertUser2->execute([$user2Email, $hashedPassword2, $user2Name]);
                $messages[] = "Second user created successfully";
            }
        }
        
        $messages[] = "<strong>Installation completed successfully!</strong>";
        $messages[] = "You can now <a href='../index.php'>login to the application</a>";
        
    } catch (Exception $e) {
        $errors[] = "Installation error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Installation</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: #2c5aa0;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .install-container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #2c5aa0;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .btn {
            background: #2c5aa0;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }
        .btn:hover {
            background: #1e4080;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        fieldset {
            border: 1px solid #ddd;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        legend {
            padding: 0 10px;
            font-weight: 600;
            color: #2c5aa0;
        }
        .config-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }
        .config-info strong {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <h1><?php echo APP_NAME; ?> Installation</h1>
        
        <?php if (!empty($messages)): ?>
            <div class="alert alert-success">
                <?php foreach ($messages as $message): ?>
                    <div><?php echo $message; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="config-info">
            <strong>Database Configuration:</strong><br>
            Host: <?php echo DB_HOST; ?><br>
            Database: <?php echo DB_NAME; ?><br>
            User: <?php echo DB_USER; ?><br><br>
            <strong>Note:</strong> Make sure your database user has CREATE, INSERT, UPDATE, DELETE, and DROP permissions.
        </div>
        
        <?php if (empty($messages) || !empty($errors)): ?>
        <form method="POST" action="">
            <fieldset>
                <legend>Admin User (Required)</legend>
                <div class="form-group">
                    <label for="admin_name">Full Name</label>
                    <input type="text" id="admin_name" name="admin_name" required 
                           value="<?php echo htmlspecialchars($_POST['admin_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="admin_email">Email</label>
                    <input type="email" id="admin_email" name="admin_email" required 
                           value="<?php echo htmlspecialchars($_POST['admin_email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="admin_password">Password (min 8 characters)</label>
                    <input type="password" id="admin_password" name="admin_password" required minlength="8">
                </div>
            </fieldset>
            
            <fieldset>
                <legend>Second User (Optional)</legend>
                <div class="form-group">
                    <label for="user2_name">Full Name</label>
                    <input type="text" id="user2_name" name="user2_name" 
                           value="<?php echo htmlspecialchars($_POST['user2_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="user2_email">Email</label>
                    <input type="email" id="user2_email" name="user2_email" 
                           value="<?php echo htmlspecialchars($_POST['user2_email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="user2_password">Password (min 8 characters)</label>
                    <input type="password" id="user2_password" name="user2_password" minlength="8">
                </div>
            </fieldset>
            
            <button type="submit" class="btn">Install Application</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>