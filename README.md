# DebtSync V2 - Enhanced Customer Transaction Management System

## Overview
DebtSync V2 is a comprehensive customer debt management system designed for local vendors to track virtual transactions (credits and debits) for their customers. This enhanced version features a modern, attractive dashboard interface with advanced analytics and reporting capabilities.

## Features

### 🎨 Modern Interface
- **Responsive Design**: Beautiful Bootstrap 5-based interface that works on all devices
- **Interactive Dashboard**: Real-time statistics with animated counters and live charts
- **Gradient Themes**: Professional color schemes with smooth animations
- **Sidebar Navigation**: Intuitive navigation with smooth transitions

### 📊 Advanced Analytics
- **Interactive Charts**: Line charts for transaction trends, pie charts for credit/debit distribution
- **Real-time Updates**: Live data updates every 5 minutes
- **Monthly Trends**: 12-month historical analysis with peak detection
- **Customer Rankings**: Top customers by balance with visual indicators

### 💼 Transaction Management
- **Smart Search**: Auto-complete customer search with suggestions
- **Advanced Filtering**: Filter by customer, date range, and transaction type
- **Bulk Operations**: Select and delete multiple transactions
- **Balance Tracking**: Automatic running balance calculation

### 📈 Reporting System
- **Customer Summary**: Comprehensive customer analysis with transaction history
- **Export Options**: CSV/Excel export with filtered data
- **Print Support**: Professional print layouts for reports
- **Financial Overview**: Balance distribution and growth trend analysis

## Installation Options

### Option 1: Python/Flask Version (Recommended)
This is the enhanced version with the modern interface.

#### Requirements
- Python 3.11+
- MySQL/MariaDB
- Web server (optional for development)

#### Setup
1. **Database Setup**
   ```sql
   -- Import the enhanced database schema
   mysql -u root -p < setup_database.sql
   ```

2. **Install Dependencies**
   ```bash
   pip install flask mysql-connector-python
   ```

3. **Configure Database**
   Update database credentials in `main.py`:
   ```python
   DB_CONFIG = {
       'host': 'localhost',
       'user': 'root',
       'password': '',  # Your MySQL password
       'database': 'debtsync'
   }
   ```

4. **Run Application**
   ```bash
   python main.py
   ```
   Access at: http://localhost:5000

### Option 2: PHP Version (Original Enhanced)
Your original PHP files have been enhanced with modern styling.

#### Requirements
- PHP 7.4+
- MySQL/MariaDB
- Apache/Nginx web server

#### Setup
1. **Database Setup**
   ```sql
   mysql -u root -p < setup_database.sql
   ```

2. **Configure Database**
   Update `server_connect.php` with your database credentials:
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "";  // Your MySQL password
   $dbname = "debtsync";
   ```

3. **Deploy Files**
   - Copy all PHP files to your web server directory
   - Ensure `assets/` folder is accessible
   - Access via your web server URL

## Database Schema

### Tables
- **transactions**: Main transaction records with enhanced fields
- **transaction_audit**: Audit trail for all changes
- **customer_summary**: Optimized view for reporting

### Key Features
- **Automatic Balance Calculation**: Triggers maintain running balances
- **Audit Logging**: Complete change history tracking
- **Indexing**: Optimized queries for large datasets
- **Data Integrity**: Foreign key constraints and validation

## File Structure

```
DebtSync V2/
├── main.py                 # Flask application (Python version)
├── templates/              # HTML templates for Flask
│   ├── base.html          # Base template with modern styling
│   ├── dashboard.html     # Interactive dashboard
│   ├── history.html       # Transaction history with filtering
│   └── summary.html       # Comprehensive reports
├── dashboard.php          # Enhanced PHP dashboard
├── show_history.php       # Enhanced PHP history page
├── summary.php           # Enhanced PHP reports
├── process_transaction.php # Transaction processing
├── server_connect.php     # Database connection
├── index.php             # Entry point
├── setup_database.sql    # Enhanced database schema
├── assets/               # Static assets
│   ├── css/              # Stylesheets
│   └── js/               # JavaScript files
├── api/                  # API endpoints
│   ├── get_dashboard_data.php
│   ├── search_customers.php
│   ├── export_data.php
│   └── delete_transaction.php
└── README.md            # This file
```

## Usage Guide

### Adding Transactions
1. Click "Add Transaction" button or use the sidebar menu
2. Enter customer name (auto-complete will suggest existing customers)
3. Enter amount and select transaction type:
   - **Credit**: Money coming in (increases balance)
   - **Debit**: Money going out (decreases balance)
4. Submit to save

### Viewing History
1. Navigate to "Transaction History"
2. Use filters to narrow down results:
   - Customer name
   - Date range
   - Transaction type
3. Export filtered data as needed

### Generating Reports
1. Go to "Summary Reports"
2. View customer analytics and trends
3. Export comprehensive summaries
4. Print professional reports

### Dashboard Features
- **Real-time Statistics**: Total customers, credits, debits, transactions
- **Interactive Charts**: Click chart buttons to switch between line/bar views
- **Quick Actions**: Fast access to common operations
- **Recent Activity**: Latest transactions at a glance

## API Endpoints

### Dashboard Data
- `GET /api/dashboard_data` - Real-time statistics and chart data

### Customer Search
- `GET /api/search_customers?term=<query>` - Auto-complete suggestions

### Data Export
- `GET /api/export_data?type=<type>&format=csv` - Export transactions or summaries

### Transaction Management
- `POST /api/delete_transaction` - Delete transactions with balance recalculation

## Customization

### Styling
- Edit `templates/base.html` for global styling changes
- Modify CSS variables in the `:root` section for color schemes
- Add custom animations in the style blocks

### Database
- Extend `setup_database.sql` for additional fields
- Add custom triggers for business logic
- Create views for complex reporting needs

### Features
- Add new API endpoints in the `api/` directory
- Extend templates for additional pages
- Implement user authentication if needed

## Security Features

- **SQL Injection Prevention**: Prepared statements throughout
- **Input Validation**: Client and server-side validation
- **XSS Protection**: Escaped output in templates
- **Audit Trail**: Complete transaction history tracking

## Performance Optimizations

- **Database Indexing**: Strategic indexes on key fields
- **Efficient Queries**: Optimized SQL for large datasets
- **Caching**: Chart data caching for better performance
- **Responsive Design**: Minimal resource usage on mobile devices

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Support

This enhanced version maintains all your original database connections and variables while providing a modern, attractive interface with advanced features for professional customer debt management.

### Key Preserved Elements
- Original MySQL database structure
- All database connection variables
- Customer balance calculation logic
- Transaction processing workflow

### New Enhancements
- Modern responsive design
- Interactive charts and analytics
- Advanced filtering and search
- Professional reporting capabilities
- Real-time updates and animations