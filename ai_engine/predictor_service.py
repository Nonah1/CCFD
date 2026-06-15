import json
import os
from http.server import BaseHTTPRequestHandler, HTTPServer

try:
    import joblib
    import numpy as np
except ImportError as exc:
    raise SystemExit(f"Missing dependency: {exc}. Install with pip install joblib numpy")

BASE_DIR = os.path.dirname(__file__)
MODEL_DIR = os.path.join(BASE_DIR, 'saved_models')
MODELS = {}


def load_models():
    global MODELS
    if MODELS:
        return True

    try:
        MODELS['rf'] = joblib.load(os.path.join(MODEL_DIR, 'random_forest.pkl'))
        MODELS['iforest'] = joblib.load(os.path.join(MODEL_DIR, 'isolation_forest.pkl'))
        MODELS['scaler'] = joblib.load(os.path.join(MODEL_DIR, 'scaler.pkl'))
        MODELS['label_encoders'] = joblib.load(os.path.join(MODEL_DIR, 'label_encoders.pkl'))
        return True
    except Exception as exc:
        print(f"Model load error: {exc}")
        return False


class PredictorHandler(BaseHTTPRequestHandler):
    def _send_json(self, code, body):
        self.send_response(code)
        self.send_header('Content-Type', 'application/json')
        self.end_headers()
        self.wfile.write(json.dumps(body).encode('utf-8'))

    def _parse_int(self, value, default=0):
        try:
            return int(value)
        except (TypeError, ValueError):
            return default

    def _parse_float(self, value, default=0.0):
        try:
            return float(value)
        except (TypeError, ValueError):
            return default

    def do_GET(self):
        if self.path == '/health':
            self._send_json(200, {
                'status': 'ok',
                'service': 'predictor',
                'models_loaded': bool(MODELS) or load_models()
            })
            return

        self._send_json(404, {'status': 'error', 'message': 'Endpoint not found'})

    def do_POST(self):
        if self.path != '/predict':
            self._send_json(404, {'status': 'error', 'message': 'Endpoint not found'})
            return

        #if PREDICTOR_API_KEY is set in the environment, require it
        required_key = os.getenv('PREDICTOR_API_KEY')
        if required_key:
            incoming_key = self.headers.get('X-API-Key')
            if incoming_key is None or incoming_key != required_key:
                self._send_json(403, {'status': 'error', 'message': 'Forbidden'})
                return

        content_length = int(self.headers.get('Content-Length', 0))
        payload = self.rfile.read(content_length)

        try:
            data = json.loads(payload)
        except Exception:
            self._send_json(400, {'status': 'error', 'message': 'Invalid JSON payload'})
            return

        if not load_models():
            self._send_json(500, {'status': 'error', 'message': 'Predictor models not loaded'})
            return

        amount = self._parse_float(data.get('amount', 0))
        velocity = self._parse_int(data.get('velocity', 0))
        foreign = self._parse_int(data.get('foreign', 0))
        device_score = self._parse_float(data.get('device_score', 100))
        mismatch = self._parse_int(data.get('mismatch', 0))
        age = self._parse_int(data.get('age', 30))
        hour = self._parse_int(data.get('hour', 12))
        category = str(data.get('category', 'Grocery'))

        category_val = 0
        if 'merchant_category' in MODELS['label_encoders']:
            le = MODELS['label_encoders']['merchant_category']
            try:
                category_val = int(le.transform([category])[0])
            except Exception:
                category_val = 0

        features = [
            amount,
            hour,
            category_val,
            foreign,
            mismatch,
            device_score,
            velocity,
            age,
        ]

        X = np.array([features])
        X_scaled = MODELS['scaler'].transform(X)

        prob = float(MODELS['rf'].predict_proba(X_scaled)[0, 1])
        iforest_label = int(MODELS['iforest'].predict(X_scaled)[0])
        anomaly_score = float(MODELS['iforest'].decision_function(X_scaled)[0])
        anomaly_flag = 1 if iforest_label == -1 else 0
        rule_flag = 1 if amount > 10000 else 0
        is_fraud = bool(prob > 0.70 or (prob > 0.40 and anomaly_flag == 1) or rule_flag)

        logs = [
            'Targeting Custom RF and Isolation Forest Models...',
            f'Random Forest Probability: {prob * 100:.2f}%',
            f'Isolation Forest Component: {"Anomaly" if anomaly_flag == 1 else "Normal"} (Score: {anomaly_score:.4f})',
        ]
        if is_fraud:
            logs.append('Alert: Hybrid RF/Isolation Forest threshold exceeded.')
        if rule_flag:
            logs.append('Alert: Safety Rule triggered (Amount > 10000).')
        if not is_fraud:
            logs.append('Hybrid Check Clear: All models indicated normal behavior.')

        self._send_json(200, {
            'status': 'success',
            'is_fraud': is_fraud,
            'fraud_probability': prob,
            'anomaly_flag': anomaly_flag,
            'anomaly_score': anomaly_score,
            'rule_flag': rule_flag,
            'hybrid_log': ' | '.join(logs),
        })

    def log_message(self, format, *args):
        return


if __name__ == '__main__':
    if not load_models():
        raise SystemExit('Could not load predictor models. Verify saved_models files.')

    host = '127.0.0.1'
    port = 5000
    server = HTTPServer((host, port), PredictorHandler)
    print(f'Predictor microservice listening on http://{host}:{port}')
    server.serve_forever()
