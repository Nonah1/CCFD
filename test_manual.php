<?php
// test_manual.php
require_once 'api/session_setup.php';
require_once 'api/dbconn.php';

$response_data = null;
$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $card_id = (int)($_POST['card_id'] ?? 1);
    $merchant_id = (int)($_POST['merchant_id'] ?? 1);
    $amount = (float)($_POST['amount'] ?? 0);

    // Prepare JSON payload for the API Gateway
    $payload = [
        "card_id" => $card_id,
        "merchant_id" => $merchant_id,
        "amount" => $amount
    ];

    // Query our own local API gateway via HTTP POST
    $url = '';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = '';

    if (!empty($_SERVER['HTTP_HOST'])) {
        $host = trim(preg_replace('#^https?://#i', '', $_SERVER['HTTP_HOST']));
    } elseif (!empty($_SERVER['SERVER_NAME'])) {
        $host = $_SERVER['SERVER_NAME'];
        if (!empty($_SERVER['SERVER_PORT'])) {
            $host .= ':' . (int) $_SERVER['SERVER_PORT'];
        }
    }

    if ($host !== '' && preg_match('/^[a-zA-Z0-9.-]+(?::\d{1,5})?$/', $host)) {
        $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $path = trim($path, '/');
        $path = ($path === '.' || $path === '') ? '' : '/' . $path;
        $url = $scheme . '://' . $host . $path . '/api/gateway.php';
    }

    if ($url === '') {
        $url = 'http://127.0.0.1:8000/api/gateway.php';
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = "CURL Error: " . curl_error($ch) . " when contacting " . $url . ". (Ensure your local web server is running on the same host and port.)";
    } else {
        $response_data = json_decode($response, true);
        if ($http_code !== 200) {
            $error = "API responded with HTTP Code $http_code. Raw response: " . substr($response, 0, 200);
            $response_data = null;
        } elseif (is_array($response_data) && ($response_data['status'] ?? '') === 'error') {
            $error = "Gateway Error: " . ($response_data['message'] ?? 'Unknown error');
            $response_data = null;
        }
    }
    curl_close($ch);
}

// Fetch active cards and merchants for easy selection dropdowns
$cards = [];
$merchants = [];

