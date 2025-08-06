-- DebtSync V2 PostgreSQL Database Schema
-- Enhanced schema compatible with your original MySQL structure

-- Create transactions table with enhanced structure
CREATE TABLE IF NOT EXISTS transactions (
    id SERIAL PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_type VARCHAR(10) NOT NULL CHECK (transaction_type IN ('credit', 'debit')),
    balance DECIMAL(10,2) NOT NULL DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by VARCHAR(50) DEFAULT 'system',
    notes TEXT,
    status VARCHAR(10) DEFAULT 'active' CHECK (status IN ('active', 'deleted'))
);

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_customer_name ON transactions(customer_name);
CREATE INDEX IF NOT EXISTS idx_timestamp ON transactions(timestamp);
CREATE INDEX IF NOT EXISTS idx_transaction_type ON transactions(transaction_type);
CREATE INDEX IF NOT EXISTS idx_status ON transactions(status);

-- Create audit log table for tracking changes
CREATE TABLE IF NOT EXISTS transaction_audit (
    id SERIAL PRIMARY KEY,
    transaction_id INTEGER,
    action VARCHAR(10) NOT NULL CHECK (action IN ('INSERT', 'UPDATE', 'DELETE')),
    old_values JSONB,
    new_values JSONB,
    changed_by VARCHAR(50) DEFAULT 'system',
    change_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);

-- Create customers summary view for better performance
CREATE OR REPLACE VIEW customer_summary AS
SELECT 
    customer_name,
    COUNT(*) as total_transactions,
    SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credits,
    SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debits,
    MAX(balance) as current_balance,
    MIN(timestamp) as first_transaction,
    MAX(timestamp) as last_transaction,
    AVG(amount) as avg_transaction_amount
FROM transactions 
WHERE status = 'active'
GROUP BY customer_name;

-- Insert sample data (only if table is empty)
INSERT INTO transactions (customer_name, amount, transaction_type, balance, notes)
SELECT * FROM (VALUES
    ('John Doe', 1000.00, 'credit', 1000.00, 'Initial credit'),
    ('Jane Smith', 500.00, 'credit', 500.00, 'Initial credit'),
    ('Bob Johnson', 750.00, 'credit', 750.00, 'Initial credit'),
    ('John Doe', 200.00, 'debit', 800.00, 'Purchase payment'),
    ('Jane Smith', 100.00, 'debit', 400.00, 'Service payment')
) AS sample_data(customer_name, amount, transaction_type, balance, notes)
WHERE NOT EXISTS (SELECT 1 FROM transactions LIMIT 1);

-- Create function for audit logging
CREATE OR REPLACE FUNCTION audit_transaction_changes()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        INSERT INTO transaction_audit (transaction_id, action, old_values, changed_by)
        VALUES (OLD.id, 'DELETE', row_to_json(OLD), OLD.created_by);
        RETURN OLD;
    ELSIF TG_OP = 'UPDATE' THEN
        INSERT INTO transaction_audit (transaction_id, action, old_values, new_values, changed_by)
        VALUES (NEW.id, 'UPDATE', row_to_json(OLD), row_to_json(NEW), NEW.created_by);
        RETURN NEW;
    ELSIF TG_OP = 'INSERT' THEN
        INSERT INTO transaction_audit (transaction_id, action, new_values, changed_by)
        VALUES (NEW.id, 'INSERT', row_to_json(NEW), NEW.created_by);
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

-- Create triggers for audit logging
DROP TRIGGER IF EXISTS transaction_audit_trigger ON transactions;
CREATE TRIGGER transaction_audit_trigger
    AFTER INSERT OR UPDATE OR DELETE ON transactions
    FOR EACH ROW EXECUTE FUNCTION audit_transaction_changes();

-- Create stored procedure for balance recalculation
CREATE OR REPLACE FUNCTION recalculate_customer_balance(customer_name_param VARCHAR(100))
RETURNS VOID AS $$
DECLARE
    txn_record RECORD;
    running_balance DECIMAL(10,2) := 0;
BEGIN
    -- Cursor to iterate through transactions
    FOR txn_record IN 
        SELECT id, amount, transaction_type 
        FROM transactions 
        WHERE customer_name = customer_name_param AND status = 'active'
        ORDER BY timestamp ASC, id ASC
    LOOP
        IF txn_record.transaction_type = 'credit' THEN
            running_balance := running_balance + txn_record.amount;
        ELSE
            running_balance := running_balance - txn_record.amount;
        END IF;
        
        UPDATE transactions 
        SET balance = running_balance 
        WHERE id = txn_record.id;
    END LOOP;
END;
$$ LANGUAGE plpgsql;