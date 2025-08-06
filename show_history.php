<?php
include 'server_connect.php';

$customer_name = isset($_GET['cust_name']) ? trim($_GET['cust_name']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$transaction_type = isset($_GET['transaction_type']) ? $_GET['transaction_type'] : '';

// Build query with filters
$where_conditions = array();
$params = array();
$param_types = '';

if (!empty($customer_name)) {
    $where_conditions[] = "customer_name LIKE ?";
    $params[] = "%$customer_name%";
    $param_types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(timestamp) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(timestamp) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

if (!empty($transaction_type)) {
    $where_conditions[] = "transaction_type = ?";
    $params[] = $transaction_type;
    $param_types .= 's';
}

$sql = "SELECT * FROM transactions";
if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}
$sql .= " ORDER BY timestamp DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - DebtSync V2</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-chart-line"></i> DebtSync V2</h4>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                    <i class="fas fa-plus-circle"></i> Add Transaction
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="show_history.php">
                    <i class="fas fa-history"></i> Transaction History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="summary.php">
                    <i class="fas fa-chart-bar"></i> Summary Reports
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
            <div class="container-fluid">
                <button class="btn btn-link" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="navbar-nav ms-auto">
                    <div class="nav-item">
                        <span class="navbar-text">
                            <i class="fas fa-clock"></i> <?php echo date('F j, Y g:i A'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid p-4">
            <div class="row">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Transaction History</h6>
                            <div>
                                <button class="btn btn-success btn-sm" onclick="exportToCSV()">
                                    <i class="fas fa-download"></i> Export CSV
                                </button>
                                <button class="btn btn-info btn-sm" data-bs-toggle="collapse" data-bs-target="#filtersCollapse">
                                    <i class="fas fa-filter"></i> Filters
                                </button>
                            </div>
                        </div>
                        
                        <!-- Filters Section -->
                        <div class="collapse" id="filtersCollapse">
                            <div class="card-body border-bottom bg-light">
                                <form method="GET" action="show_history.php" class="row g-3">
                                    <div class="col-md-3">
                                        <label for="cust_name" class="form-label">Customer Name</label>
                                        <input type="text" class="form-control" name="cust_name" value="<?php echo htmlspecialchars($customer_name); ?>" placeholder="Search customer...">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="date_from" class="form-label">From Date</label>
                                        <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="date_to" class="form-label">To Date</label>
                                        <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="transaction_type" class="form-label">Type</label>
                                        <select class="form-select" name="transaction_type">
                                            <option value="">All Types</option>
                                            <option value="credit" <?php echo $transaction_type == 'credit' ? 'selected' : ''; ?>>Credit</option>
                                            <option value="debit" <?php echo $transaction_type == 'debit' ? 'selected' : ''; ?>>Debit</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-search"></i> Apply Filters
                                        </button>
                                        <a href="show_history.php" class="btn btn-secondary">
                                            <i class="fas fa-times"></i> Clear
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="transactionsTable">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Customer Name</th>
                                            <th>Transaction Type</th>
                                            <th>Amount</th>
                                            <th>Balance</th>
                                            <th>Date & Time</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result->num_rows > 0): ?>
                                            <?php while($row = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $row['id']; ?></td>
                                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $row['transaction_type'] == 'credit' ? 'bg-success' : 'bg-danger'; ?>">
                                                        <i class="fas <?php echo $row['transaction_type'] == 'credit' ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                                                        <?php echo ucfirst($row['transaction_type']); ?>
                                                    </span>
                                                </td>
                                                <td class="<?php echo $row['transaction_type'] == 'credit' ? 'text-success' : 'text-danger'; ?>">
                                                    $<?php echo number_format($row['amount'], 2); ?>
                                                </td>
                                                <td class="<?php echo $row['balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                                    $<?php echo number_format($row['balance'], 2); ?>
                                                </td>
                                                <td><?php echo date('M j, Y g:i A', strtotime($row['timestamp'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteTransaction(<?php echo $row['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                                    <br>No transactions found matching your criteria
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Transaction Modal -->
    <div class="modal fade" id="addTransactionModal" tabindex="-1" aria-labelledby="addTransactionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTransactionModalLabel">Add New Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addTransactionForm" action="process_transaction.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="cust_name" class="form-label">Customer Name</label>
                            <input type="text" class="form-control" id="cust_name" name="cust_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="cust_amount" class="form-label">Amount</label>
                            <input type="number" step="0.01" class="form-control" id="cust_amount" name="cust_amount" required>
                        </div>
                        <div class="mb-3">
                            <label for="trans_type" class="form-label">Transaction Type</label>
                            <select class="form-select" id="trans_type" name="trans_type" required>
                                <option value="">Select Type</option>
                                <option value="credit">Credit</option>
                                <option value="debit">Debit</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/transactions.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#transactionsTable').DataTable({
                "pageLength": 25,
                "order": [[ 0, "desc" ]],
                "responsive": true
            });
        });

        function exportToCSV() {
            window.location.href = 'api/export_data.php?format=csv&' + window.location.search.substring(1);
        }

        function deleteTransaction(id) {
            if (confirm('Are you sure you want to delete this transaction?')) {
                fetch('api/delete_transaction.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        location.reload();
                    } else {
                        alert('Error deleting transaction: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>
