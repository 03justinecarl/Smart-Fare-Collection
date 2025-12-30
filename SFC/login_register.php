<?php
session_start();
require_once __DIR__ . '/config.php';

// Check if form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'login') {
        handleLogin($conn); // Pass connection
    } elseif ($action === 'register') {
        handleRegister($conn); // Pass connection
    } else {
        $_SESSION['login_error'] = "Invalid form submission";
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}

function handleLogin($conn) {
    // Remove global $conn;
    
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    // Escape after trimming
    $usernameEscaped = mysqli_real_escape_string($conn, $username);
    
    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = "Please enter both username and password";
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }
    
    // Find user by username
    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username); // Use original trimmed string for binding, or escaped if not using prepared statements (but here we effectively use prepared)
    // Actually bind_param handles escaping for the query execution, but good practice to be clean.
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        // Accept both hashed passwords and legacy plain-text entries
        $passwordMatches = password_verify($password, $user['password_hash']) || $password === $user['password_hash'];

        if ($passwordMatches) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['logged_in'] = true;
            
            // Load profile info depending on type
            if ($user['user_type'] === 'driver') {
                $driverSql = "SELECT full_name, license_number, jeepney_route FROM drivers WHERE user_id = ?";
                $driverStmt = $conn->prepare($driverSql);
                $driverStmt->bind_param("i", $user['id']);
                $driverStmt->execute();
                $driver = $driverStmt->get_result()->fetch_assoc();
                if ($driver) {
                    $_SESSION['full_name'] = $driver['full_name'];
                    $_SESSION['license_number'] = $driver['license_number'];
                    $_SESSION['jeepney_route'] = $driver['jeepney_route'];
                }
            } elseif ($user['user_type'] === 'admin') {
                $adminSql = "SELECT full_name, admin_level FROM admins WHERE user_id = ?";
                $adminStmt = $conn->prepare($adminSql);
                $adminStmt->bind_param("i", $user['id']);
                $adminStmt->execute();
                $admin = $adminStmt->get_result()->fetch_assoc();
                if ($admin) {
                    $_SESSION['full_name'] = $admin['full_name'];
                    $_SESSION['admin_level'] = $admin['admin_level'];
                }
            }
            
            if ($user['user_type'] === 'admin') {
                header("Location: admin_dashboard/admin_dashboard.php");
            } else {
                header("Location: dashboard/dashboard.php");
            }
            exit();
        }
    }
    
    $_SESSION['login_error'] = "Invalid username or password";
    $_SESSION['active_form'] = 'login';
    header("Location: index.php");
    exit();
}

function handleRegister($conn) {
    // Remove global $conn;
    
    // Get form data and TRIM
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $license_number = trim($_POST['license_number']);
    $jeepney_route = trim($_POST['jeepney_route']);
    $password = trim($_POST['password']);
    
    $user_type = 'driver'; // force driver by default
    
    // Validate
    $errors = [];
    if (empty($username)) $errors[] = "Username is required";
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($license_number)) $errors[] = "License number is required";
    if (empty($jeepney_route)) $errors[] = "Jeepney route is required";
    if (empty($password) || strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    
    // Check for duplicates
    if (empty($errors)) {
        // username duplicate
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) {
            $errors[] = "Username already registered";
        }
        $check_stmt->close();
    }
    if (empty($errors)) {
        // license duplicate
        $lic_sql = "SELECT id FROM drivers WHERE license_number = ?";
        $lic_stmt = $conn->prepare($lic_sql);
        $lic_stmt->bind_param("s", $license_number);
        $lic_stmt->execute();
        $lic_stmt->store_result();
        if ($lic_stmt->num_rows > 0) {
            $errors[] = "License number already registered";
        }
        $lic_stmt->close();
    }
    
    // If validation errors
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }
    
    // Hash password and insert
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    // Use transaction to keep user/driver in sync
    $conn->begin_transaction();
    try {
        $sql = "INSERT INTO users (username, password_hash, user_type, status) 
                VALUES (?, ?, ?, 'active')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $hashed_password, $user_type);
        $stmt->execute();
        $userId = $conn->insert_id;
        
        $driverSql = "INSERT INTO drivers (user_id, full_name, license_number, jeepney_route) 
                      VALUES (?, ?, ?, ?)";
        $driverStmt = $conn->prepare($driverSql);
        $driverStmt->bind_param("isss", $userId, $full_name, $license_number, $jeepney_route);
        $driverStmt->execute();
        
        $conn->commit();
        
        $_SESSION['register_success'] = "Registration successful! You can now login.";
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['register_error'] = "Registration failed. Please try again.";
        $_SESSION['form_data'] = $_POST;
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }
}
?>