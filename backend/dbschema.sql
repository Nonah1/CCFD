CREATE DATABASE IF NOT EXISTS CreditCardFraud;
USE CreditCardFraud;

CREATE TABLE users(
UniqueID INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
email VARCHAR(50) NOT NULL UNIQUE,
role VARCHAR(25) NOT NULL,
password VARCHAR(255) NOT NULL
);

CREATE TABLE card(
cardID INT AUTO_INCREMENT PRIMARY KEY,
card_number VARCHAR(16) NOT NULL,
cardholder_name VARCHAR(100) NOT NULL,
expiry_date DATE NOT NULL,
status VARCHAR(20) DEFAULT 'Active'
);

CREATE TABLE transactions(
transactionID INT AUTO_INCREMENT PRIMARY KEY,
cardID INT NOT NULL,
amount DECIMAL(10,2) NOT NULL,
location VARCHAR(100),
transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
merchant VARCHAR(100)

FOREIGN KEY (cardID) REFERENCES card(cardID)
    ON DELETE CASCADE
);

CREATE TABLE fraud_result(
fraudID INT AUTO_INCREMENT PRIMARY KEY,
transactionID INT NOT NULL UNIQUE,
rule_flag BOOLEAN,
logistic_score FLOAT,
cluster_label INT,
fraud_probability FLOAT,
fraud_status VARCHAR(20),

FOREIGN KEY (transactionID) REFERENCES transactions(transactionID)
    ON DELETE CASCADE
);

CREATE TABLE investigations(
investigationID INT AUTO_INCREMENT PRIMARY KEY,
fraudID INT,
userID INT,
decision VARCHAR(50),
investigation_date DATETIME DEFAULT CURRENT_TIMESTAMP,
notes TEXT,

FOREIGN KEY (fraudID) REFERENCES fraud_result(fraudID),
FOREIGN KEY (userID) REFERENCES users(UniqueID)
);
