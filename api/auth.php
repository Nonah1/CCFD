<?php
require_once 'session_setup.php';
require_once 'dbconn.php';

function redirectWithMessage(string $url, string $key, string $message): void {
    $separator = strpos($url, '?') === false ? '?' : '&';
    header("Location: {$url}{$separator}{$key}=" . urlencode($message));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        // CSRF protection for login
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            redirectWithMessage('../views/login.php', 'error', 'Invalid session token.');
        }
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirectWithMessage('../views/login.php', 'error', 'Please enter a valid email address.');
        }

        if ($password === '') {
            redirectWithMessage('../views/login.php', 'error', 'Please enter your password.');
        }

        $stmt = $conn->prepare("SELECT id, password, role, first_name FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $hashed_password, $role, $first_name);
                $stmt->fetch();
                
                if (password_verify($password, $hashed_password)) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $id;
                    $_SESSION['role'] = $role;
                    $_SESSION['email'] = $email;
                    $_SESSION['first_name'] = $first_name;
                    
                    if ($role === 'admin') {
                        redirectWithMessage('../views/management.php', 'success', 'Welcome back, admin.');
                    }

                    redirectWithMessage('../views/investigations.php', 'success', 'Welcome back.');
                }

                redirectWithMessage('../views/login.php', 'error', 'Invalid credentials.');
            }

            redirectWithMessage('../views/login.php', 'error', 'No account found with that email.');
        }

        redirectWithMessage('../views/login.php', 'error', 'Unable to validate credentials at this time.');
    } elseif ($action === 'signup') {
        // CSRF protection for signup
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            redirectWithMessage('../views/management.php', 'error', 'Invalid session token.');
        }
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            redirectWithMessage('../views/login.php', 'error', 'Unauthorized action.');
        }

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'analyst';

        if ($first_name === '' || $last_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            redirectWithMessage('../views/management.php', 'error', 'Provide valid name, email, and a password with at least 8 characters.');
        }

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if ($check) {
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                redirectWithMessage('../views/management.php', 'error', 'That email is already registered.');
            }
            $check->close();
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sssss", $first_name, $last_name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                redirectWithMessage('../views/management.php', 'success', 'User account created successfully.');
            }

            redirectWithMessage('../views/management.php', 'error', 'Unable to create user account.');
        }

        redirectWithMessage('../views/management.php', 'error', 'Unable to save user details.');
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "GET") {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'logout') {
        session_unset();
        session_destroy();
        redirectWithMessage('../views/login.php', 'success', 'Logged out successfully.');
    }
}

$conn->close();
?>
