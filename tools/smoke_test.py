"""
Simple smoke test for the CCFD gateway.
Usage:
  python tools/smoke_test.py --url http://127.0.0.1:8000/api/gateway.php

This script sends a sample transaction payload to the gateway and prints the JSON response.
It does NOT require CLI PHP; it assumes the PHP server (php -S) is running and accessible at the provided URL.
"""
import argparse
import json
import urllib.request
import urllib.error

SAMPLE = {
    'card_id': 1,
    'merchant_id': 7,
    'amount': 1999.99,
    'location': 'Seattle',
    'device_score': 45,
    'velocity': 3,
    'foreign': 1,
    'mismatch': 1,
    'hour': 14,
    'category': 'Electronics'
}

parser = argparse.ArgumentParser()
parser.add_argument('--url', default='http://127.0.0.1:8000/api/gateway.php')
parser.add_argument('--timeout', type=float, default=10.0)
args = parser.parse_args()

req = urllib.request.Request(args.url, data=json.dumps(SAMPLE).encode('utf-8'), headers={'Content-Type': 'application/json'})
try:
    with urllib.request.urlopen(req, timeout=args.timeout) as resp:
        body = resp.read().decode('utf-8')
        print('HTTP', resp.status)
        try:
            parsed = json.loads(body)
            print(json.dumps(parsed, indent=2))
        except Exception:
            print(body)
except urllib.error.URLError as e:
    print('Request failed:', e)
except Exception as e:
    print('Unexpected error:', e)
