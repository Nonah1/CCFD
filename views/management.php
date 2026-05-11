<?php
session_start();
require_once '../api/dbconn.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: investigations.php");
    exit();
}

$today = date('Y-m-d'); // Fixed: MySQL expects YYYY-MM-DD

// Kpis for the day
$statsQuery = $conn->query("SELECT 
    COUNT(*) as total_count, 
    SUM(amount) as total_vol,
    SUM(CASE WHEN fraud_flag = 1 THEN 1 ELSE 0 END) as fraud_count,
    SUM(CASE WHEN fraud_flag = 1 THEN amount ELSE 0 END) as revenue_blocked
    FROM transaction 
    WHERE DATE(transaction_time) = '$today'");

$stats = $statsQuery->fetch_assoc();
$totalTransactions = $stats['total_count'] ?? 0;
$totalFraud = $stats['fraud_count'] ?? 0;
$totalAmount = $stats['total_vol'] ?? 0;
$revenueSaved = $stats['revenue_blocked'] ?? 0;

$fraudRate = $totalTransactions > 0 ? round(($totalFraud / $totalTransactions) * 100, 2) : 0;
$formattedTotalAmount = number_format($totalAmount, 2);
$formattedRevenueSaved = number_format($revenueSaved, 2);

// sorting fraud by category
$fraudByCategory = [];
$catQuery = $conn->query("SELECT m.merchant_category, COUNT(*) as count 
                          FROM transaction t 
                          JOIN merchant m ON t.merchant_id = m.id 
                          WHERE t.fraud_flag = 1 AND DATE(t.transaction_time) = '$today'
                          GROUP BY m.merchant_category");
while ($row = $catQuery->fetch_assoc()) {
    $fraudByCategory[$row['merchant_category']] = (int)$row['count'];
}

// by the hour
$fraudByHour = array_fill(0, 24, 0);
$hourQuery = $conn->query("SELECT HOUR(transaction_time) as hr, COUNT(*) as count 
                           FROM transaction 
                           WHERE fraud_flag = 1 AND DATE(transaction_time) = '$today'
                           GROUP BY hr");
while ($row = $hourQuery->fetch_assoc()) {
    $fraudByHour[(int)$row['hr']] = (int)$row['count'];
}


// fetch active  rules
$rulesQuery = $conn->query("SELECT * FROM rule ORDER BY created_at DESC");
$rules = [];
while ($row = $rulesQuery->fetch_assoc()) {
    $rules[] = $row;
}

// fetch system Users 
$usersQuery = $conn->query("SELECT id, first_name, last_name, email, role, created_at FROM users ORDER BY created_at DESC");
$systemUsers = [];
while ($row = $usersQuery->fetch_assoc()) {
    $systemUsers[] = $row;
}

$chartData = json_encode([
    'categoryLabels' => array_keys($fraudByCategory),
    'categoryData' => array_values($fraudByCategory),
    'hourLabels' => array_keys($fraudByHour),
    'hourData' => array_values($fraudByHour),
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Management Dashboard</title>
    <link rel="icon" type="image/png" href="../static/favicon.png">
    <link rel="stylesheet" href="../static/dashboard.css">
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../static/management.js" defer></script>
</head>
<<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <a href="#" class="sidebar-logo">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                CCFD Admin
            </a>
            
            <nav class="sidebar-nav">
                <a href="#" class="sidebar-link active">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Dashboard
                </a>
                <a href="investigations.php" class="sidebar-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    Investigations
                </a>
                <a href="../api/export_report.php?type=fraud_log" class="sidebar-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Export AI Logs
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="../api/auth.php?action=logout" class="sidebar-link" style="color: #fab1a0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Logout
                </a>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="main-content">
            <div class="dashboard-header">
                <div>
                    <h1>Fraud Risk Intelligence Center</h1>
                    <p style="font-size: 13px; color: var(--text-muted); margin: 5px 0 0 0;">System Overview for <strong><?php echo date('F d, Y'); ?></strong></p>
                </div>
                <div class="nav-links">
                    <span style="font-size: 14px; color: #7f8c8d;">Welcome, <strong><?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Admin'); ?></strong></span>
                </div>
            </div>
            
            <?php if (isset($_GET['status'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 25px; border: 1px solid #c3e6cb; font-size: 13px;">
                    <?php 
                        if ($_GET['status'] == 'rule_added') echo "<strong>Success!</strong> New safety rule has been deployed to the gateway.";
                        if ($_GET['status'] == 'updated') echo "Rule status updated successfully.";
                        if ($_GET['status'] == 'deleted') echo "Safety rule removed from system.";
                        if ($_GET['status'] == 'user_created') echo "<strong>Success!</strong> New user account has been registered.";
                    ?>
                </div>
            <?php endif; ?>

            <div class="kpi-container">
                <div class="kpi-card">
                    <div class="kpi-title">Transactions Today</div>
                    <div class="kpi-value"><?php echo number_format($totalTransactions); ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Volume (Today)</div>
                    <div class="kpi-value">$<?php echo $formattedTotalAmount; ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Revenue Prevented</div>
                    <div class="kpi-value" style="color: var(--success);">$<?php echo $formattedRevenueSaved; ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Fraud Rate</div>
                    <div class="kpi-value" style="color: var(--danger);"><?php echo $fraudRate; ?>%</div>
                </div>
            </div>

            <div class="charts-container">
                <div class="chart-card">
                    <h3>Fraud by Merchant Category</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3>Fraud Over Time (24h)</h3>
                    <canvas id="hourChart"></canvas>
                </div>
            </div>

            <!-- Rule Engine and Compact Management Sections -->
            <div class="charts-container">
                <div class="chart-card" style="flex: 2;">
                    <h3>Safety Rules Engine</h3>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="rules-table">
                            <thead>
                                <tr>
                                    <th>Rule Name</th>
                                    <th>Logic</th>
                                    <th>Action</th>
                                    <th>Status</th>
                                    <th>Management</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rules)): ?>
                                    <tr><td colspan="5" style="padding: 20px; text-align: center; color: #bdc3c7;">No dynamic rules configured.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($rules as $rule): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($rule['rule_name']); ?></strong></td>
                                    <td><code><?php echo htmlspecialchars($rule['parameter'] . " " . $rule['operator'] . " " . $rule['threshold_value']); ?></code></td>
                                    <td><span class="badge-action"><?php echo $rule['action']; ?></span></td>
                                    <td>
                                        <span class="status-dot <?php echo $rule['is_active'] ? 'dot-active' : 'dot-inactive'; ?>"></span>
                                        <?php echo $rule['is_active'] ? 'Active' : 'Disabled'; ?>
                                    </td>
                                    <td>
                                        <a href="../api/rules.php?action=toggle&id=<?php echo $rule['id']; ?>&current=<?php echo $rule['is_active']; ?>" class="btn-small">Toggle</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div style="margin-top: 20px; padding-top: 15px; border-top: 1px dashed #eee;">
                        <form action="../api/rules.php?action=add" method="POST" class="inline-rule-form">
                            <input type="text" name="rule_name" placeholder="Rule Name" required style="flex: 1;">
                            <select name="parameter" style="width: 100px;">
                                <option value="amount">Amount</option>
                                <option value="velocity">Velocity</option>
                                <option value="trust_score">Trust</option>
                            </select>
                            <input type="number" step="0.01" name="threshold_value" placeholder="Val" required style="width: 70px;">
                            <button type="submit" class="btn-add-rule">Deploy</button>
                        </form>
                    </div>
                </div>

                <div class="chart-card" style="flex: 1;">
                    <h3>Register Staff</h3>
                    <form action="../api/auth.php" method="POST">
                        <input type="hidden" name="action" value="signup">
                        <input type="text" name="first_name" placeholder="First Name" required class="inv-input">
                        <input type="text" name="last_name" placeholder="Last Name" required class="inv-input">
                        <input type="email" name="email" placeholder="Corporate Email" required class="inv-input">
                        <input type="password" name="password" placeholder="Temp Password" required class="inv-input">
                        <select name="role" class="inv-select">
                            <option value="analyst">Analyst</option>
                            <option value="admin">Admin</option>
                        </select>
                        <button type="submit" class="btn-add-rule" style="width: 100%;">Create User</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script id="chartData" type="application/json"><?php echo $chartData; ?></script>
    <script src="../static/dashboard.js"></script>
</body>
</html>