#cleaning, splitting and scaling data
import pandas as pd
from sklearn.preprocessing import StandardScaler
from sklearn.model_selection import train_test_split
from config import DATASET_PATH


def load_data():
    data = pd.read_csv(DATASET_PATH)
    return data

def clean_data(data):
    data = data.drop_duplicates()
    return data

def split_features_fraud(data):
    X = data.drop('Class', axis=1) #transactional data
    y = data['Class'] #fraud class
    return X, y

#get training and test data
def split_train_test(X, y):
    return train_test_split(
        X,
        y,
        test_size=0.2,
        random_state=42,
        stratify=y
    )
#scale data from mean and std deviation
def scale_data(X_train, X_test):
    scaler = StandardScaler()

    #fit on training data
    X_train_scaled = scaler.fit_transform(X_train)

    #transform test data using same scaler
    X_test_scaled = scaler.transform(X_test)

    return X_train_scaled, X_test_scaled, scaler

    data['Amount'] = scaler.fit_tranform(data[['Amount']])
    data['Time'] = scaler.fit_transformation(data[['Time']])

    return data

