import os
import argparse
import numpy as np
import joblib

def main():
    parser = argparse.ArgumentParser(description="Hybrid Fraud Predictor")

    parser.add_argument('--amount', type=float, required=True)
    parser.add_argument('--velocity', type=int, required=True)
    parser.add_argument('--foreign', type=int, required=True)
    parser.add_argument('--device_score', type=float, required=True)
    parser.add_argument('--mismatch', type=int, required=True)
    parser.add_argument('--age', type=int, required=True)
    parser.add_argument('--hour', type=int, required=True)
    parser.add_argument('--category', type=str, required=True)

    args = parser.parse_args()

    hybrid_log = []
    is_fraud = False

    try:
        base_dir = os.path.dirname(__file__)
        model_dir = os.path.join(base_dir, "saved_models")

        rf = joblib.load(os.path.join(model_dir, "random_forest.pkl"))
        iforest = joblib.load(os.path.join(model_dir, "isolation_forest.pkl"))
        scaler = joblib.load(os.path.join(model_dir, "scaler.pkl"))
        encoders = joblib.load(os.path.join(model_dir, "label_encoders.pkl"))

        # CATEGORY ENCODING
        category_val = 0
        try:
            le = encoders.get("merchant_category")
            if le:
                category_val = le.transform([args.category])[0]
        except:
            category_val = 0


        # FEATURE VECTOR
        features = np.array([[
            args.amount,
            args.hour,
            category_val,
            args.foreign,
            args.mismatch,
            args.device_score,
            args.velocity,
            args.age
        ]])

        X_scaled = scaler.transform(features)

        # ML MODELS
        rf_prob = float(rf.predict_proba(X_scaled)[0, 1])

        iforest_label = int(iforest.predict(X_scaled)[0])
        anomaly_score = float(iforest.decision_function(X_scaled)[0])
        anomaly_flag = 1 if iforest_label == -1 else 0

        # RULE ENGINE
        rule_flag = args.amount > 10000

        fraud_flag = (
            rf_prob > 0.70 or
            (rf_prob > 0.40 and anomaly_flag == 1)
        ) or rule_flag

        # LOGGING
        hybrid_log.append("Hybrid Model Execution Started")
        hybrid_log.append(f"RF Probability: {rf_prob * 100:.2f}%")
        hybrid_log.append(f"Isolation Forest: {'Anomaly' if anomaly_flag else 'Normal'} (Score: {anomaly_score:.4f})")

        if rule_flag:
            hybrid_log.append("Rule Triggered: High Value Transaction (>10000)")

        if fraud_flag:
            hybrid_log.append("Decision: FRAUD detected by hybrid system")
        else:
            hybrid_log.append("Decision: Transaction is NORMAL")

        is_fraud = fraud_flag

    except Exception as e:
        #FALLBACK
        print("FRAUD" if args.amount > 5000 else "LEGIT")
        print(f"HYBRID_LOG:System Error Fallback | {str(e)}")
        print("IF_SCORE:0.0000")
        print(f"DATA_PACK:prob=0.0000,cluster=0,rule=1")
        return

    # OUTPUT (PHP PARSING FORMAT)
    print("FRAUD" if is_fraud else "LEGIT")
    print(f"HYBRID_LOG:{' | '.join(hybrid_log)}")
    print(f"IF_SCORE:{anomaly_score:.4f}")
    print(f"DATA_PACK:prob={rf_prob:.4f},cluster={anomaly_flag},rule={1 if rule_flag else 0}")

if __name__ == "__main__":
    main()