<?php
// connect to MySQL db
require_once 'api/dbconn.php';

$tables = [
    //admins and analysts
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(20) DEFAULT 'analyst',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    // merchants where credit cards are swiped
    "CREATE TABLE IF NOT EXISTS merchant (
        id INT AUTO_INCREMENT PRIMARY KEY,
        merchant_name VARCHAR(255) NOT NULL,
        merchant_category VARCHAR(100) NOT NULL,
        merchant_location VARCHAR(255) NOT NULL,
        merchant_country VARCHAR(100) NOT NULL
    )",
    // holders of cards
    "CREATE TABLE IF NOT EXISTS customer (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone_number VARCHAR(20) NOT NULL,
        country VARCHAR(100) DEFAULT 'Kenya',
        date_of_birth DATE,
        trust_score FLOAT DEFAULT 100.0,
        account_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    // customer cards
    "CREATE TABLE IF NOT EXISTS card (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        card_number VARCHAR(25) NOT NULL,
        issue_date DATE NOT NULL,
        expiry_date DATE NOT NULL,
        status VARCHAR(50) DEFAULT 'Active',
        FOREIGN KEY (customer_id) REFERENCES customer(id) ON DELETE CASCADE
    )",
    // transaction tables 
    "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        card_id INT NOT NULL,
        merchant_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        location VARCHAR(255) NOT NULL,
        transaction_time DATETIME NOT NULL,
        FOREIGN KEY (card_id) REFERENCES card(id) ON DELETE CASCADE,
        FOREIGN KEY (merchant_id) REFERENCES merchant(id) ON DELETE CASCADE
    )",
       //   rules managed by admins 
    "CREATE TABLE IF NOT EXISTS rule (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rule_name VARCHAR(255) NOT NULL,
        parameter VARCHAR(100) NOT NULL,
        operator VARCHAR(10) NOT NULL,
        threshold_value FLOAT NOT NULL,
        action VARCHAR(20) DEFAULT 'FLAG',
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    //fraud results
    "CREATE TABLE IF NOT EXISTS fraud_results (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT NOT NULL UNIQUE,
        rule_flag BOOLEAN DEFAULT FALSE,

        rf_prediction BOOLEAN,
        rf_probability FLOAT,

        if_prediction BOOLEAN,
        if_anomaly_score FLOAT,

        cluster_label INT DEFAULT 0,

        hybrid_log TEXT,

        fraud_probability FLOAT,
        fraud_flag BOOLEAN DEFAULT FALSE,
        FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
    )",
    // fraud rule matches
    "CREATE TABLE IF NOT EXISTS fraud_rule_match (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fraud_result_id INT NOT NULL,
        rule_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (fraud_result_id) REFERENCES fraud_results(id) ON DELETE CASCADE,
    FOREIGN KEY (rule_id) REFERENCES rule(id) ON DELETE CASCADE
    )",
    // alerts
    "CREATE TABLE IF NOT EXISTS fraud_alert (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT NOT NULL UNIQUE,
        fraud_probability FLOAT NOT NULL,
        alert_level VARCHAR(20) NOT NULL,
        alert_status VARCHAR(20) DEFAULT 'Open',
        reason VARCHAR(255) DEFAULT 'Anomalous Behavior Detected',
        alert_createdat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
    )",
    // investigations opened 
    "CREATE TABLE IF NOT EXISTS investigation (
        id INT AUTO_INCREMENT PRIMARY KEY,
        alert_id INT NOT NULL,
        user_id INT,
        status VARCHAR(50) DEFAULT 'Pending',
        notes TEXT,
        decision VARCHAR(50) DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        resolved_at DATETIME,
        FOREIGN KEY (alert_id) REFERENCES fraud_alert(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )",
 
];

// 3. Execute the table creations and verify success
$success = true;
foreach ($tables as $sql) {
    if ($conn->query($sql) !== TRUE) {
        echo "Error creating table: " . $conn->error . "<br>";
        $success = false;
    }
}



if ($success) {
    echo "<h1>Database Setup Complete!</h1>";
    echo "<p>All system tables created successfully! </p>";
    
}
$conn->close();
?>
