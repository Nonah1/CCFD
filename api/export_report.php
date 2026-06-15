<?php
require_once 'session_setup.php';
require_once 'dbconn.php';

// ensure only admins can generate reports
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized Access.");
}

$type = $_GET['type'] ?? '';

if ($type === 'fraud_log') {
    // Generate Auto-Block Audit Report
    $filename = "Auto_Block_Audit_Report_" . date('mdY_His') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Alert ID', 'Date & Time', 'Amount', 'Card Number', 'AI Reasoning', 'Status'));
    
    $query = "SELECT fa.id, fa.alert_createdat, t.amount, c.card_number, fa.reason 
              FROM fraud_alert fa
              JOIN transactions t ON fa.transaction_id = t.id
              JOIN card c ON t.card_id = c.id
              WHERE fa.alert_status = 'Auto-Blocked'
              ORDER BY fa.alert_createdat DESC";
              
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array(
            '#' . $row['id'],
            $row['alert_createdat'],
            '$' . number_format($row['amount'], 2),
            $row['card_number'],
            $row['reason'],
            'Auto-Blocked'
        ));
    }
    fclose($output);
    exit();
    
} elseif ($type === 'analyst_performance') {
    // Generate Analyst Performance Report
    $filename = "Analyst_Performance_Report_" . date('mdY_His') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Investigation ID', 'Alert ID', 'Analyst Name', 'AI Probability', 'Analyst Decision', 'Resolved At'));
    
    $query = "SELECT i.id, i.alert_id, u.first_name, u.last_name, fa.fraud_probability, i.decision, i.resolved_at 
              FROM investigation i
              JOIN users u ON i.user_id = u.id
              JOIN fraud_alert fa ON i.alert_id = fa.id
              WHERE i.status = 'Resolved'
              ORDER BY i.resolved_at DESC";
              
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array(
            '#' . $row['id'],
            '#' . $row['alert_id'],
            $row['first_name'] . ' ' . $row['last_name'],
            $row['fraud_probability'] . '%',
            $row['decision'],
            $row['resolved_at']
        ));
    }
    fclose($output);
    exit();
} else {
    echo "Invalid Report Type.";
}
?>
