<?php require_once '../api/session_setup.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - CCFD</title>
    <link rel="icon" type="image/png" href="../static/favicon.png">
    <link rel="stylesheet" href="../static/style.css">
</head>
<body>
    <div class="container">
        <h2>Welcome Back</h2>
        <?php if (isset($_GET['error'])): ?>
            <div style="margin-bottom:18px;padding:14px 16px;background:#fdecea;color:#b71c1c;border:1px solid #f5c6cb;border-radius:6px;">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <div style="margin-bottom:18px;padding:14px 16px;background:#e8f5e9;color:#1b5e20;border:1px solid #c8e6c9;border-radius:6px;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        <form action="../api/auth.php" method="POST">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
            <input type="email" name="email" id="email" placeholder="Email" required>
            <input type="password" name="password" id="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <p style="margin-top:16px;color:#7f8c8d;font-size:14px;">Need access? Contact your administrator. Account creation is managed by admins only.</p>
    </div>
</body>
</html>
