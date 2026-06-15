<?php
require_once '../api/session_setup.php';
require_once '../api/dbconn.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$openAlertsQuery = "SELECT fa.id AS alert_id, fa.fraud_probability, fa.alert_level, fa.alert_createdat, fa.reason, 
                    t.amount, t.location, t.transaction_time, c.card_number, m.merchant_name, m.merchant_category,
                    fr.*
                    FROM fraud_alert fa
                    JOIN transactions t ON fa.transaction_id = t.id
                    JOIN card c ON t.card_id = c.id
                    JOIN merchant m ON t.merchant_id = m.id
                    LEFT JOIN fraud_results fr ON fr.transaction_id = t.id
                    WHERE fa.alert_status = 'Open'
                    ORDER BY fa.alert_createdat DESC";
$openAlerts = $conn->query($openAlertsQuery);

$liveFeedQuery = "SELECT t.id, t.amount, fr.fraud_flag, t.transaction_time, fa.reason, fa.alert_level, fa.alert_status 
                    FROM transactions t 
                    LEFT JOIN fraud_results fr ON fr.transaction_id = t.id 
                    LEFT JOIN fraud_alert fa ON t.id = fa.transaction_id 
                    WHERE fr.fraud_flag = 1 
                    ORDER BY t.transaction_time DESC LIMIT 15";
$liveFeed = $conn->query($liveFeedQuery);

// KPI: Flags Today
$todayFlagsQuery = $conn->query("SELECT COUNT(*) as count FROM fraud_alert WHERE DATE(alert_createdat) = CURDATE()");
$todayFlags = $todayFlagsQuery->fetch_assoc()['count'];

// KPI: Pending Reviews
$pendingQuery = $conn->query("SELECT COUNT(*) as count FROM fraud_alert WHERE alert_status = 'Open'");
$pendingCount = $pendingQuery->fetch_assoc()['count'];

// KPI: Resolved Today
$resolvedQuery = $conn->query("SELECT COUNT(*) as count FROM investigation WHERE DATE(resolved_at) = CURDATE() AND status = 'Resolved'");
$resolvedToday = $resolvedQuery->fetch_assoc()['count'];

$myInvestigationsQuery = "SELECT i.id as investigation_id, fa.id as alert_id, fa.fraud_probability, 
                          t.amount, t.location, i.status 
                          FROM investigation i
                          JOIN fraud_alert fa ON i.alert_id = fa.id
                          JOIN transactions t ON fa.transaction_id = t.id
                          WHERE i.user_id = $user_id AND i.status = 'In Progress'";
$myInvestigations = $conn->query($myInvestigationsQuery);

