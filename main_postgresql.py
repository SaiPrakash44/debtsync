from flask import Flask, render_template, request, jsonify, redirect, url_for, send_file
import psycopg2
from psycopg2.extras import RealDictCursor
import json
from datetime import datetime, timedelta
import csv
import io
from decimal import Decimal
import os

app = Flask(__name__)
app.secret_key = os.environ.get("SESSION_SECRET", "debtsync_secret_key_2024")

# Add moment to template globals for date calculations
@app.template_global()
def moment_now():
    return datetime.now()

# Fix template context
app.jinja_env.globals['moment'] = type('obj', (object,), {'utcnow': lambda: datetime.utcnow()})

# Database configuration using Replit's PostgreSQL
def get_db_connection():
    """Get PostgreSQL database connection using environment variables"""
    try:
        conn = psycopg2.connect(
            host=os.environ.get('PGHOST'),
            database=os.environ.get('PGDATABASE'),
            user=os.environ.get('PGUSER'),
            password=os.environ.get('PGPASSWORD'),
            port=os.environ.get('PGPORT')
        )
        return conn
    except psycopg2.Error as e:
        print(f"Database connection error: {e}")
        return None

def decimal_converter(obj):
    """Convert Decimal objects to float for JSON serialization"""
    if isinstance(obj, Decimal):
        return float(obj)
    elif isinstance(obj, datetime):
        return obj.isoformat()
    raise TypeError

@app.route('/')
def index():
    """Redirect to dashboard"""
    return redirect(url_for('dashboard'))

@app.route('/dashboard')
def dashboard():
    """Enhanced dashboard with modern interface"""
    conn = get_db_connection()
    if not conn:
        return "Database connection failed", 500
    
    try:
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Get dashboard statistics
        stats_query = """
        SELECT 
            COUNT(DISTINCT customer_name) as total_customers,
            COUNT(*) as total_transactions,
            SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credits,
            SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debits
        FROM transactions
        WHERE status = 'active'
        """
        cursor.execute(stats_query)
        stats = cursor.fetchone()
        
        # Get recent transactions
        recent_query = "SELECT * FROM transactions WHERE status = 'active' ORDER BY timestamp DESC LIMIT 10"
        cursor.execute(recent_query)
        recent_transactions = cursor.fetchall()
        
        # Get customer balances
        balance_query = """
        SELECT 
            customer_name,
            MAX(balance) as current_balance,
            COUNT(*) as transaction_count
        FROM transactions 
        WHERE status = 'active'
        GROUP BY customer_name 
        ORDER BY current_balance DESC 
        LIMIT 10
        """
        cursor.execute(balance_query)
        customer_balances = cursor.fetchall()
        
        return render_template('dashboard.html', 
                             stats=stats, 
                             recent_transactions=recent_transactions,
                             customer_balances=customer_balances)
    
    except psycopg2.Error as e:
        return f"Database error: {e}", 500
    finally:
        if conn:
            conn.close()

@app.route('/process_transaction', methods=['POST'])
def process_transaction():
    """Process new transaction - preserving your original logic"""
    conn = get_db_connection()
    if not conn:
        return jsonify({'status': 'error', 'message': 'Database connection failed'})
    
    try:
        name = request.form.get('cust_name', '').strip()
        amount = float(request.form.get('cust_amount', 0))
        trans_type = request.form.get('trans_type')
        
        # Validate input
        if not name or amount <= 0 or trans_type not in ['credit', 'debit']:
            return jsonify({'status': 'error', 'message': 'Invalid input data'})
        
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Get current balance - using your original logic
        cursor.execute(
            "SELECT balance FROM transactions WHERE customer_name = %s ORDER BY id DESC LIMIT 1",
            (name,)
        )
        result = cursor.fetchone()
        balance = float(result['balance']) if result else 0.0
        
        # Calculate new balance - preserving your original calculation
        if trans_type == "credit":
            balance += amount
        else:
            balance -= amount
        
        # Insert new transaction - using your original structure
        insert_query = """
        INSERT INTO transactions (customer_name, amount, transaction_type, balance) 
        VALUES (%s, %s, %s, %s)
        """
        cursor.execute(insert_query, (name, amount, trans_type, balance))
        conn.commit()
        
        if request.form.get('ajax'):
            return jsonify({
                'status': 'success', 
                'message': 'Transaction successfully added!',
                'new_balance': balance
            })
        else:
            return redirect(url_for('dashboard'))
    
    except (psycopg2.Error, ValueError) as e:
        return jsonify({'status': 'error', 'message': f'Error adding transaction: {str(e)}'})
    finally:
        if conn:
            conn.close()

