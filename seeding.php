<?php
// this script populates the db with dummy data.

require_once 'api/dbconn.php';

echo "<h1>Seeding the db</h1>";

$seeds = [
    // remove any tables and start fresh
    "SET FOREIGN_KEY_CHECKS = 0",
    "TRUNCATE TABLE users",
    "TRUNCATE TABLE merchant",
    "TRUNCATE TABLE customer",
    "TRUNCATE TABLE card",
    "TRUNCATE TABLE transactions",
    "TRUNCATE TABLE fraud_results",
    "TRUNCATE TABLE fraud_alert",
    "TRUNCATE TABLE fraud_rule_match",
    "TRUNCATE TABLE investigation",
    "SET FOREIGN_KEY_CHECKS = 1",

    // sys users
    "INSERT INTO users (id, first_name, last_name, email, password, role) VALUES 
    (1, 'System', 'Admin', 'admin@ccfd.com', '" . password_hash('admin123', PASSWORD_BCRYPT) . "', 'admin'),
    (2, 'Lead', 'Analyst', 'analyst@ccfd.com', '" . password_hash('analyst123', PASSWORD_BCRYPT) . "', 'analyst')",

    //  merchants
    "INSERT INTO merchant (id, merchant_name, merchant_category, merchant_location, merchant_country) VALUES 
    (1, 'Carrefour Hypermarket', 'Grocery', 'Nairobi', 'Kenya'),
    (2, 'Naivas Supermarket', 'Grocery', 'Mombasa', 'Kenya'),
    (3, 'Jumia Online Shopping', 'Electronics', 'Lagos', 'Nigeria'),
    (4, 'Quickmart Store', 'Grocery', 'Nakuru', 'Kenya'),
    (5, 'Shell Petrol Station', 'Travel', 'Kampala', 'Uganda'),
    (6, 'Amazon Global', 'Electronics', 'Seattle', 'USA'),
    (7, 'Apple Store', 'Electronics', 'California', 'USA'),
    (8, 'Java House Coffee', 'Food', 'Nairobi', 'Kenya')",

    // card holders
    "INSERT INTO customer (id, first_name, last_name, email, date_of_birth, trust_score) VALUES 
    (1, 'John', 'Doe', 'john@example.com', '1980-05-15', 90),
    (2, 'Jane', 'Smith', 'jane@example.com', '1992-08-20', 85),
    (3, 'Bob', 'Johnson', 'bob@example.com', '1975-01-10', 95),
    (4, 'Alice', 'Williams', 'alice@example.com', '2000-11-05', 70),
    (5, 'Charlie', 'Brown', 'charlie@example.com', '1960-03-30', 99),
    (6, 'David', 'Miller', 'david@example.com', '1985-02-14', 88),
    (7, 'Sarah', 'Wilson', 'sarah@example.com', '1995-07-22', 92),
    (8, 'James', 'Taylor', 'james@example.com', '1970-11-03', 96),
    (9, 'Linda', 'Anderson', 'linda@example.com', '1965-09-18', 90),
    (10, 'Robert', 'Thomas', 'robert@example.com', '1982-12-05', 85),
    (11, 'Emily', 'Jackson', 'emily@example.com', '1998-04-30', 94),
    (12, 'Michael', 'White', 'michael@example.com', '1978-08-12', 87),
    (13, 'Jessica', 'Harris', 'jessica@example.com', '1991-01-25', 91),
    (14, 'William', 'Martin', 'william@example.com', '1968-06-08', 93),
    (15, 'Elizabeth', 'Garcia', 'elizabeth@example.com', '1989-10-17', 89)",

    // profiles
    "INSERT INTO card (id, customer_id, card_number, issue_date, expiry_date) VALUES 
    (1, 1, '4000111122223333', '2023-01-01', '2028-12-31'),
    (2, 2, '5000111122223333', '2022-10-01', '2027-10-31'),
    (3, 3, '4000111122224444', '2024-01-01', '2029-01-31'),
    (4, 4, '5000111122225555', '2021-05-01', '2026-05-31'),
    (5, 5, '3000111122226666', '2025-08-01', '2030-08-31'),
    (6, 6, '4000111122220006', '2023-12-01', '2028-12-31'),
    (7, 7, '5000111122220007', '2022-10-01', '2027-10-31'),
    (8, 8, '4000111122220008', '2024-01-01', '2029-01-31'),
    (9, 9, '5000111122220009', '2021-05-01', '2026-05-31'),
    (10, 10, '3000111122220010', '2025-08-01', '2030-08-31'),
    (11, 11, '4000111122220011', '2023-12-01', '2028-12-31'),
    (12, 12, '5000111122220012', '2022-10-01', '2027-10-31'),
    (13, 13, '4000111122220013', '2024-01-01', '2029-01-31'),
    (14, 14, '5000111122220014', '2021-05-01', '2026-05-31'),
    (15, 15, '3000111122220015', '2025-08-01', '2030-08-31')"
];

