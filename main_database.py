from flask import Flask, render_template, request, jsonify, redirect, url_for, send_file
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

# Demo data - simulating database responses
DEMO_STATS = {
    'total_customers': 15,
    'total_transactions': 47,
    'total_credits': 8450.00,
    'total_debits': 3280.00
}

DEMO_TRANSACTIONS = [
    {
        'id': 1,
        'customer_name': 'John Doe',
        'amount': 500.00,
        'transaction_type': 'credit',
        'balance': 1200.00,
        'timestamp': datetime(2024, 6, 20, 14, 30)
    },
    {
        'id': 2,
        'customer_name': 'Jane Smith',
        'amount': 200.00,
        'transaction_type': 'debit',
        'balance': 800.00,
        'timestamp': datetime(2024, 6, 19, 10, 15)
    },
    {
        'id': 3,
        'customer_name': 'Bob Johnson',
        'amount': 750.00,
        'transaction_type': 'credit',
        'balance': 1550.00,
        'timestamp': datetime(2024, 6, 18, 16, 45)
    },
    {
        'id': 4,
        'customer_name': 'Alice Brown',
        'amount': 150.00,
        'transaction_type': 'debit',
        'balance': 650.00,
        'timestamp': datetime(2024, 6, 17, 9, 20)
    },
    {
        'id': 5,
        'customer_name': 'Mike Wilson',
        'amount': 300.00,
        'transaction_type': 'credit',
        'balance': 1100.00,
        'timestamp': datetime(2024, 6, 16, 11, 30)
    }
]

DEMO_CUSTOMER_BALANCES = [
    {'customer_name': 'Bob Johnson', 'current_balance': 1550.00, 'transaction_count': 8},
    {'customer_name': 'John Doe', 'current_balance': 1200.00, 'transaction_count': 12},
    {'customer_name': 'Mike Wilson', 'current_balance': 1100.00, 'transaction_count': 6},
    {'customer_name': 'Jane Smith', 'current_balance': 800.00, 'transaction_count': 9},
    {'customer_name': 'Alice Brown', 'current_balance': 650.00, 'transaction_count': 5}
]

DEMO_CUSTOMER_SUMMARY = [
    {
        'customer_name': 'John Doe',
        'total_transactions': 12,
        'total_credit': 2500.00,
        'total_debit': 1300.00,
        'current_balance': 1200.00,
        'first_transaction': datetime(2024, 1, 15),
        'last_transaction': datetime(2024, 6, 20)
    },
    {
        'customer_name': 'Bob Johnson',
        'total_transactions': 8,
        'total_credit': 2000.00,
        'total_debit': 450.00,
        'current_balance': 1550.00,
        'first_transaction': datetime(2024, 2, 10),
        'last_transaction': datetime(2024, 6, 18)
    },
    {
        'customer_name': 'Mike Wilson',
        'total_transactions': 6,
        'total_credit': 1500.00,
        'total_debit': 400.00,
        'current_balance': 1100.00,
        'first_transaction': datetime(2024, 3, 5),
        'last_transaction': datetime(2024, 6, 16)
    },
    {
        'customer_name': 'Jane Smith',
        'total_transactions': 9,
        'total_credit': 1200.00,
        'total_debit': 400.00,
        'current_balance': 800.00,
        'first_transaction': datetime(2024, 1, 20),
        'last_transaction': datetime(2024, 6, 19)
    },
    {
        'customer_name': 'Alice Brown',
        'total_transactions': 5,
        'total_credit': 900.00,
        'total_debit': 250.00,
        'current_balance': 650.00,
        'first_transaction': datetime(2024, 4, 12),
        'last_transaction': datetime(2024, 6, 17)
    }
]

DEMO_MONTHLY_DATA = [
    {'month': '2024-01', 'credits': 1200.00, 'debits': 300.00},
    {'month': '2024-02', 'credits': 1800.00, 'debits': 450.00},
    {'month': '2024-03', 'credits': 1500.00, 'debits': 600.00},
    {'month': '2024-04', 'credits': 2200.00, 'debits': 750.00},
    {'month': '2024-05', 'credits': 1900.00, 'debits': 580.00},
    {'month': '2024-06', 'credits': 2100.00, 'debits': 690.00}
]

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
    return render_template('dashboard.html', 
                         stats=DEMO_STATS, 
                         recent_transactions=DEMO_TRANSACTIONS[:5],
                         customer_balances=DEMO_CUSTOMER_BALANCES)

