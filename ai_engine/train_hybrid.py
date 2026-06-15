import pandas as pd
from sklearn.ensemble import RandomForestClassifier
from sklearn.ensemble import IsolationForest
from sklearn.preprocessing import StandardScaler, LabelEncoder
from sklearn.model_selection import train_test_split
import joblib
import os

def train():
    print("TRAINING PIPELINE")
    
    # load dataset
    base_dir = os.path.dirname(__file__)
    data_path = os.path.abspath(os.path.join(base_dir, '..', 'credit_card_fraud_10k.csv'))
    
    if not os.path.exists(data_path):
        print(f"Error: Dataset not found at {data_path}")
        return

    print(f"Loading dataset: {data_path}")
    df = pd.read_csv(data_path)
    
    # handle categorical feature: merchant_category
    label_encoders = {}
    le = LabelEncoder()
    df['merchant_category_encoded'] = le.fit_transform(df['merchant_category'])
    label_encoders['merchant_category'] = le
    
    # feature selection
    features = [
        'amount', 
        'transaction_hour', 
        'merchant_category_encoded', 
        'foreign_transaction', 
        'location_mismatch', 
        'device_trust_score', 
        'velocity_last_24h', 
        'cardholder_age'
    ]

    features = [f for f in features if f in df.columns]
    
    X = df[features]
    y = df['is_fraud']
    
    # train/test split
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
    
    # save the test dataset for the evaluator to use later
    # Keep the unencoded merchant_category for compatibility or test_dataset
    test_df = pd.concat([X_test, y_test], axis=1)
    # Restore original column back to test csv for compatibility
    test_df_export = test_df.copy()
    test_df_export['merchant_category'] = df.loc[X_test.index, 'merchant_category']
    test_df_export = test_df_export.drop(columns=['merchant_category_encoded'])
    
    test_csv_path = os.path.join(base_dir, 'test_dataset.csv')
    test_df_export.to_csv(test_csv_path, index=False)
    print(f"Saved {len(test_df_export)} test samples to: {test_csv_path}")

    # scaling
    scaler = StandardScaler()
    X_train_scaled = scaler.fit_transform(X_train)
    
    # training Random Forest (Supervised - handles class imbalance using class_weight='balanced')
    print("Training Random Forest...")
    rf = RandomForestClassifier(
        n_estimators=300,
        class_weight='balanced',
        random_state=42,
         n_jobs=-1)
    
    rf.fit(X_train_scaled, y_train)
    
    # training Isolation Forest (Unsupervised Anomaly Detection)
    # Estimating contamination rate from training data
    contamination_rate = max(0.01, float(y_train.sum()) / len(y_train))
    print(f"Training Isolation Forest (Contamination={contamination_rate:.4f})...")
    iforest = IsolationForest(contamination=contamination_rate, random_state=42)
    # Isolation Forest is unsupervised; we fit on standard scaled data
    iforest.fit(X_train_scaled)
    
    # save models
    output_dir = os.path.join(base_dir, 'saved_models')
    if not os.path.exists(output_dir):
        os.makedirs(output_dir)
        
    print(f"Exporting models to: {output_dir}")
    joblib.dump(scaler, os.path.join(output_dir, 'scaler.pkl'))
    joblib.dump(label_encoders, os.path.join(output_dir, 'label_encoders.pkl'))
    joblib.dump(rf, os.path.join(output_dir, 'random_forest.pkl'))
    joblib.dump(iforest, os.path.join(output_dir, 'isolation_forest.pkl'))
    
    print("\nModel training complete!")

if __name__ == "__main__":
    train()
