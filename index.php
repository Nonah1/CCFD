<?php
require_once 'api/session_setup.php';

// if already logged in, go straight to the respective dashboard
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: views/management.php");
    } else {
        header("Location: views/investigations.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CCFD Gateway</title>
    <link rel="icon" type="image/png" href="static/favicon.png">
    <link rel="stylesheet" href="static/style.css">
</head>
<body>
    <div class="hero-container">
        <span class="badge">Hybrid AI Detection</span>
        <h1 class="hero-title">CCFD Fraud Defense </h1>
        <p class="hero-subtitle">Real-time transaction processing and anomaly detection.</p>
        
        <div class="hero-buttons">
            <a href="views/login.php" class="btn-primary">Log In</a>
            <a href="views/login.php" class="btn-secondary">Request Access</a>
        </div>
        <p style="margin-top:18px;color:#ecf0f2;opacity:0.8; font-size:0.95rem; max-width:420px; text-align:center;">Account creation is handled by administrators only. If you need access, contact your system administrator.</p>
    </div>
</body>
</html>
