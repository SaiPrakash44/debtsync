# DebtSync V2 - Quick Start Guide

## Download and Extract
1. Download the `enhanced_debtsync_v2.zip` file
2. Extract it to your desired folder (e.g., `C:\debtsync` or `/home/user/debtsync`)

## Choose Your Setup Method

### Method 1: Python/Flask Version (Recommended - Modern Interface)

#### Prerequisites
- Python 3.11+ installed on your laptop
- MySQL or XAMPP installed

#### Steps:
1. **Install Python Dependencies**
   ```bash
   cd extracted_folder
   pip install flask mysql-connector-python
   ```

2. **Setup Database**
   - Start MySQL/XAMPP
   - Open MySQL command line or phpMyAdmin
   - Import the database:
   ```sql
   CREATE DATABASE debtsync;
   USE debtsync;
   SOURCE setup_database.sql;
   ```

3. **Configure Database Connection**
   - Open `main_database.py` (this is the full version with MySQL)
   - Update lines 22-27 with your database credentials:
   ```python
   DB_CONFIG = {
       'host': 'localhost',
       'user': 'root',           # Your MySQL username
       'password': '',           # Your MySQL password  
       'database': 'debtsync'
   }
   ```

4. **Run the Application**
   ```bash
   python main_database.py
   ```
   - Open browser: http://localhost:5000

### Method 2: PHP Version (Your Original Enhanced)

#### Prerequisites
- XAMPP or WAMP installed
- Apache and MySQL running

#### Steps:
1. **Copy Files**
   - Copy all `.php` files to `C:\xampp\htdocs\debtsync\`
   - Copy `assets/` and `api/` folders
   - Copy `setup_database.sql`

2. **Setup Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create database `debtsync`
   - Import `setup_database.sql`

3. **Configure Database**
   - Edit `server_connect.php`:
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "";        // Your MySQL password
   $dbname = "debtsync";
   ```

4. **Access Application**
   - Open browser: http://localhost/debtsync

## Features You'll Get

### Modern Dashboard
- Real-time statistics with animated counters
- Interactive charts (credits vs debits, monthly trends)
- Recent transactions overview
- Top customer rankings

### Transaction Management
- Add transactions with customer auto-complete
- Advanced filtering by customer, date, type
- Bulk delete operations
- Export to CSV/Excel

### Professional Reports
- Customer summary with complete analytics
- Monthly trend analysis
- Balance distribution charts
- Print-ready reports

### Enhanced Interface
- Responsive design (works on mobile/tablet)
- Professional gradient themes
- Smooth animations and transitions
- Bootstrap 5 modern styling

## Troubleshooting

### Database Connection Issues
- Ensure MySQL is running
- Check username/password in config files
- Verify database name is `debtsync`

### Permission Errors (Linux/Mac)
```bash
chmod 755 *.py
chmod 755 *.php
```

### Port Already in Use
- For Python: Change port in main.py (line with `port=5000`)
- For PHP: Use different folder name in htdocs

## Demo Mode
The `main.py` file runs in demo mode (no database needed) to showcase the interface. Use `main_database.py` for the full MySQL version.

## Support Files Included
- `README.md` - Complete documentation
- `INSTALLATION_GUIDE.md` - Detailed setup instructions
- `setup_database.sql` - Enhanced database schema
- All original PHP files enhanced with modern styling
- Templates for Flask version with professional design

Your enhanced DebtSync V2 is ready to use with a modern, attractive interface while preserving all your original database structure and functionality!