if (!$conn->connect_error) {
    $card_query = $conn->query("SELECT c.id, c.card_number, cust.first_name, cust.last_name, cust.trust_score FROM card c JOIN customer cust ON c.customer_id = cust.id");
    if ($card_query) {
        while ($row = $card_query->fetch_assoc()) {
            $cards[] = $row;
        }
    }

    $merch_query = $conn->query("SELECT id, merchant_name, merchant_category, merchant_location, merchant_country FROM merchant");
    if ($merch_query) {
        while ($row = $merch_query->fetch_assoc()) {
            $merchants[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CCFD Manual Transaction Simulator</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #f4f6f9;
            --bg-secondary: #ffffff;
            --accent: #3498db;
            --text-main: #2c3e50;
            --text-muted: #7f8c8d;
            --danger: #e74c3c;
            --success: #2ecc71;
            --border: #ddd;
            --primary: #2c3e50;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-main);
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .container {
            max-width: 900px;
            width: 100%;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0 0 10px 0;
        }

        .header p {
            color: var(--text-muted);
            margin: 0;
        }

        .card {
            background-color: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.9rem;
            font-weight: bold;
            margin-bottom: 8px;
            color: var(--text-main);
        }

        .form-group input, .form-group select {
            background-color: #ffffff;
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 12px;
            color: var(--text-main);
            font-size: 14px;
            font-family: inherit;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        .btn-submit {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 12px 28px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: all 0.2s ease;
        }

        .btn-submit:hover {
            background-color: #1a252f;
            transform: translateY(-1px);
        }

        .error-banner {
            background-color: #fadbd8;
            border: 1px solid var(--danger);
            color: var(--danger);
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 25px;
        }

        .result-container {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border);
            background-color: #ffffff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .result-header {
            padding: 20px;
            font-weight: bold;
            font-size: 1.2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .result-header.fraud {
            background-color: #fadbd8;
            color: var(--danger);
            border-bottom: 1px solid var(--danger);
        }

        .result-header.legit {
            background-color: #d5f5e3;
            color: var(--success);
            border-bottom: 1px solid var(--success);
        }

        .result-badge {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .result-badge.badge-fraud {
            background-color: var(--danger);
            color: white;
        }

        .result-badge.badge-legit {
            background-color: var(--success);
            color: white;
        }

        .result-body {
            padding: 25px;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .metric-card {
            background-color: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 15px;
        }

        .metric-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .metric-value {
            font-size: 1.25rem;
            font-weight: bold;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--accent);
            font-weight: bold;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CCFD Manual Transaction Simulator</h1>
            <p>Manually swipe and inspect AI-driven approvals & rule parameters.</p>
        </div>
        <div class="card">
            <?php if ($error): ?>
            <div class="error-banner" style="display:none;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="card_id">Select Customer Card</label>
                        <select name="card_id" id="card_id" required>
                            <?php foreach ($cards as $c): ?>
                                <option value="<?php echo $c['id']; ?>">
                                    <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name'] . ' (' . substr($c['card_number'], -4) . ') - Trust: ' . $c['trust_score']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="merchant_id">Select Target Merchant</label>
                        <select name="merchant_id" id="merchant_id" required>
                            <?php foreach ($merchants as $m): ?>
                                <option value="<?php echo $m['id']; ?>">
                                    <?php echo htmlspecialchars($m['merchant_name'] . ' (' . $m['merchant_category'] . ' - ' . $m['merchant_location'] . ', ' . $m['merchant_country'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group" style="grid-column: span 2;">
                        <label for="amount">Transaction Amount (Ksh)</label>
                        <input type="number" step="0.01" name="amount" id="amount" placeholder="e.g. 15000.00" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Submit Swipe</button>
            </form>
        </div>

        <?php if ($response_data): ?>
            <div class="result-container">
                <?php 
                $is_fraud = ($response_data['result'] ?? '') === 'FRAUD'; 
                $hdr_class = $is_fraud ? 'fraud' : 'legit';
                $badge_class = $is_fraud ? 'badge-fraud' : 'badge-legit';
                ?>
                <div class="result-header <?php echo $hdr_class; ?>">
                    <span>Evaluation Decision</span>
                    <span class="result-badge <?php echo $badge_class; ?>">
                        <?php echo htmlspecialchars($response_data['result'] ?? 'UNKNOWN'); ?>
                    </span>
                </div>
                <div class="result-body">
                    <div class="metrics-grid">
                        <div class="metric-card">
                            <div class="metric-label">Fraud Alert Level / Score</div>
                            <div class="metric-value">
                                <?php echo number_format($response_data['score'] ?? 0, 2); ?>%
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-label">Alert Level</div>
                            <div class="metric-value">
                                <?php echo htmlspecialchars($response_data['alert_level'] ?? 'None'); ?>
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-label">Alert Status</div>
                            <div class="metric-value">
                                <?php echo htmlspecialchars($response_data['alert_status'] ?? 'None'); ?>
                            </div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-label">Transaction Reference ID</div>
                            <div class="metric-value">
                                #<?php echo htmlspecialchars($response_data['transaction_id'] ?? 'N/A'); ?>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="metric-label" style="margin-bottom: 8px;">Analysis Logs</div>
                        <div style="background-color: var(--bg-primary); border: 1px solid var(--border); padding: 15px; border-radius: 8px; font-size: 0.9rem; color: var(--text-main); line-height: 1.6; font-family: monospace; white-space: pre-wrap;">
                            <?php 
                            echo htmlspecialchars($response_data['hybrid_log'] ?? ($response_data['message'] ?? 'Check dashboard transaction record for full engine details.'));
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link">← Return to Gateway Homepage</a>
    </div>
    <script src="static/ui.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function(){
        <?php if ($error): ?>
            showPopup('Error', <?php echo json_encode($error); ?>, 'error');
        <?php endif; ?>
    });
    </script>
</body>
</html>