// For admins: get all users and their activity status
$allUsersQuery = "SELECT id, first_name, last_name, email, role, created_at FROM users ORDER BY first_name ASC";
$allUsers = $conn->query($allUsersQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Investigations Dashboard</title>
    <link rel="icon" type="image/png" href="../static/favicon.png">
    <link rel="stylesheet" href="../static/dashboard.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <a href="management.php" class="sidebar-logo">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                CCFD Admin
            </a>
            
            <nav class="sidebar-nav">
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="management.php" class="sidebar-link">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Dashboard
                </a>
                <?php endif; ?>
                <a href="investigations.php" class="sidebar-link active">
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2-0 0 1-2-2V5a2 2-0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Logout
                </a>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="main-content">
            <div class="dashboard-header">
                <div>
                    <h1>Investigations Workspace</h1>
                    <p style="font-size: 13px; color: var(--text-muted); margin: 5px 0 0 0;">Real-time AI Fraud Monitoring</p>
                </div>
                <div class="nav-links">
                    <span style="font-size: 14px; color: #7f8c8d;">Analyst: <strong><?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Analyst'); ?></strong></span>
                </div>
            </div>

            <div class="kpi-container">
                <div class="kpi-card">
                    <div class="kpi-title">Flags Today</div>
                    <div class="kpi-value"><?php echo $todayFlags; ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Pending Reviews</div>
                    <div class="kpi-value" style="color: var(--warning);"><?php echo $pendingCount; ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Resolved Today</div>
                    <div class="kpi-value" style="color: var(--success);"><?php echo $resolvedToday; ?></div>
                </div>
            </div>

            <div class="container">
                <!-- Open Alerts Column -->
                <div class="column" style="flex: 2;">
                    <h3>Open Fraud Alerts</h3>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Severity</th>
                                    <th>Score</th>
                                    <th>Merchant</th>
                                    <th>Amount</th>
                                    <th>Reason</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($openAlerts && $openAlerts->num_rows > 0): ?>
                                    <?php while($row = $openAlerts->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php
                                                if ($row['fraud_probability'] >= 90) echo "<span class='badge-critical'>CRITICAL</span>";
                                                elseif ($row['fraud_probability'] >= 80) echo "<span class='badge-high'>HIGH</span>";
                                                else echo "<span class='badge-medium'>MEDIUM</span>";
                                            ?>
                                        </td>
                                        <td style="font-weight: 700; color: var(--danger);"><?php echo number_format($row['fraud_probability'], 1); ?>%</td>
                                        <td class="small"><?php echo htmlspecialchars($row['merchant_name']); ?></td>
                                        <td style="font-weight: 700;">Ksh<?php echo number_format($row['amount'], 2); ?></td>
                                        <td style="font-size: 12px; max-width: 150px;"><?php echo htmlspecialchars($row['reason'] ?? 'N/A'); ?></td>
                                        <td>
                                            <form action="../api/investigate.php" method="POST" style="margin:0;">
                                                <input type="hidden" name="action" value="claim">
                                                <input type="hidden" name="alert_id" value="<?php echo $row['alert_id']; ?>">
                                                <button type="submit" class="btn btn-claim">Claim</button>
                                            </form>
                                            <button class="btn btn-ghost view-details" data-details='<?php echo json_encode([
                                                'alert_id' => $row['id'],
                                                'transaction_time' => $row['transaction_time'] ?? null,
                                                'amount' => $row['amount'] ?? null,
                                                'merchant' => $row['merchant_name'] ?? null,
                                                'category' => $row['merchant_category'] ?? null,
                                                'card' => substr($row['card_number'] ?? '', -4),
                                                'fraud_probability' => $row['fraud_probability'] ?? null,
                                                'rf_probability' => $row['rf_probability'] ?? null,
                                                'if_anomaly_score' => $row['if_anomaly_score'] ?? null,
                                                'cluster_label' => $row['cluster_label'] ?? null,
                                                'rf_prediction' => $row['rf_prediction'] ?? null,
                                                'if_prediction' => $row['if_prediction'] ?? null,
                                                'reason' => $row['reason'] ?? null,
                                                'hybrid_log' => $row['hybrid_log'] ?? null
                                            ]); ?>' style="margin-left:6px; padding:6px 10px; font-size:12px;">View</button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="padding: 20px; text-align: center; color: #bdc3c7;">No open alerts at the moment.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <h3 style="margin-top: 30px;">
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            User Management
                        <?php else: ?>
                            My Active Investigations
                        <?php endif; ?>
                    </h3>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Created</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    <?php else: ?>
                                        <th>Inv ID</th>
                                        <th>Amount</th>
                                        <th>Location</th>
                                        <th>Decision & Action</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <!-- Admin User Management View -->
                                    <?php if ($allUsers && $allUsers->num_rows > 0): ?>
                                        <?php while($row = $allUsers->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td>
                                                <span class="badge-<?php echo ($row['role'] === 'admin') ? 'critical' : 'medium'; ?>">
                                                    <?php echo strtoupper($row['role']); ?>
                                                </span>
                                            </td>
                                            <td style="font-size: 12px; color: #7f8c8d;">
                                                <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                                            </td>
                                            <td>
                                                <span class="badge-success" style="display: inline-block;">ACTIVE</span>
                                            </td>
                                            <td>
                                                <?php if ($row['id'] !== $_SESSION['user_id']): ?>
                                                <form action="../api/user_management.php" method="POST" style="margin:0; display: inline;">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to remove this user?');" style="padding: 6px 12px; font-size: 12px;">Remove</button>
                                                </form>
                                                <?php else: ?>
                                                <span style="font-size: 12px; color: #bdc3c7;">Current User</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" style="padding: 20px; text-align: center; color: #bdc3c7;">No users found.</td></tr>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- Analyst Investigations View -->
                                    <?php if ($myInvestigations && $myInvestigations->num_rows > 0): ?>
                                        <?php while($row = $myInvestigations->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo $row['investigation_id']; ?></td>
                                            <td style="font-weight: 700;">Ksh<?php echo number_format($row['amount'], 2); ?></td>
                                            <td class="small"><?php echo htmlspecialchars($row['location']); ?></td>
                                            <td>
                                                <form action="../api/investigate.php" method="POST" style="display: flex; gap: 8px;">
                                                    <input type="hidden" name="action" value="resolve">
                                                    <input type="hidden" name="investigation_id" value="<?php echo $row['investigation_id']; ?>">
                                                    <input type="hidden" name="alert_id" value="<?php echo $row['alert_id']; ?>">
                                                    <input type="text" name="notes" placeholder="Case Notes..." required class="inv-input" style="flex: 1; margin: 0;">
                                                    <select name="decision" required class="inv-select" style="width: 120px; margin: 0;">
                                                        <option value="Confirmed Fraud">FRAUD</option>
                                                        <option value="False Alarm">LEGIT</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-claim">Submit</button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" style="padding: 20px; text-align: center; color: #bdc3c7;">No active investigations.</td></tr>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Security Intelligence Feed Column -->
                <div class="column column-narrow" style="flex: 1;">
                    <h3>Live AI Intelligence</h3>
                    <div class="live-feed-box" style="max-height: 600px;">
                        <?php if ($liveFeed && $liveFeed->num_rows > 0): ?>
                            <?php while($row = $liveFeed->fetch_assoc()): ?>
                            <div class="live-feed-item">
                                <div style="flex: 1;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                        <strong>#<?php echo $row['id']; ?></strong>
                                        <span class="feed-time"><?php echo date('H:i:s', strtotime($row['transaction_time'])); ?></span>
                                    </div>
                                    <div style="font-weight: 800; font-size: 16px; color: var(--primary-color);">Ksh<?php echo number_format($row['amount'], 2); ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;"><?php echo htmlspecialchars($row['reason'] ?? 'AI Detection'); ?></div>
                                </div>
                                <div style="text-align: right; min-width: 80px;">
                                    <span class="badge-fraud" style="display:inline-block; font-size: 9px;">
                                        <?php echo ($row['alert_status'] === 'Auto-Blocked') ? 'BLOCKED' : 'PENDING'; ?>
                                    </span>
                                    <div style="font-size: 10px; font-weight: 800; margin-top: 5px; color: var(--danger);">
                                        <?php echo number_format($row['fraud_probability'] ?? 0, 1); ?>% RISK
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="font-size: 13px; color: #888; text-align: center; padding: 20px;">Monitoring for AI flags...</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../static/dashboard.js"></script>
    <script src="../static/ui.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        <?php if (isset($_GET['success'])): ?>
            showPopup('Success', <?php echo json_encode($_GET['success']); ?>, 'success');
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            showPopup('Error', <?php echo json_encode($_GET['error']); ?>, 'error');
        <?php endif; ?>
    });
    </script>
</body>
</html>
