<?php
// api/gateway.php
require_once 'dbconn.php';

// If connection failed, return JSON error instead of dying
if ($conn->connect_error) {
    header('Content-Type: application/json');
    die(json_encode(["status" => "error", "message" => "Database Connection Failed: " . $conn->connect_error]));
}

// Ensure only JSON is output
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
    exit;
}

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON Payload"]);
    exit;
}

// raw data from terminal
$card_id = (int) ($data['card_id'] ?? 1);
$merchant_id = (int) ($data['merchant_id'] ?? 1);
$raw_amount = (float) ($data['amount'] ?? 0);

// Initialize AI result variables with defaults
$result = "Legitimate";
$fraud_probability = 0.0;
$explain_reason = "Standard Transaction";

//FEATURE ENGINEERING: Query DB to build the AI profile

// Get Merchant Category
$stmt = $conn->prepare("SELECT merchant_category FROM merchant WHERE id = ?");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$merchant_res = $stmt->get_result()->fetch_assoc();
$merchant_category = $merchant_res['merchant_category'] ?? 'Grocery';
$category = escapeshellarg($merchant_category);

// Get Customer Age
$stmt = $conn->prepare("SELECT c.date_of_birth, c.trust_score FROM customer c JOIN card on c.id = card.customer_id WHERE card.id = ?");
$stmt->bind_param("i", $card_id);
$stmt->execute();
$cust_res = $stmt->get_result()->fetch_assoc();

// Calculate age from DOB
$dob_string = $cust_res['date_of_birth'] ?? '1990-01-01';
$dob = new DateTime($dob_string);
$now = new DateTime();
$age = escapeshellarg($now->diff($dob)->y);
$deviceScore = escapeshellarg($cust_res['trust_score'] ?? 100);

// Calculate 24-Hour Velocity (Count transactions in last 24h)
$stmt = $conn->prepare("SELECT COUNT(*) as velocity FROM transaction WHERE card_id = ? AND transaction_time >= NOW() - INTERVAL 1 DAY");
$stmt->bind_param("i", $card_id);
$stmt->execute();
$vel_res = $stmt->get_result()->fetch_assoc();
$velocity = escapeshellarg($vel_res['velocity'] ?? 0);

// Set standard transaction vars
$amount = escapeshellarg($raw_amount);
$hour = escapeshellarg((int) date('H')); // Current hour
$foreign = escapeshellarg(0);
$mismatch = escapeshellarg(0);

// ! Execute the Python AI Engine
$command = "python ../ai_engine/predictor.py --amount $amount --velocity $velocity --foreign $foreign --device_score $deviceScore --mismatch $mismatch --age $age --hour $hour --category $category 2>&1";
$output = shell_exec($command);

if ($output === null || strpos($output, 'not recognized') !== false) {
    $command = "py ../ai_engine/predictor.py --amount $amount --velocity $velocity --foreign $foreign --device_score $deviceScore --mismatch $mismatch --age $age --hour $hour --category $category 2>&1";
    $output = shell_exec($command);
}

// 1. HEURISTIC RULES ENGINE (Overrides ML for specific patterns)
$result = "Legitimate";
$fraud_probability = 5.0;
$explain_reason = "AI: Normal behavioral pattern";

// Initialize ai var for the db
$rule_flag = 0;
$logistic_score = 0.0;
$cluster_label = 0;

// rule a: Velocity (Swiped more than 3 times in an hour)
if ($velocity > 3) {
    $result = "FRAUD";
    $fraud_probability = 89.0;
    $rule_flag = 1;
    $explain_reason = "Rule: High Velocity Attack detected (3+ swipes/hr)";
}

// Rule b: Trust Score Protection (Using customer data)
$custQuery = $conn->query("SELECT trust_score FROM customer c JOIN card cd ON c.id = cd.customer_id WHERE cd.id = $card_id");
if ($custQuery && $custRow = $custQuery->fetch_assoc()) {
    if ($custRow['trust_score'] < 60 && $raw_amount > 100) {
        $result = "FRAUD";
        $fraud_probability = 82.0;
        $rule_flag = 1;
        $explain_reason = "Rule: Low Trust Score Transaction Limit";
    }
}