@app.route('/history')
def transaction_history():
    """Enhanced transaction history with filtering"""
    conn = get_db_connection()
    if not conn:
        return "Database connection failed", 500
    
    try:
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Build query with filters
        where_conditions = ["status = 'active'"]
        params = []
        
        customer_name = request.args.get('cust_name', '').strip()
        date_from = request.args.get('date_from', '')
        date_to = request.args.get('date_to', '')
        transaction_type = request.args.get('transaction_type', '')
        
        if customer_name:
            where_conditions.append("customer_name ILIKE %s")
            params.append(f"%{customer_name}%")
        
        if date_from:
            where_conditions.append("DATE(timestamp) >= %s")
            params.append(date_from)
        
        if date_to:
            where_conditions.append("DATE(timestamp) <= %s")
            params.append(date_to)
        
        if transaction_type:
            where_conditions.append("transaction_type = %s")
            params.append(transaction_type)
        
        query = f"""
        SELECT * FROM transactions 
        WHERE {' AND '.join(where_conditions)}
        ORDER BY timestamp DESC
        """
        
        cursor.execute(query, params)
        transactions = cursor.fetchall()
        
        return render_template('history.html', 
                             transactions=transactions,
                             filters={
                                 'cust_name': customer_name,
                                 'date_from': date_from,
                                 'date_to': date_to,
                                 'transaction_type': transaction_type
                             })
    
    except psycopg2.Error as e:
        return f"Database error: {e}", 500
    finally:
        if conn:
            conn.close()

@app.route('/summary')
def summary_reports():
    """Enhanced summary reports with charts"""
    conn = get_db_connection()
    if not conn:
        return "Database connection failed", 500
    
    try:
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Customer summary
        summary_query = """
        SELECT 
            customer_name,
            COUNT(*) as total_transactions,
            SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credit,
            SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debit,
            MAX(balance) as current_balance,
            MIN(timestamp) as first_transaction,
            MAX(timestamp) as last_transaction
        FROM transactions
        WHERE status = 'active'
        GROUP BY customer_name
        ORDER BY current_balance DESC
        """
        cursor.execute(summary_query)
        customer_summary = cursor.fetchall()
        
        # Monthly data for chart
        monthly_query = """
        SELECT 
            TO_CHAR(timestamp, 'YYYY-MM') as month,
            SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credits,
            SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debits,
            COUNT(*) as transaction_count
        FROM transactions
        WHERE timestamp >= CURRENT_DATE - INTERVAL '12 months' AND status = 'active'
        GROUP BY TO_CHAR(timestamp, 'YYYY-MM')
        ORDER BY month
        """
        cursor.execute(monthly_query)
        monthly_data = cursor.fetchall()
        
        return render_template('summary.html', 
                             customer_summary=customer_summary,
                             monthly_data=json.dumps(monthly_data, default=decimal_converter))
    
    except psycopg2.Error as e:
        return f"Database error: {e}", 500
    finally:
        if conn:
            conn.close()

@app.route('/api/dashboard_data')
def api_dashboard_data():
    """API endpoint for real-time dashboard data"""
    conn = get_db_connection()
    if not conn:
        return jsonify({'error': 'Database connection failed'})
    
    try:
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Statistics
        stats_query = """
        SELECT 
            COUNT(DISTINCT customer_name) as total_customers,
            COUNT(*) as total_transactions,
            SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credits,
            SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debits
        FROM transactions
        WHERE status = 'active'
        """
        cursor.execute(stats_query)
        stats = cursor.fetchone()
        
        # Monthly data
        monthly_query = """
        SELECT 
            TO_CHAR(timestamp, 'YYYY-MM') as month,
            SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credits,
            SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debits
        FROM transactions
        WHERE timestamp >= CURRENT_DATE - INTERVAL '6 months' AND status = 'active'
        GROUP BY TO_CHAR(timestamp, 'YYYY-MM')
        ORDER BY month
        """
        cursor.execute(monthly_query)
        monthly_data = cursor.fetchall()
        
        response_data = {
            'stats': stats,
            'monthly_data': monthly_data
        }
        return app.response_class(
            response=json.dumps(response_data, default=decimal_converter),
            status=200,
            mimetype='application/json'
        )
    
    except psycopg2.Error as e:
        return jsonify({'error': str(e)})
    finally:
        if conn:
            conn.close()

