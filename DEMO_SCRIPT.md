# CCFD Panel Demonstration Script

## System Overview
This is a **hybrid credit card fraud detection system** combining:
- **PHP Web Interface** (Dashboard, Investigations, Management)
- **Python ML Microservice** (Random Forest + Isolation Forest ensemble on port 5000)
- **MySQL Database** (Real-time transaction recording and alert tracking)
- **Heuristic Rules Engine** (Velocity, foreign transaction, amount mismatch checks)

---

## Pre-Demonstration Setup

### 1. Verify Database Connection
```sql
-- Check credentials in .env file
DB_SERVER=localhost
DB_USER=root
DB_PASS=root
DB_NAME=CCFD_fraud_detection
```

### 2. Start the ML Microservice (Port 5000)
**Terminal Window 1:**
```bash
cd c:\Users\user\Desktop\CCFD\ai_engine
python predictor_service.py
```

**Expected Output:**
```
Starting fraud detection microservice on port 5000...
Server started successfully. Listening on http://localhost:5000
```

### 3. Start the PHP Web Server (Port 8000)
**Terminal Window 2:**
```bash
cd c:\Users\user\Desktop\CCFD
php -S 127.0.0.1:8000
```

**Expected Output:**
```
[timestamp] Listening on http://127.0.0.1:8000
```

---

## Database Verification Queries

### Query 1: System Health Check
**Show this to verify the database is initialized correctly:**
```sql
SELECT 
  'transactions' AS table_name, COUNT(*) AS row_count 
FROM transactions
UNION ALL
SELECT 'fraud_results', COUNT(*) FROM fraud_results
UNION ALL
SELECT 'fraud_alert', COUNT(*) FROM fraud_alert
UNION ALL
SELECT 'customers', COUNT(*) FROM customers
UNION ALL
SELECT 'merchants', COUNT(*) FROM merchants;
```

**Expected: All tables populated, transactions count > 0**

### Query 2: Recent Fraud Alerts
**To show active fraud detection:**
```sql
SELECT 
  t.id,
  c.name AS customer,
  m.name AS merchant,
  t.amount,
  t.location,
  fr.fraud_probability,
  fr.anomaly_flag,
  fr.rule_flag,
  fa.alert_type,
  t.transaction_time
FROM transactions t
LEFT JOIN customers c ON t.card_id = c.id
LEFT JOIN merchants m ON t.merchant_id = m.id
LEFT JOIN fraud_results fr ON t.id = fr.transaction_id
LEFT JOIN fraud_alert fa ON t.id = fa.transaction_id
WHERE fa.alert_type IS NOT NULL
ORDER BY t.transaction_time DESC
LIMIT 10;
```

---

## Demonstration Flow

### Phase 1: Login (2 minutes)
**Navigate to:** `http://127.0.0.1:8000/views/login.php`

**Credentials:**
- Username: `analyst1`
- Password: `password123`

**Show:** Security features - CSRF tokens, secure session handling

---

### Phase 2: Dashboard Overview (3 minutes)
**Navigate to:** `http://127.0.0.1:8000/views/management.php`

**Show these KPIs:**
1. **Total Transactions** - Real-time count
2. **Fraud Cases Detected** - ML + rule-based combined score
3. **Detection Rate** - Percentage accuracy
4. **Risk Score Distribution** - Chart showing high/medium/low risk bands

**Key Observation:** The dashboard uses LEFT JOIN between transactions and fraud_results tables to correctly aggregate fraud flags with merchant categories and hourly patterns.

---

### Phase 3: Test Transaction (5 minutes)

#### 3a: Generate Approved Transaction
**Navigate to:** `http://127.0.0.1:8000/test_manual.php`

**Enter:**
- Card: Select any card from dropdown
- Merchant: Select category with normal frequency (e.g., Grocery, Gas)
- Amount: $50-$150 (typical range)
- **Click: Execute Transaction**

**Expected Result:**
- ✅ Transaction Approved
- ML scores: fraud_probability < 0.3
- No rules triggered

**Show panel:** How gateway.php features engineered this transaction:
- Velocity check: 1 transaction in last hour ✓
- Location check: Same city as registered ✓
- Amount check: Within customer average ✓

#### 3b: Generate Flagged Transaction
**Enter:**
- Card: Same card as above
- Merchant: Different category (e.g., Casino or Online Travel if grocery before)
- Amount: $2000+ (significantly above customer average)
- **Click: Execute Transaction**

**Expected Result:**
- ⚠️ Transaction Flagged
- ML scores: fraud_probability > 0.7 OR anomaly_flag = 1
- Rules triggered: "High Amount Mismatch" + "Velocity Spike"

---

### Phase 4: Investigations Interface (4 minutes)
**Navigate to:** `http://127.0.0.1:8000/views/investigations.php`

**Show the Live Feed:**
- Both transactions appear in real-time
- Approved transaction: gray background, no alert
- Flagged transaction: red background, ALERT badge
- View shows: customer, merchant, amount, fraud_flag, timestamp

**Analyst Workflow:**
1. Click on flagged transaction row
2. Opens investigation detail panel
3. Shows: Full transaction features, ML metadata, rule chain that triggered

**Query executing behind scenes (line 23-27):**
```php
SELECT 
  t.*, 
  fr.fraud_flag, 
  fr.fraud_probability, 
  fr.anomaly_flag, 
  fr.rule_flag,
  fa.alert_type
FROM transactions t
LEFT JOIN fraud_results fr ON t.id = fr.transaction_id
LEFT JOIN fraud_alert fa ON t.id = fa.transaction_id
ORDER BY t.transaction_time DESC;
```

---

### Phase 5: Rules Engine Explanation (3 minutes)

