-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS debtsync;
USE debtsync;

-- Create transactions table with enhanced structure
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_type ENUM('credit', 'debit') NOT NULL,
    balance DECIMAL(10,2) NOT NULL DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by VARCHAR(50) DEFAULT 'system',
    notes TEXT,
    status ENUM('active', 'deleted') DEFAULT 'active',
    INDEX idx_customer_name (customer_name),
    INDEX idx_timestamp (timestamp),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_status (status)
);

-- Create audit log table for tracking changes
CREATE TABLE IF NOT EXISTS transaction_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT,
    action ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    old_values JSON,
    new_values JSON,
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
SELECT * FROM (
    SELECT 'John Doe' as customer_name, 1000.00 as amount, 'credit' as transaction_type, 1000.00 as balance, 'Initial credit' as notes
    UNION ALL
    SELECT 'Jane Smith', 500.00, 'credit', 500.00, 'Initial credit'
    UNION ALL
    SELECT 'Bob Johnson', 750.00, 'credit', 750.00, 'Initial credit'
    UNION ALL
    SELECT 'John Doe', 200.00, 'debit', 800.00, 'Purchase payment'
    UNION ALL
    SELECT 'Jane Smith', 100.00, 'debit', 400.00, 'Service payment'
) AS sample_data
WHERE NOT EXISTS (SELECT 1 FROM transactions LIMIT 1);

-- Create triggers for audit logging
DELIMITER $$

CREATE TRIGGER transactions_after_insert
AFTER INSERT ON transactions
FOR EACH ROW
BEGIN
    INSERT INTO transaction_audit (transaction_id, action, new_values, changed_by)
    VALUES (NEW.id, 'INSERT', JSON_OBJECT(
        'customer_name', NEW.customer_name,
        'amount', NEW.amount,
        'transaction_type', NEW.transaction_type,
        'balance', NEW.balance,
        'timestamp', NEW.timestamp,
        'notes', NEW.notes
    ), NEW.created_by);
END$$

CREATE TRIGGER transactions_after_update
AFTER UPDATE ON transactions
FOR EACH ROW
BEGIN
    INSERT INTO transaction_audit (transaction_id, action, old_values, new_values, changed_by)
    VALUES (NEW.id, 'UPDATE', 
        JSON_OBJECT(
            'customer_name', OLD.customer_name,
            'amount', OLD.amount,
            'transaction_type', OLD.transaction_type,
            'balance', OLD.balance,
            'timestamp', OLD.timestamp,
            'notes', OLD.notes,
            'status', OLD.status
        ),
        JSON_OBJECT(
            'customer_name', NEW.customer_name,
            'amount', NEW.amount,
            'transaction_type', NEW.transaction_type,
            'balance', NEW.balance,
            'timestamp', NEW.timestamp,
            'notes', NEW.notes,
            'status', NEW.status
        ), 
        NEW.created_by);
END$$

CREATE TRIGGER transactions_after_delete
AFTER DELETE ON transactions
FOR EACH ROW
BEGIN
    INSERT INTO transaction_audit (transaction_id, action, old_values, changed_by)
    VALUES (OLD.id, 'DELETE', JSON_OBJECT(
        'customer_name', OLD.customer_name,
        'amount', OLD.amount,
        'transaction_type', OLD.transaction_type,
        'balance', OLD.balance,
        'timestamp', OLD.timestamp,
        'notes', OLD.notes,
        'status', OLD.status
    ), OLD.created_by);
END$$

DELIMITER ;

-- Create stored procedure for balance recalculation
DELIMITER $$

CREATE PROCEDURE RecalculateCustomerBalance(IN customer_name_param VARCHAR(100))
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE txn_id INT;
    DECLARE txn_amount DECIMAL(10,2);
    DECLARE txn_type ENUM('credit', 'debit');
    DECLARE running_balance DECIMAL(10,2) DEFAULT 0;
    
    DECLARE cur CURSOR FOR 
        SELECT id, amount, transaction_type 
        FROM transactions 
        WHERE customer_name = customer_name_param AND status = 'active'
        ORDER BY timestamp ASC, id ASC;
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur;
    
    read_loop: LOOP
        FETCH cur INTO txn_id, txn_amount, txn_type;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        IF txn_type = 'credit' THEN
            SET running_balance = running_balance + txn_amount;
        ELSE
            SET running_balance = running_balance - txn_amount;
        END IF;
        
        UPDATE transactions 
        SET balance = running_balance 
        WHERE id = txn_id;
        
    END LOOP;
    
    CLOSE cur;
END$$

DELIMITER ;

-- Grant necessary permissions (adjust as needed for your setup)
-- GRANT SELECT, INSERT, UPDATE, DELETE ON debtsync.* TO 'your_web_user'@'localhost';
-- FLUSH PRIVILEGES;