foreach ($seeds as $sql) {
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>Success: " . substr($sql, 0, 60) . "...</p>";
    } else {
        echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
    }
}

// verify cards exist
$res = $conn->query("SELECT COUNT(*) as count FROM card");
$row = $res->fetch_assoc();
echo "<h3>Seeding Complete! Total Cards in System: " . $row['count'] . "</h3>";

if ($row['count'] == 0) {
    echo "<p style='color: red; font-weight: bold;'> WARNING: No cards were created. Please check your MySQL permissions.</p>";
} else {
    echo "<p>Your system is now fully populated.</p>";
}

echo "<a href='index.php' style='padding: 10px 20px; background: #2c3e50; color: white; text-decoration: none; border-radius: 4px;'>Go Back</a>";
// Insert sample transactions and fraud results for investigators to review
$samples = [
    ['card_id'=>1,'merchant_id'=>7,'amount'=>2500.00,'location'=>'California','time'=>'-1 hour','fraud_prob'=>92.5,'rf_prob'=>90.1,'if_score'=>-0.45,'rf_pred'=>1,'if_pred'=>1,'reason'=>'High amount at unusual location'],
    ['card_id'=>4,'merchant_id'=>3,'amount'=>150.00,'location'=>'Lagos','time'=>'-2 hours','fraud_prob'=>12.0,'rf_prob'=>10.5,'if_score'=>0.12,'rf_pred'=>0,'if_pred'=>0,'reason'=>'Low risk purchase'],
    ['card_id'=>2,'merchant_id'=>6,'amount'=>1800.00,'location'=>'Seattle','time'=>'-30 minutes','fraud_prob'=>85.0,'rf_prob'=>82.3,'if_score'=>-0.32,'rf_pred'=>1,'if_pred'=>1,'reason'=>'High velocity and foreign country'],
    ['card_id'=>5,'merchant_id'=>1,'amount'=>45.00,'location'=>'Nairobi','time'=>'-10 minutes','fraud_prob'=>5.0,'rf_prob'=>4.2,'if_score'=>0.05,'rf_pred'=>0,'if_pred'=>0,'reason'=>'Routine grocery purchase']
];

foreach ($samples as $s) {
    $tt = date('Y-m-d H:i:s', strtotime($s['time']));
    $ins = $conn->prepare("INSERT INTO transactions (card_id, merchant_id, amount, location, transaction_time) VALUES (?,?,?,?,?)");
    $ins->bind_param('iiiss', $s['card_id'], $s['merchant_id'], $s['amount'], $s['location'], $tt);
    if ($ins->execute()) {
        $txid = $conn->insert_id;
        // insert fraud_results (with cluster_label and hybrid_log)
        $fr = $conn->prepare("INSERT INTO fraud_results (transaction_id, rule_flag, rf_prediction, rf_probability, cluster_label, if_prediction, if_anomaly_score, fraud_probability, fraud_flag, hybrid_log) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $rule_flag = ($s['rf_pred'] || $s['if_pred']) ? 1 : 0;
        $rf_prediction = $s['rf_pred'];
        $rf_probability = $s['rf_prob'];
        $cluster_label = $s['if_pred'] ? 1 : 0;
        $if_prediction = $s['if_pred'];
        $if_anomaly_score = $s['if_score'];
        $fraud_probability = $s['fraud_prob'];
        $fraud_flag = ($fraud_probability >= 50) ? 1 : 0;
        $hybrid_log = sprintf('Seeded: RF=%.2f%% | IF_score=%s | Reason: %s', $rf_probability, $if_anomaly_score, $s['reason']);
        $fr->bind_param('iiidiiddis', $txid, $rule_flag, $rf_prediction, $rf_probability, $cluster_label, $if_prediction, $if_anomaly_score, $fraud_probability, $fraud_flag, $hybrid_log);
        $fr->execute();

        // create alert for high fraud_probability
        if ($fraud_flag) {
            $lvl = $fraud_probability >= 90 ? 'Critical' : ($fraud_probability >= 70 ? 'High' : 'Medium');
            $a = $conn->prepare("INSERT INTO fraud_alert (transaction_id, fraud_probability, alert_level, reason) VALUES (?,?,?,?)");
            $a->bind_param('idss', $txid, $fraud_probability, $lvl, $s['reason']);
            $a->execute();
        }
    }
}

$conn->close();
?>