@app.route('/process_transaction', methods=['POST'])
def process_transaction():
    """Process new transaction - demo version"""
    name = request.form.get('cust_name', '').strip()
    amount = float(request.form.get('cust_amount', 0))
    trans_type = request.form.get('trans_type')
    
    # Validate input
    if not name or amount <= 0 or trans_type not in ['credit', 'debit']:
        return jsonify({'status': 'error', 'message': 'Invalid input data'})
    
    # Simulate adding transaction
    new_transaction = {
        'id': len(DEMO_TRANSACTIONS) + 1,
        'customer_name': name,
        'amount': amount,
        'transaction_type': trans_type,
        'balance': 1000.00,  # Demo balance
        'timestamp': datetime.now()
    }
    
    DEMO_TRANSACTIONS.insert(0, new_transaction)
    
    if request.form.get('ajax'):
        return jsonify({
            'status': 'success', 
            'message': 'Transaction successfully added!',
            'new_balance': new_transaction['balance']
        })
    else:
        return redirect(url_for('dashboard'))

@app.route('/history')
def transaction_history():
    """Enhanced transaction history with filtering"""
    customer_name = request.args.get('cust_name', '').strip()
    date_from = request.args.get('date_from', '')
    date_to = request.args.get('date_to', '')
    transaction_type = request.args.get('transaction_type', '')
    
    # Filter demo transactions
    filtered_transactions = DEMO_TRANSACTIONS
    
    if customer_name:
        filtered_transactions = [t for t in filtered_transactions if customer_name.lower() in t['customer_name'].lower()]
    
    if transaction_type:
        filtered_transactions = [t for t in filtered_transactions if t['transaction_type'] == transaction_type]
    
    return render_template('history.html', 
                         transactions=filtered_transactions,
                         filters={
                             'cust_name': customer_name,
                             'date_from': date_from,
                             'date_to': date_to,
                             'transaction_type': transaction_type
                         })

@app.route('/summary')
def summary_reports():
    """Enhanced summary reports with charts"""
    return render_template('summary.html', 
                         customer_summary=DEMO_CUSTOMER_SUMMARY,
                         monthly_data=json.dumps(DEMO_MONTHLY_DATA, default=decimal_converter))

@app.route('/api/dashboard_data')
def api_dashboard_data():
    """API endpoint for real-time dashboard data"""
    return jsonify({
        'stats': DEMO_STATS,
        'monthly_data': DEMO_MONTHLY_DATA
    }, default=decimal_converter)

@app.route('/api/search_customers')
def api_search_customers():
    """API endpoint for customer search autocomplete"""
    term = request.args.get('term', '').strip().lower()
    if not term:
        return jsonify([])
    
    customers = list(set([t['customer_name'] for t in DEMO_TRANSACTIONS]))
    filtered_customers = [c for c in customers if term in c.lower()]
    return jsonify(filtered_customers[:10])

@app.route('/api/export_data')
def api_export_data():
    """Export data to CSV"""
    export_type = request.args.get('type', 'transactions')
    
    if export_type == 'summary':
        data = DEMO_CUSTOMER_SUMMARY
        filename = f'customer_summary_{datetime.now().strftime("%Y-%m-%d")}.csv'
    else:
        data = DEMO_TRANSACTIONS
        filename = f'transactions_{datetime.now().strftime("%Y-%m-%d")}.csv'
    
    # Create CSV
    output = io.StringIO()
    if data:
        # Convert datetime objects to strings for CSV
        csv_data = []
        for row in data:
            csv_row = {}
            for key, value in row.items():
                if isinstance(value, datetime):
                    csv_row[key] = value.strftime('%Y-%m-%d %H:%M:%S')
                else:
                    csv_row[key] = value
            csv_data.append(csv_row)
        
        writer = csv.DictWriter(output, fieldnames=csv_data[0].keys())
        writer.writeheader()
        writer.writerows(csv_data)
    
    output.seek(0)
    return send_file(
        io.BytesIO(output.getvalue().encode()),
        mimetype='text/csv',
        as_attachment=True,
        download_name=filename
    )

@app.route('/api/delete_transaction', methods=['POST'])
def api_delete_transaction():
    """Delete transaction and recalculate balances"""
    data = request.get_json()
    transaction_id = data.get('id')
    
    if not transaction_id:
        return jsonify({'status': 'error', 'message': 'Invalid transaction ID'})
    
    # Remove transaction from demo data
    global DEMO_TRANSACTIONS
    DEMO_TRANSACTIONS = [t for t in DEMO_TRANSACTIONS if t['id'] != int(transaction_id)]
    
    return jsonify({'status': 'success', 'message': 'Transaction deleted successfully'})

if __name__ == '__main__':
    app.run(debug=True, host='0.0.0.0', port=5000)