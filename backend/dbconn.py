import mysql.connector

try:
#connecting to mysql
    conn = mysql.connector.connect (
        host = "localhost",
        user = "root",
        password = "wanjiku362",
        database = "CreditCardFraud"
    )

    if conn.is_connected():
        print("Database Connection is succesful.")

except Exception as e:
    print("Error:", e)

