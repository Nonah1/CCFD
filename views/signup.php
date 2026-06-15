<?php require_once '../api/session_setup.php';
// if not admin then redirect to login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - CCFD</title>
    <link rel="icon" type="image/png" href="../static/favicon.png">
    <link rel="stylesheet" href="../static/style.css">
</head>
<body>
    <div class="container">
        <h2>Create Account</h2>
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
        <form id="signupform" action="../api/auth.php" method="POST">
            <input type="hidden" name="action" value="signup">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
            <input type="text" name="first_name" id="fname" placeholder="First Name" required>
            <input type="text" name="last_name" id="lname" placeholder="Last Name" required>
            <input type="email" name="email" id="email" placeholder="Email" required>
            <input type="password" name="password" id="password" placeholder="Password" required>

            <select name="role" id="role">
                <option value="admin">Admin</option>
                <option value="analyst">Analyst</option>
            </select>
            <button type="submit">Register</button>
        </form>
        <p style="margin-top:16px;color:#7f8c8d;font-size:14px;">This page is for admin-managed staff setup only. Create accounts for analysts and admins here.</p>
        <p>Already have an account? <a href="login.php">Login</a></p>
    </div>
</body>
</html>