// 4.5 DYNAMIC RULES ENGINE (Loaded from Dashboard)
$dynamicRules = $conn->query("SELECT * FROM rule WHERE is_active = 1");
while ($dRule = $dynamicRules->fetch_assoc()) {
    $p = $dRule['parameter'];
    $o = $dRule['operator'];
    $t = (float)$dRule['threshold_value'];
    
    // Map parameter strings to actual variables
    $currentVal = 0;
    if ($p === 'amount') $currentVal = $raw_amount;
    if ($p === 'velocity') $currentVal = (int)$vel_res['velocity'];
    if ($p === 'trust_score') $currentVal = (float)($custRow['trust_score'] ?? 100);
    if ($p === 'age') $currentVal = (int)$now->diff($dob)->y;
    
    $triggered = false;
    if ($o === '>' && $currentVal > $t) $triggered = true;
    if ($o === '<' && $currentVal < $t) $triggered = true;
    if ($o === '=' && $currentVal == $t) $triggered = true;
    if ($o === '>=' && $currentVal >= $t) $triggered = true;

    if ($triggered) {
        $result = "FRAUD";
        $fraud_probability = 95.0; // High confidence for hard rules
        $rule_flag = 1;
        $explain_reason = "Dynamic Rule: " . $dRule['rule_name'];
        if ($dRule['action'] === 'BLOCK') break; // Stop checking if we hit a BLOCK rule
    }
}

//  ML Decision Integration (Only if rules didn't already flag it as high-risk)
if ($output !== null) {
    // Parse the technical DATA_PACK if it exists
    if (preg_match('/DATA_PACK:prob=([0-9.]+),cluster=([0-9]+),rule=([0-9]+)/', $output, $dataMatches)) {
        $logistic_score = (float)$dataMatches[1];
        $cluster_label = (int)$dataMatches[2];
        if ((int)$dataMatches[3] === 1) $rule_flag = 1;
    }

    if ($result === "Legitimate" && strpos($output, 'HYBRID_LOG:') !== false) {
        $parts = explode('HYBRID_LOG:', $output);
        $ml_result = trim($parts[0]);
        
        if (preg_match('/Probability: ([0-9.]+)%/', $parts[1], $matches)) {
            $ml_prob = (float) $matches[1];
            // If ML is very confident it's fraud, we accept the ML's decision
            if ($ml_result === "FRAUD" || $ml_prob > 75) {
                $result = "FRAUD";
                $fraud_probability = $ml_prob;
                
                // Dynamic Reasoning: Determine WHY the AI likely flagged it
                if ($raw_amount > 500 && $velocity > 1) {
                    $explain_reason = "ML: Unusual spending burst for this cardholder";
                } elseif ($raw_amount > 1000) {
                    $explain_reason = "ML: Statistical anomaly in transaction amount ($" . number_format($raw_amount, 2) . ")";
                } elseif ($category === "'Electronics'" || $category === "'Travel'") {
                    $explain_reason = "ML: Transaction at a high-risk merchant category";
                } else {
                    $explain_reason = "ML: Matches historical anomaly in behavioral profile";
                }
            }
        }
    }
}

// Database Insertion
$is_fraud_flag = ($result === "FRAUD") ? 1 : 0;
$location = "Simulated Gateway";

// Explicitly cast to correct types for MySQL
$card_id = (int)$card_id;
$merchant_id = (int)$merchant_id;
$raw_amount = (float)$raw_amount;
$fraud_probability = (float)$fraud_probability;
$is_fraud_flag = (int)$is_fraud_flag;
$rule_flag = (int)$rule_flag;
$logistic_score = (float)$logistic_score;
$cluster_label = (int)$cluster_label;

$stmt = $conn->prepare("INSERT INTO transaction (card_id, merchant_id, amount, location, transaction_time, rule_flag, logistic_score, cluster_label, fraud_probability, fraud_score, fraud_flag) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iidsididdi", $card_id, $merchant_id, $raw_amount, $location, $rule_flag, $logistic_score, $cluster_label, $fraud_probability, $fraud_probability, $is_fraud_flag);

if ($stmt->execute()) {
    $transaction_id = $conn->insert_id;

    // If it's FRAUD, automatically generate the Analyst Alert
    if ($is_fraud_flag === 1) {
        $alert_level = ($fraud_probability > 85) ? 'High' : 'Medium';
        $alert_status = 'Open';

        if ($fraud_probability >= 95 || strpos($explain_reason, 'Rule:') !== false) {
            $alert_level = 'Critical';
            $alert_status = 'Auto-Blocked';
        }

        $alert_stmt = $conn->prepare("INSERT INTO fraud_alert (transaction_id, fraud_probability, alert_level, alert_status, reason) VALUES (?, ?, ?, ?, ?)");
        $alert_stmt->bind_param("idsss", $transaction_id, $fraud_probability, $alert_level, $alert_status, $explain_reason);
        $alert_stmt->execute();
    }

    echo json_encode([
        "status" => "success", 
        "result" => $result, 
        "transaction_id" => $transaction_id,
        "score" => $fraud_probability
    ]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}
?>