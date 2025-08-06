<?php
include 'server_connect.php';

$response = array();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['cust_name']);
    $amount = floatval($_POST['cust_amount']);
    $type = $_POST['trans_type'];

    // Validate input
    if (empty($name) || $amount <= 0 || !in_array($type, ['credit', 'debit'])) {
        $response['status'] = 'error';
        $response['message'] = 'Invalid input data';
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode($response);
            exit();
        } else {
            echo "<div class='alert alert-danger'>Invalid input data. <a href='dashboard.php'>Go Back</a></div>";
            exit();
        }
    }

    // Get current balance
    $stmt = $conn->prepare("SELECT balance FROM transactions WHERE customer_name = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $result = $stmt->get_result();
    $balance = 0;

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $balance = $row['balance'];
    }

    // Calculate new balance
    if ($type === "credit") {
        $balance += $amount;
    } else {
        $balance -= $amount;
    }

    // Insert new transaction
    $stmt = $conn->prepare("INSERT INTO transactions (customer_name, amount, transaction_type, balance) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdss", $name, $amount, $type, $balance);
    
    if ($stmt->execute()) {
        $response['status'] = 'success';
        $response['message'] = 'Transaction successfully added!';
        $response['new_balance'] = $balance;
        
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode($response);
        } else {
            echo "<div class='alert alert-success'>Transaction successfully added!<br><a href='dashboard.php' class='btn btn-primary'>Go Back to Dashboard</a></div>";
        }
    } else {
        $response['status'] = 'error';
        $response['message'] = 'Error adding transaction: ' . $conn->error;
        
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode($response);
        } else {
            echo "<div class='alert alert-danger'>Error adding transaction. <a href='dashboard.php'>Go Back</a></div>";
        }
    }
    
    $stmt->close();
} else {
    header('Location: dashboard.php');
}

$conn->close();
?>
