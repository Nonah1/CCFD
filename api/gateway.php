<?php
require_once 'dbconn.php';

header('Content-Type: application/json');

if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Database Connection Failed: " . $conn->connect_error
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON"]);
    exit;
}

/* INPUTS*/
$card_id = (int)($data['card_id'] ?? 1);
$merchant_id = (int)($data['merchant_id'] ?? 1);
$amount_val = (float)($data['amount'] ?? 0);

/*MERCHANT DATA*/
$stmt = $conn->prepare("SELECT merchant_category, merchant_country, merchant_location FROM merchant WHERE id = ?");
$stmt->bind_param("i", $merchant_id);
$stmt->execute();
$merchant = $stmt->get_result()->fetch_assoc();

$merchant_category = $merchant['merchant_category'] ?? 'Grocery';
$merchant_country = $merchant['merchant_country'] ?? 'Kenya';
$merchant_location = $merchant['merchant_location'] ?? 'Nairobi';

/* -----------------------------
   CUSTOMER DATA
------------------------------*/
$stmt = $conn->prepare("
    SELECT c.date_of_birth, c.trust_score, c.country
    FROM customer c
    JOIN card ON c.id = card.customer_id
    WHERE card.id = ?
");
$stmt->bind_param("i", $card_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

$dob = new DateTime($customer['date_of_birth'] ?? '1990-01-01');
$age_val = (int)(new DateTime())->diff($dob)->y;

$deviceScore_val = (float)($customer['trust_score'] ?? 100);
$cust_country = $customer['country'] ?? 'Kenya';

/* -----------------------------
   FEATURE ENGINEERING
------------------------------*/
$hour_val = (int)date('H');

$stmt = $conn->prepare("SELECT COUNT(*) as v FROM transactions WHERE card_id = ? AND transaction_time >= NOW() - INTERVAL 1 DAY");
$stmt->bind_param("i", $card_id);
$stmt->execute();
$velocity_val = (int)$stmt->get_result()->fetch_assoc()['v'];

$foreign_val = (strtolower($cust_country) !== strtolower($merchant_country)) ? 1 : 0;

$stmt = $conn->prepare("SELECT location FROM transactions WHERE card_id = ? ORDER BY transaction_time DESC LIMIT 1");
$stmt->bind_param("i", $card_id);
$stmt->execute();
$last = $stmt->get_result()->fetch_assoc();

$mismatch_val = ($last && strtolower($last['location']) !== strtolower($merchant_location)) ? 1 : 0;

/* -----------------------------
   DEFAULT MODEL OUTPUTS
------------------------------*/
$result = "LEGITIMATE";
$fraud_probability = 5.0;
$rule_flag = 0;
$rf_probability = 0.0;
$cluster_label = 0;
$if_anomaly_score = 0.0;
$explain_reason = "Normal transaction pattern";

/* -----------------------------
   MICRO SERVICE (IF ANY)
------------------------------*/
$payload = json_encode([
    "amount" => $amount_val,
    "velocity" => $velocity_val,
    "foreign" => $foreign_val,
    "device_score" => $deviceScore_val,
    "mismatch" => $mismatch_val,
    "age" => $age_val,
    "hour" => $hour_val,
    "category" => $merchant_category
]);

$ch = curl_init("http://127.0.0.1:5000/predict");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT_MS => 2000
]);

$response = curl_exec($ch);
curl_close($ch);

if ($response) {
    $res = json_decode($response, true);

    if (($res['status'] ?? '') === 'success') {
        $rf_probability = (float)$res['fraud_probability'];
        $cluster_label = (int)$res['anomaly_flag'];
        $rule_flag = (int)$res['rule_flag'];
        $if_anomaly_score = (float)($res['anomaly_score'] ?? 0);

        $fraud_probability = $rf_probability * 100;
        $explain_reason = $res['hybrid_log'] ?? $explain_reason;

        if (!empty($res['is_fraud'])) {
            $result = "FRAUD";
        }
    }
}

