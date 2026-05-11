import csv
import time
import random
import urllib.request
import json
import os

def run_simulator():
    print("LIVE PAYMENT GATEWAY SIMULATOR STARTED")
    print("Pattern: 9 Legit Swipes followed by 1 Guaranteed High-Impact Fraud.")
    print("Press Ctrl+C to stop.\n")

    base_dir = os.path.dirname(__file__)
    csv_path = os.path.abspath(os.path.join(base_dir, '..', 'credit_card_fraud_10k.csv'))

    try:
        with open(csv_path, 'r') as file:
            reader = csv.reader(file)
            next(reader)  # skip headers
            rows = list(reader)

            legit_rows = [r for r in rows if int(r[9]) == 0]
            
            counter = 0

            while True:
                counter += 1
                
                if counter % 10 == 0:
                    # Guaranteed High-Impact Fraud Scenario
                    amount = random.uniform(1100, 2500)
                    category = "Electronics"
                    is_demo_fraud = True
                else:
                    # Normal legitimate traffic
                    row = random.choice(legit_rows)
                    amount = float(row[1])
                    category = row[3]
                    is_demo_fraud = False

                card_id = random.randint(1, 15)
                # Merchant 3 is 'Jumia' (Electronics)
                merchant_id = 3 if is_demo_fraud else random.randint(1, 8)

                payload = {
                    "card_id": card_id,
                    "merchant_id": merchant_id,
                    "amount": amount
                }

                print(f"[{counter}] [POST] Swipe -> Card: {card_id} | Category: {category} | Amount: ${amount:.2f}")
                if is_demo_fraud:
                    print("   !!!  FRAUDULENT TRANSACTION...")

                url = 'http://127.0.0.1:8000/api/gateway.php'
                req = urllib.request.Request(url, method='POST')
                req.add_header('Content-Type', 'application/json')

                try:
                    data = json.dumps(payload).encode('utf-8')
                    with urllib.request.urlopen(req, data=data, timeout=30) as response:
                        raw = response.read().decode('utf-8')
                        if not raw:
                            print("   [!] Received empty response from server.")
                            continue
                        try:
                            result = json.loads(raw)
                            if result.get("status") == "success":
                                res_text = result.get('result')
                                if res_text == "FRAUD":
                                    print(f"   !!! [SECURITY ALERT] Transaction BLOCKED | ID: {result.get('transaction_id')}")
                                else:
                                    print(f"   >>> [SAFE] Transaction APPROVED | ID: {result.get('transaction_id')}")
                            else:
                                print(f"   ERR: Server Error: {result.get('message')}")
                        except json.JSONDecodeError:
                            print(f"   WARN: PHP Error or Non-JSON response: {raw[:100]}")
                except Exception as e:
                    
                    print(f"   FAILED: Connection issue: {str(e)}")

                time.sleep(random.randint(3, 5))

    except FileNotFoundError:
        print(f"Error: Could not find CSV file at {csv_path}")

if __name__ == "__main__":
    run_simulator()
