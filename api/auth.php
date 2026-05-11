<?php
session_start();
require_once 'dbconn.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, password, role, first_name FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $stmt->bind_result($id, $hashed_password, $role, $first_name);
                $stmt->fetch();
                
                if (password_verify($password, $hashed_password)) {
                    $_SESSION['user_id'] = $id;
                    $_SESSION['role'] = $role;
                    $_SESSION['email'] = $email;
                    $_SESSION['first_name'] = $first_name;
                    
                    if ($role === 'admin') {
                        header("Location: ../views/management.php");
                    } else {
                        header("Location: ../views/investigations.php");
                    }
                    exit();
                } else {
                    header("Location: ../views/login.php?error=Invalid credentials.");
                    exit();
                }
            } else {
                header("Location: ../views/login.php?error=No account found with that email.");
                exit();
            }
            $stmt->close();
        }
    } elseif ($action === 'signup') {
        // only Admins can create new users
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: ../views/login.php?error=Unauthorized action.");
            exit();
        }

        $first_name = $_POST['first_name'] ?? '';
        $last_name = $_POST['last_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'analyst';

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sssss", $first_name, $last_name, $email, $hashed_password, $role);
            
            if ($stmt->execute()) {
                header("Location: ../views/management.php?status=user_created");
                exit();
            } else {
                header("Location: ../views/management.php?error=Email already exists.");
                exit();
            }
            $stmt->close();
        } else {
            header("Location: ../views/management.php?error=Database error.");
            exit();
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "GET") {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'logout') {
        session_unset();
        session_destroy();
        header("Location: ../views/login.php");
        exit();
    }
}

$conn->close();
?>
