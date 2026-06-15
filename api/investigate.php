<?php
require_once 'session_setup.php';
require_once 'dbconn.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../views/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'claim') {

    $alert_id = (int)$_POST['alert_id'];

    // Check if alert exists FIRST
    $check = $conn->prepare("SELECT id FROM fraud_alert WHERE id = ?");
    $check->bind_param("i", $alert_id);
    $check->execute();

    $result = $check->get_result();
    if ($result->num_rows === 0) {
        header("Location: ../views/investigations.php?error=Invalid+Alert");
        exit();
    }

    // Update alert status
    $updateAlert = $conn->prepare("UPDATE fraud_alert SET alert_status = 'Open' 'In Progress' WHERE id = ?");
    $updateAlert->bind_param("i", $alert_id);
    $updateAlert->execute();

    // Create investigation
    $createInv = $conn->prepare("INSERT INTO investigation (alert_id, user_id, status) VALUES (?, ?, 'In Progress')");
    $createInv->bind_param("ii", $alert_id, $user_id);
    $createInv->execute();

    header("Location: ../views/investigations.php");
    exit();

} elseif ($action === 'resolve') {

    $investigation_id = (int)$_POST['investigation_id'];
    $alert_id = (int)$_POST['alert_id'];
    $notes = $_POST['notes'];
    $decision = $_POST['decision'];

    // Update investigation
    $updateInv = $conn->prepare("
        UPDATE investigation 
        SET status = 'Resolved', notes = ?, decision = ?, resolved_at = NOW() 
        WHERE id = ? AND user_id = ?
    ");
    $updateInv->bind_param("ssii", $notes, $decision, $investigation_id, $user_id);
    $updateInv->execute();

    // Update alert
    $updateAlert = $conn->prepare("UPDATE fraud_alert SET alert_status = 'Closed' WHERE id = ?");
    $updateAlert->bind_param("i", $alert_id);
    $updateAlert->execute();

    header("Location: ../views/investigations.php");
    exit();

} else {
    header("Location: ../views/investigations.php");
    exit();
}
?>