@app.route('/api/search_customers')
def api_search_customers():
    """API endpoint for customer search autocomplete"""
    conn = get_db_connection()
    if not conn:
        return jsonify([])
    
    try:
        term = request.args.get('term', '').strip()
        if not term:
            return jsonify([])
        
        cursor = conn.cursor()
        cursor.execute(
            "SELECT DISTINCT customer_name FROM transactions WHERE customer_name ILIKE %s AND status = 'active' ORDER BY customer_name LIMIT 10",
            (f"%{term}%",)
        )
        customers = [row[0] for row in cursor.fetchall()]
        return jsonify(customers)
    
    except psycopg2.Error as e:
        return jsonify([])
    finally:
        if conn:
            conn.close()

@app.route('/api/export_data')
def api_export_data():
    """Export data to CSV"""
    conn = get_db_connection()
    if not conn:
        return "Database connection failed", 500
    
    try:
        export_type = request.args.get('type', 'transactions')
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        if export_type == 'summary':
            query = """
            SELECT 
                customer_name,
                COUNT(*) as total_transactions,
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credit,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debit,
                MAX(balance) as current_balance,
                MIN(timestamp) as first_transaction,
                MAX(timestamp) as last_transaction
            FROM transactions
            WHERE status = 'active'
            GROUP BY customer_name
            ORDER BY current_balance DESC
            """
            filename = f'customer_summary_{datetime.now().strftime("%Y-%m-%d")}.csv'
        else:
            query = "SELECT * FROM transactions WHERE status = 'active' ORDER BY timestamp DESC"
            filename = f'transactions_{datetime.now().strftime("%Y-%m-%d")}.csv'
        
        cursor.execute(query)
        data = cursor.fetchall()
        
        # Create CSV
        output = io.StringIO()
        if data:
            writer = csv.DictWriter(output, fieldnames=data[0].keys())
            writer.writeheader()
            for row in data:
                # Convert Decimal to string for CSV
                converted_row = {}
                for key, value in row.items():
                    if isinstance(value, Decimal):
                        converted_row[key] = str(value)
                    elif isinstance(value, datetime):
                        converted_row[key] = value.strftime('%Y-%m-%d %H:%M:%S')
                    else:
                        converted_row[key] = value
                writer.writerow(converted_row)
        
        output.seek(0)
        return send_file(
            io.BytesIO(output.getvalue().encode()),
            mimetype='text/csv',
            as_attachment=True,
            download_name=filename
        )
    
    except psycopg2.Error as e:
        return f"Export error: {e}", 500
    finally:
        if conn:
            conn.close()

@app.route('/api/delete_transaction', methods=['POST'])
def api_delete_transaction():
    """Delete transaction and recalculate balances"""
    conn = get_db_connection()
    if not conn:
        return jsonify({'status': 'error', 'message': 'Database connection failed'})
    
    try:
        data = request.get_json()
        transaction_id = data.get('id')
        
        if not transaction_id:
            return jsonify({'status': 'error', 'message': 'Invalid transaction ID'})
        
        cursor = conn.cursor(cursor_factory=RealDictCursor)
        
        # Get transaction details
        cursor.execute("SELECT customer_name FROM transactions WHERE id = %s", (transaction_id,))
        result = cursor.fetchone()
        
        if not result:
            return jsonify({'status': 'error', 'message': 'Transaction not found'})
        
        customer_name = result['customer_name']
        
        # Delete transaction
        cursor.execute("DELETE FROM transactions WHERE id = %s", (transaction_id,))
        
        # Recalculate balances for this customer using stored function
        cursor.execute("SELECT recalculate_customer_balance(%s)", (customer_name,))
        
        conn.commit()
        return jsonify({'status': 'success', 'message': 'Transaction deleted successfully'})
    
    except psycopg2.Error as e:
        return jsonify({'status': 'error', 'message': f'Error deleting transaction: {str(e)}'})
    finally:
        if conn:
            conn.close()

if __name__ == '__main__':
    app.run(debug=True, host='0.0.0.0', port=5000)