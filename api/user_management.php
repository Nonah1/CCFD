<?php
require_once 'session_setup.php';
require_once 'dbconn.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../views/login.php");
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'delete_user') {
    $user_id_to_delete = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    
    // Prevent self-deletion
    if ($user_id_to_delete === $_SESSION['user_id']) {
        $separator = strpos('../views/investigations.php', '?') === false ? '?' : '&';
        header("Location: ../views/investigations.php{$separator}error=" . urlencode("You cannot delete your own account."));
        exit();
    }
    
    if ($user_id_to_delete > 0) {
        // Verify user exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
        if ($check_stmt) {
            $check_stmt->bind_param("i", $user_id_to_delete);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if ($check_stmt->num_rows > 0) {
                // Delete user
                $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                if ($delete_stmt) {
                    $delete_stmt->bind_param("i", $user_id_to_delete);
                    if ($delete_stmt->execute()) {
                        $separator = strpos('../views/investigations.php', '?') === false ? '?' : '&';
                        header("Location: ../views/investigations.php{$separator}success=" . urlencode("User has been successfully removed."));
                        exit();
                    }
                    $delete_stmt->close();
                }
            }
            $check_stmt->close();
        }
    }
    
    $separator = strpos('../views/investigations.php', '?') === false ? '?' : '&';
    header("Location: ../views/investigations.php{$separator}error=" . urlencode("Unable to delete user."));
    exit();
}

// If no valid action, redirect back
header("Location: ../views/investigations.php");
exit();
?>