**Navigate to:** `http://127.0.0.1:8000/views/management.php` → Rules List

**Show these rules (from api/rules.php):**

```
Rule 1: Velocity Spike
- Condition: > 3 transactions in last 1 hour
- Risk: High (suspicious burst activity)

Rule 2: Foreign Transaction
- Condition: transaction_location ≠ customer_country
- Risk: Medium-High (geographic anomaly)

Rule 3: Amount Mismatch
- Condition: amount > 2x customer_average_amount
- Risk: High (unusual spending spike)

Rule 4: Merchant Risk
- Condition: merchant_category = High-Risk (Jewelry, Casino)
- Risk: Medium (inherent category risk)

Rule 5: Trust Score Below Threshold
- Condition: calculated_trust_score < 0.5
- Risk: High (model confidence too low)
```

**Code reference in api/gateway.php (lines 197-227):**
- Each rule adds to heuristic_score
- If any single rule triggers: rule_flag = 1
- Hybrid decision: (fraud_probability > 0.5) OR (rule_flag = 1 AND heuristic_score > 2)

---

## Microservice Architecture (Technical Deep Dive)

### ML Predictor Service (ai_engine/predictor_service.py)
**Port:** 5000

**Endpoint:** `POST /predict`

**Request Payload:**
```json
{
  "features": {
    "amount": 150.00,
    "hour": 14,
    "merchant_category": "Grocery",
    "days_since_last": 2,
    "velocity": 1,
    "location_mismatch": 0,
    "avg_amount": 120.00
  }
}
```

**Response:**
```json
{
  "fraud_probability": 0.12,
  "anomaly_flag": 0,
  "rule_flag": 0,
  "hybrid_log": "Low risk: fraud_prob=0.12, anomaly=0, rules=0"
}
```

**Models Loaded:**
- `random_forest.pkl` - Scikit-learn trained on historical data
- `isolation_forest.pkl` - Unsupervised anomaly detection
- `scaler.pkl` - Feature normalization (StandardScaler)
- `label_encoders.pkl` - Categorical encoding for merchant/location

---

## Key Technical Points to Emphasize

### 1. Database Schema Consistency
- All queries correctly reference `transactions` table (plural)
- fraud_flag lives in `fraud_results` table (joined via transaction_id)
- Demonstrates proper SQL normalization and join operations

### 2. Real-Time Processing Pipeline
```
Transaction Input → Feature Engineering → ML Microservice (Port 5000)
  ↓
Heuristic Rules Check → Hybrid Score Calculation
  ↓
Database Insert (transactions, fraud_results, fraud_alert tables)
  ↓
Live Dashboard Update (investigations.php)
```

### 3. Ensemble Approach
- **ML Component**: Random Forest (trained) + Isolation Forest (anomaly)
- **Rule Component**: 5 domain-expert rules with risk weighting
- **Hybrid Decision**: Combines both signals for robust detection

### 4. Security Features
- .env environment variables for DB credentials
- CSRF tokens on all forms (login.php, management.php)
- Session hardening (secure session handling in auth.php)
- Input validation in gateway.php (merchant/customer ID verification)

---

## Troubleshooting During Demo

### Issue: "Port 5000 already in use"
```bash
# Kill existing Python process
taskkill /F /IM python.exe

# Or find which process uses port 5000
netstat -ano | findstr :5000
```

### Issue: "Unknown column 't.fraud_flag'"
**This is FIXED.** The schema now correctly uses:
- `transactions` table for transaction data
- `fraud_results` table for fraud_flag (joined via transaction_id)
- All PHP files updated to use proper LEFT JOINs

### Issue: "No records in fraud_alert table"
This is normal. Alerts populate only when rules trigger or fraud_probability > 0.7. Generate the high-value flagged transaction to see alerts populate.

---

## Final Checklist Before Presenting

- [ ] Predictor service running on port 5000 (no errors)
- [ ] PHP server running on port 8000 (no errors)
- [ ] MySQL database connected and initialized
- [ ] Test login with credentials (analyst1/password123)
- [ ] Run both transaction examples and verify results in investigations.php
- [ ] Have SQL queries ready to show panel the data model
- [ ] Practice the 20-minute flow above once end-to-end

**Total Demo Time:** ~20 minutes with Q&A

---

## Post-Demo Queries for Panel

If asked for evidence, run these in MySQL:

**1. Proof of Detection:**
```sql
SELECT COUNT(*) as total_transactions, 
       SUM(CASE WHEN fraud_flag = 1 THEN 1 ELSE 0 END) as detected_frauds,
       ROUND(100.0 * SUM(CASE WHEN fraud_flag = 1 THEN 1 ELSE 0 END) / COUNT(*), 2) as detection_rate
FROM transactions t
LEFT JOIN fraud_results fr ON t.id = fr.transaction_id;
```

**2. Model Performance:**
```sql
SELECT 
  CASE WHEN fraud_probability > 0.7 THEN 'High Risk' 
       WHEN fraud_probability > 0.4 THEN 'Medium Risk' 
       ELSE 'Low Risk' END as risk_level,
  COUNT(*) as count,
  AVG(fraud_probability) as avg_score
FROM fraud_results
GROUP BY risk_level;
```

**3. Rules Effectiveness:**
```sql
SELECT 
  CASE WHEN rule_flag = 1 THEN 'Rules Triggered' ELSE 'Rules Not Triggered' END,
  CASE WHEN fraud_flag = 1 THEN 'Fraud Detected' ELSE 'Clean' END,
  COUNT(*) as occurrences
FROM transactions t
LEFT JOIN fraud_results fr ON t.id = fr.transaction_id
GROUP BY rule_flag, fraud_flag;
```

---

**Good luck with your panel presentation!** 🎯
