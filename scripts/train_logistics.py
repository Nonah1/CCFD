#trains model from the imported preprocessed data
import numpy as np
import joblib # used to load and save models by conerting it into a file
import os #used  to create a folder safely
from scripts.preprocessing import (load_data, clean_data, split_features_fraud, split_train_test, scale_data)
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import classification_report, roc_auc_score, f1_score


#load and preprocess data
data = load_data()
data = clean_data(data)

X,y = split_features_fraud(data)

X_train, X_test, y_train, y_test = split_train_test(X, y)

X_train_scaled, X_test_scaled, scaler = scale_data(X_train, X_test)

#logistic regression model
model = LogisticRegression(
    class_weight='balanced',
    max_iter = 1000,
    random_state = 42
    )

#model training
model.fit(X_train_scaled, y_train)

#predictions
#y_pred = model.predict(X_test_scaled) #final decision(fraud\no fraud)
y_proba = model.predict_proba(X_test_scaled)[:, 1] #calculates probability

thresholds = np.arange(0.1, 0.9, 0.01)

best_f1 = 0
best_threshold = 0

for t in thresholds:
    y_pred_temp = (y_proba >= t).astype(int)
    f1 = f1_score(y_test, y_pred_temp)

    if f1 > best_f1:
        best_f1 = f1
        best_threshold = t

print("Best Threshold:", best_threshold)
print("Best F1:", best_f1)
 

#threshold = 0.8 #increasing threshold to increase precision for now
y_pred_best = (y_proba >= best_threshold).astype(int)

#evaluate
print("Classification Report: ")
print(classification_report(y_test, y_pred_best))

print("ROC-AUC Score: ", roc_auc_score(y_test, y_proba))

os.makedirs("models", exist_ok=True)

joblib.dump(model, "models/logistics_model.pkl")
joblib.dump(scaler, "models/scaler.pkl")

print("Model and scaler saved succesfully.")