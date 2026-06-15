Hybrid-AI-credit-card-fraud-system
a system incorporating hybrid AI to detect and prevent credit card frauds.

Secrets and .env (very simple)
- Put secrets (database password, API keys) in a file called `.env` in the project root.
- `.env` is already listed in `.gitignore` so Git will ignore it and not commit your secrets.
- If you have already committed `.env`, stop and remove it from the repo with:

```bash
git rm --cached .env
git commit -m "remove .env from repo"
```

- Use `.env.example` as a template (do not put real secrets in this file).

How to run predictor with the key (PowerShell example):

```powershell
$env:PREDICTOR_API_KEY = "replace-with-a-long-random-secret"
$env:ALLOW_CLI_PREDICTOR = "0"
python ai_engine/predictor_service.py
```
