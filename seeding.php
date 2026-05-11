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
    "TRUNCATE TABLE transaction",
    "TRUNCATE TABLE fraud_alert",
    "SET FOREIGN_KEY_CHECKS = 1",

    // sys users
    "INSERT INTO users (id, first_name, last_name, email, password, role) VALUES 
    (1, 'System', 'Admin', 'admin@ccfd.com', '" . password_hash('admin123', PASSWORD_BCRYPT) . "', 'admin'),
    (2, 'Lead', 'Analyst', 'analyst@ccfd.com', '" . password_hash('analyst123', PASSWORD_BCRYPT) . "', 'analyst')",

    //  merchants
    "INSERT INTO merchant (id, merchant_name, merchant_category) VALUES 
    (1, 'Carrefour Hypermarket', 'Grocery'),
    (2, 'Naivas Supermarket', 'Grocery'),
    (3, 'Jumia Online Shopping', 'Electronics'),
    (4, 'Quickmart Store', 'Grocery'),
    (5, 'Shell Petrol Station', 'Travel'),
    (6, 'Amazon Global', 'Electronics'),
    (7, 'Apple Store', 'Electronics'),
    (8, 'Java House Coffee', 'Food')",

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
$conn->close();
?>