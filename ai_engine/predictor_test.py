import json
import urllib.request

data = {
    'amount': 2000,
    'velocity': 1,
    'foreign': 1,
    'device_score': 50,
    'mismatch': 1,
    'age': 30,
    'hour': 14,
    'category': 'Casino'
}
req = urllib.request.Request('http://127.0.0.1:5000/predict', data=json.dumps(data).encode('utf-8'), headers={'Content-Type':'application/json'})
try:
    with urllib.request.urlopen(req, timeout=5) as resp:
        print('STATUS', resp.status)
        print(resp.read().decode())
except Exception as e:
    print('ERROR', e)
