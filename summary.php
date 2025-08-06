<?php
include 'server_connect.php';

// Get summary data
$summary_query = "SELECT 
    customer_name,
    COUNT(*) as total_transactions,
    SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credit,
    SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debit,
    MAX(balance) as current_balance,
    MIN(timestamp) as first_transaction,
    MAX(timestamp) as last_transaction
    FROM transactions
    GROUP BY customer_name
    ORDER BY current_balance DESC";
$summary_result = $conn->query($summary_query);

// Monthly transaction data for chart
$monthly_query = "SELECT 
    DATE_FORMAT(timestamp, '%Y-%m') as month,
    SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credits,
    SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debits,
    COUNT(*) as transaction_count
    FROM transactions
    WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(timestamp, '%Y-%m')
    ORDER BY month";
$monthly_result = $conn->query($monthly_query);

$monthly_data = array();
while($row = $monthly_result->fetch_assoc()) {
    $monthly_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Reports - DebtSync V2</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a class="nav-link" href="show_history.php">
                    <i class="fas fa-history"></i> Transaction History
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="summary.php">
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
            <!-- Monthly Trend Chart -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Monthly Transaction Trends</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Summary Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Customer Summary Report</h6>
                            <button class="btn btn-success btn-sm" onclick="exportSummaryToCSV()">
                                <i class="fas fa-download"></i> Export Summary
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="summaryTable">
                                    <thead>
                                        <tr>
                                            <th>Customer Name</th>
                                            <th>Total Transactions</th>
                                            <th>Total Credits</th>
                                            <th>Total Debits</th>
                                            <th>Current Balance</th>
                                            <th>First Transaction</th>
                                            <th>Last Transaction</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($summary_result->num_rows > 0): ?>
                                            <?php while($row = $summary_result->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($row['customer_name']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $row['total_transactions']; ?></span>
                                                </td>
                                                <td class="text-success">
                                                    <i class="fas fa-arrow-up"></i>
                                                    $<?php echo number_format($row['total_credit'], 2); ?>
                                                </td>
                                                <td class="text-danger">
                                                    <i class="fas fa-arrow-down"></i>
                                                    $<?php echo number_format($row['total_debit'], 2); ?>
                                                </td>
                                                <td class="<?php echo $row['current_balance'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                                    <strong>$<?php echo number_format($row['current_balance'], 2); ?></strong>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($row['first_transaction'])); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($row['last_transaction'])); ?></td>
                                                <td>
                                                    <a href="show_history.php?cust_name=<?php echo urlencode($row['customer_name']); ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i> View History
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                                    <br>No customer data available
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
        // Monthly trend chart data
        const monthlyData = <?php echo json_encode($monthly_data); ?>;
        
        $(document).ready(function() {
            // Initialize DataTable
            $('#summaryTable').DataTable({
                "pageLength": 25,
                "order": [[ 4, "desc" ]],
                "responsive": true
            });

            // Initialize monthly trend chart
            const ctx = document.getElementById('monthlyTrendChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: monthlyData.map(item => {
                        const date = new Date(item.month + '-01');
                        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short' });
                    }),
                    datasets: [{
                        label: 'Credits',
                        data: monthlyData.map(item => parseFloat(item.credits)),
                        borderColor: 'rgb(40, 167, 69)',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.1
                    }, {
                        label: 'Debits',
                        data: monthlyData.map(item => parseFloat(item.debits)),
                        borderColor: 'rgb(220, 53, 69)',
                        backgroundColor: 'rgba(220, 53, 69, 0.1)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Monthly Transaction Trends'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        });

        function exportSummaryToCSV() {
            window.location.href = 'api/export_data.php?format=csv&type=summary';
        }
    </script>
</body>
</html>