/* -----------------------------
   HEURISTIC RULES
------------------------------*/
if ($velocity_val > 3) {
    $result = "FRAUD";
    $fraud_probability = 89;
    $rule_flag = 1;
    $explain_reason = "High velocity attack";
}

if ($foreign_val && $amount_val > 100) {
    $result = "FRAUD";
    $fraud_probability = 88;
    $rule_flag = 1;
}

if ($mismatch_val && $amount_val > 100) {
    $result = "FRAUD";
    $fraud_probability = 90;
    $rule_flag = 1;
}

if ($deviceScore_val < 60 && $amount_val > 100) {
    $result = "FRAUD";
    $fraud_probability = 82;
    $rule_flag = 1;
}

/* -----------------------------
   DYNAMIC RULES
------------------------------*/
$rules = $conn->query("SELECT * FROM rule WHERE is_active = 1");

while ($r = $rules->fetch_assoc()) {
    $val = match ($r['parameter']) {
        'amount' => $amount_val,
        'velocity' => $velocity_val,
        'trust_score' => $deviceScore_val,
        'age' => $age_val,
        default => 0
    };

    $trigger = false;

    if ($r['operator'] === '>' && $val > $r['threshold_value']) $trigger = true;
    if ($r['operator'] === '<' && $val < $r['threshold_value']) $trigger = true;
    if ($r['operator'] === '>= ' && $val >= $r['threshold_value']) $trigger = true;

    if ($trigger) {
        $result = "FRAUD";
        $fraud_probability = 95;
        $rule_flag = 1;
        $explain_reason = "Rule: " . $r['rule_name'];
    }
}

/* -----------------------------
   SAVE TRANSACTION
------------------------------*/
$is_fraud = ($result === "FRAUD") ? 1 : 0;

$stmt = $conn->prepare("
    INSERT INTO transactions (card_id, merchant_id, amount, location, transaction_time)
    VALUES (?, ?, ?, 'Gateway', NOW())
");
$stmt->bind_param("iid", $card_id, $merchant_id, $amount_val);
$stmt->execute();

$transaction_id = $conn->insert_id;

/* -----------------------------
   SAVE ML RESULTS
------------------------------*/
$stmt = $conn->prepare("
    INSERT INTO fraud_results
    (transaction_id, rule_flag, rf_prediction, rf_probability,
     cluster_label, if_prediction, if_anomaly_score,
     fraud_probability, fraud_flag, hybrid_log)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$rf_pred = $rf_probability >= 0.5 ? 1 : 0;
$if_pred = $cluster_label === 1 ? 1 : 0;

$stmt->bind_param(
    "iiidiiddis",
    $transaction_id,
    $rule_flag,
    $rf_pred,
    $rf_probability,
    $cluster_label,
    $if_pred,
    $if_anomaly_score,
    $fraud_probability,
    $is_fraud,
    $explain_reason
);

$stmt->execute();

/* -----------------------------
   CREATE ALERT
------------------------------*/
if ($is_fraud) {

    $level = 'Medium';
    $status = 'Open';

    if ($fraud_probability >= 90 && $rule_flag) {
        $level = 'Critical';
        $status = 'Auto-Blocked';
    } elseif ($fraud_probability >= 70) {
        $level = 'High';
    }

    $stmt = $conn->prepare("
        INSERT INTO fraud_alert (transaction_id, fraud_probability, alert_level, alert_status, reason)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "idsss",
        $transaction_id,
        $fraud_probability,
        $level,
        $status,
        $explain_reason
    );

    $stmt->execute();
}

/* -----------------------------
   RESPONSE
------------------------------*/
echo json_encode([
    "status" => "success",
    "result" => $result,
    "transaction_id" => $transaction_id,
    "fraud_probability" => $fraud_probability,
    "rule_flag" => $rule_flag,
    "hybrid_log" => $explain_reason
]);
?>