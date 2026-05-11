import pandas as pd
from sklearn.cluster import KMeans
from sklearn.linear_model import LogisticRegression
from sklearn.preprocessing import StandardScaler
from sklearn.model_selection import train_test_split
import joblib
import os

def train():
    print("--- HYBRID AI TRAINING PIPELINE ---")
    
    # 1. Load Dataset
    base_dir = os.path.dirname(__file__)
    data_path = os.path.abspath(os.path.join(base_dir, '..', 'credit_card_fraud_10k.csv'))
    
    if not os.path.exists(data_path):
        print(f"Error: Dataset not found at {data_path}")
        return

    print(f"Loading dataset: {data_path}")
    df = pd.read_csv(data_path)
    
    # 2. Feature Selection
    features = ['amount', 'device_trust_score', 'velocity_last_24h', 'foreign_transaction', 'location_mismatch', 'cardholder_age']
    X = df[features]
    y = df['is_fraud']
    
    # 3. TRAIN-TEST SPLIT (The "Wall")
    # keep 20% (2,000 rows) hidden from the model
    print("Splitting data: 80% Training | 20% Testing (Hidden)")
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
    
    # save the  test data set for the evaluator to use later
    test_df = pd.concat([X_test, y_test], axis=1)
    test_csv_path = os.path.join(base_dir, 'test_dataset.csv')
    test_df.to_csv(test_csv_path, index=False)
    print(f"Saved {len(test_df)} hidden test samples to: {test_csv_path}")

    # 4. Scaling
    print("Scaling features based on Training Set...")
    scaler = StandardScaler()
    X_train_scaled = scaler.fit_transform(X_train)
    
    # 5. Training Models
    print("Training K-Means (Anomaly Detection)...")
    kmeans = KMeans(n_clusters=2, random_state=42, n_init=10)
    kmeans.fit(X_train_scaled)
    
    print("Training Logistic Regression (Fraud Probability)...")
    lr = LogisticRegression(random_state=42)
    lr.fit(X_train_scaled, y_train)
    
    # 6. Save Models
    output_dir = os.path.join(base_dir, 'saved_models')
    if not os.path.exists(output_dir):
        os.makedirs(output_dir)
        
    print(f"Exporting models to: {output_dir}")
    joblib.dump(scaler, os.path.join(output_dir, 'scaler.pkl'))
    joblib.dump(kmeans, os.path.join(output_dir, 'kmeans_model.pkl'))
    joblib.dump(lr, os.path.join(output_dir, 'logistic_regression.pkl'))
    
    print("\nSUCCESS: Model training complete with professional data separation.")

if __name__ == "__main__":
    train()
