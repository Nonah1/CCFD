-- Migration: add cluster_label and hybrid_log to fraud_results
ALTER TABLE fraud_results ADD COLUMN IF NOT EXISTS cluster_label INT DEFAULT 0;
ALTER TABLE fraud_results ADD COLUMN IF NOT EXISTS hybrid_log TEXT;
