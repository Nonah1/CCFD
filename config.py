import os #os to allow for corss platform interfaces

#know where config.py is 
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

#dataset path
DATASET_PATH = os.path.join(BASE_DIR, "dataset", "creditcard.csv")

