import os
import joblib
import pandas as pd
from sklearn.metrics import classification_report, confusion_matrix

def main():
    print("--- MODEL EVALUATION & METRICS REPORT ---")
    print("Loading models and encoders...\n")

    base_dir = os.path.dirname(__file__)
    MODEL_DIR = os.path.join(base_dir, 'saved_models')
    
    # We now use the dedicated TEST set created by train_hybrid.py
    csv_path = os.path.join(base_dir, 'test_dataset.csv')

    if not os.path.exists(csv_path):
        print(f"Error: Test dataset not found at {csv_path}")
        print("Please run 'python train_hybrid.py' first to generate the test split.")
        return

    try:
        # Load Models & Encoders
        log_reg = joblib.load(os.path.join(MODEL_DIR, 'logistic_regression.pkl'))
        scaler = joblib.load(os.path.join(MODEL_DIR, 'scaler.pkl'))

        # Load Test Dataset
        print(f"Loading UNSEEN test samples: {csv_path}")
        df = pd.read_csv(csv_path)

        # Separate Features and Target
        X = df.drop(columns=['is_fraud'])
        y_true = df['is_fraud']

        # Scale numerical features (using the scaler fitted on Training data only)
        print("Scoring 2,000 hidden transactions through Logistic Regression...")
        X_scaled = scaler.transform(X)

        # Generate Predictions
        # We use the same 75% threshold logic defined in our gateway/predictor
        probabilities = log_reg.predict_proba(X_scaled)[:, 1]
        y_pred = (probabilities > 0.75).astype(int)

        # Output Metrics
        print("\n" + "="*50)
        print("PERFORMANCE ON TEST DATA")
        print("="*50)
        print(classification_report(y_true, y_pred, target_names=["Legit (0)", "Fraud (1)"]))

        print("CONFUSION MATRIX")
        cm = confusion_matrix(y_true, y_pred)
        print(f"True Negatives (Legit transaction properly approved): {cm[0][0]}")
        print(f"False Positives (Legit transaction wrongly blocked):  too confident{cm[0][1]}  ")
        print(f"False Negatives (Fraud missed by AI):     {cm[1][0]}  too strict")
        print(f"True Positives (Fraud properly caught):   {cm[1][1]} \n")

    except Exception as e:
        print(f"Error during evaluation: {e}")

if __name__ == "__main__":
    main()
