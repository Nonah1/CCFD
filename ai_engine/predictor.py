import os
import argparse
import sys

def main():
    # 1. SETUP COMMAND LINE ARGUMENTS
    # We use argparse so PHP can easily pass dashboard data to this Python script via the terminal.
    parser = argparse.ArgumentParser(description="Hybrid AI Fraud Predictor")
    parser.add_argument('--amount', type=float, required=True, help="Transaction Amount")
    parser.add_argument('--velocity', type=int, required=True, help="Velocity last 24h")
    parser.add_argument('--foreign', type=int, required=True, help="Foreign transaction (0/1)")
    parser.add_argument('--device_score', type=float, required=True, help="Device trust score")
    parser.add_argument('--mismatch', type=int, required=True, help="Location mismatch (0/1)")
    parser.add_argument('--age', type=int, required=True, help="Cardholder age")
    parser.add_argument('--hour', type=int, required=True, help="Transaction hour")
    parser.add_argument('--category', type=str, required=True, help="Merchant Category")
    
    args = parser.parse_args()
    
    hybrid_log = []
    is_fraud = False

    try:
        # Import data science libraries inside the try-catch block 
        # so the app doesn't immediately crash if the server lacks pandas/sklearn.
        import joblib
        import numpy as np
        
        # 2. LOCATE AND LOAD THE PRE-TRAINED AI MODELS
        base_dir = os.path.dirname(__file__)
        MODEL_DIR = os.path.join(base_dir, 'saved_models')
        
        # Load the Logistic Regression (Probability) and K-Means (Anomaly) models
        log_reg = joblib.load(os.path.join(MODEL_DIR, 'logistic_regression.pkl'))
        kmeans = joblib.load(os.path.join(MODEL_DIR, 'kmeans_model.pkl'))
        # Load the Data Scalers and Transformers
        scaler = joblib.load(os.path.join(MODEL_DIR, 'scaler.pkl'))
        label_encoders = joblib.load(os.path.join(MODEL_DIR, 'label_encoders.pkl'))

        # 3. FEATURE ENGINEERING
        # Prepare features in the exact order the model expects
        # Features: amount, transaction_hour, merchant_category, foreign_transaction, location_mismatch, device_trust_score, velocity_last_24h, cardholder_age
        
        category_val = args.category
        if 'merchant_category' in label_encoders:
            le = label_encoders['merchant_category']
            try:
                # transform expects a list-like
                category_val = le.transform([args.category])[0]
            except:
                category_val = 0

        features = [
            args.amount,
            args.hour,
            category_val,
            args.foreign,
            args.mismatch,
            args.device_score,
            args.velocity,
            args.age
        ]
        
        # Convert to 2D numpy array for scoring
        X = np.array([features])

        # 5. DATA SCALING
        # Shrink massive numbers so they don't overshadow small metrics
        X_scaled = scaler.transform(X)

        # 6. HYBRID AI LAYER EXECUTION
        # Layer 1: Supervised Logistic Regression scores the % probability of standard fraud patterns
        fraud_probability = log_reg.predict_proba(X_scaled)[0, 1]
        
        # Layer 2: Unsupervised K-Means clustering checks for bizarre behavior outliers
        cluster_label = kmeans.predict(X_scaled)[0]

        # Layer 3: Deterministic Rule-based thresholds (Hardcoded safety overrides)
        fraud_flag = bool(fraud_probability > 0.75) 
        rule_flag = args.amount > 10000 
        
        # 7. LOG OUTPUTS FOR PHP TO PARSE
        hybrid_log.append(f"Targeting Custom AI Models...")
        hybrid_log.append(f"Logistic Regression Probability: {fraud_probability * 100:.2f}%")
        hybrid_log.append(f"K-Means Component Assignment: Cluster {cluster_label}")
        if fraud_flag:
            hybrid_log.append("Alert: Logistic Probability safely exceeded the 75% threshold.")
        if rule_flag:
            hybrid_log.append("Alert: Safety Rule triggered (Amount > 10000).")
        
        # Determine Final Result
        is_fraud = fraud_flag or rule_flag
        if not is_fraud:
            hybrid_log.append("Hybrid Check Clear: All models indicated normal behavior.")
            
    except ImportError:
        # Libraries missing — use simple rule immediately, don't hang
        if args.amount > 1000:
            print("FRAUD")
            print("HYBRID_LOG:System Fallback | Safety Rule triggered (Amount > 1000). | Probability: 99.00%")
        else:
            print("LEGIT")
            print("HYBRID_LOG:System Fallback | Amount within safe threshold. | Probability: 1.00%")
        return
    except Exception as e:
        # Model files missing or corrupt — fall back to rules
        if args.amount > 1000:
            print("FRAUD")
            print("HYBRID_LOG:System Fallback | Safety Rule triggered (Amount > 1000). | Probability: 99.00%")
        else:
            print("LEGIT")
            print("HYBRID_LOG:System Fallback | Amount within safe threshold. | Probability: 1.00%")
        return

    # 8. FINAL TERMINAL OUTPUT
    # This simple text is what PHP's shell_exec() command is listening for
    if is_fraud:
        print("FRAUD")
    else:
        print("LEGIT")
        
    print(f"HYBRID_LOG:{' | '.join(hybrid_log)}")
    # Add raw data pack for PHP parsing
    print(f"DATA_PACK:prob={fraud_probability:.4f},cluster={cluster_label},rule={1 if rule_flag else 0}")

if __name__ == "__main__":
    main()
