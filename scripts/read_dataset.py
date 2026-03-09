import pandas as pd
from config import DATASET_PATH

#reading the first 5 rows of our data and printing its outline
def read_dataset():
    data = pd.read_csv(DATASET_PATH)
    return data

if __name__ == "__main__": #only run this block if the script is execeuted directly otherwise dont run it 
    data = read_dataset()
    #print(data.head())
    #print(data.shape)
    print(data.info()) #null values and column types
    #print(data.describe()) #statistics
    #print(data.isnull().sum()) #missing values per column
    print(data['Class'].value_counts()) #count the number of fraud and non fraud transactions