<?php
// api/rules.php
require_once 'session_setup.php';
require_once 'dbconn.php';

// Only Admins can touch the rules
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    die(json_encode(["status" => "error", "message" => "Unauthorized"]));
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        // CSRF protection for rule creation
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            header('Location: ../views/management.php?status=unauthorized');
            exit();
        }
        $name = $conn->real_escape_string($_POST['rule_name']);
        $param = $conn->real_escape_string($_POST['parameter']);
        $op = $conn->real_escape_string($_POST['operator']);
        $val = (float)$_POST['threshold_value'];
        $rule_action = $conn->real_escape_string($_POST['action'] ?? 'FLAG');

        $stmt = $conn->prepare("INSERT INTO rule (rule_name, parameter, operator, threshold_value, action) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssds", $name, $param, $op, $val, $rule_action);
        
        if ($stmt->execute()) {
            header("Location: ../views/management.php?status=rule_added");
        } else {
            die("Error: " . $conn->error);
        }
    }
}

if ($action === 'toggle') {
    $id = (int)$_GET['id'];
    $current = (int)$_GET['current'];
    $new_status = ($current === 1) ? 0 : 1;
    
    $conn->query("UPDATE rule SET is_active = $new_status WHERE id = $id");
    header("Location: ../views/management.php?status=updated");
}

if ($action === 'delete') {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM rule WHERE id = $id");
    header("Location: ../views/management.php?status=deleted");
}
?>
