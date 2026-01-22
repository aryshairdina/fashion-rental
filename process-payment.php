<?php
session_start(); // Start the session

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: sign-in.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rental_id = $_POST['rental_id'];
    $total_price = $_POST['total_price'];
    $payment_method = $_POST['payment_method'];
    $payment_status = ($payment_method === 'Credit Card') ? 'Paid' : 'Pending';
    $payment_date = date("Y-m-d H:i:s");

    // For QR Transfer, check if receipt is uploaded before marking as Paid
    if ($payment_method === 'QR Transfer' && isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
        // Handle receipt upload
        $receipt = $_FILES['payment_receipt']['name'];
        $receipt_tmp = $_FILES['payment_receipt']['tmp_name'];
        $receipt_path = "images/$receipt"; // Save the receipt in the "images" directory
        move_uploaded_file($receipt_tmp, $receipt_path);

        // Change payment status to Paid if receipt is uploaded
        $payment_status = 'Paid';

        // Update the payment_receipt column in the database with the file path
        $updateReceiptSql = "UPDATE payment SET payment_receipt = ? WHERE rental_id = ?";
        $stmt = $conn->prepare($updateReceiptSql);
        $stmt->bind_param("si", $receipt_path, $rental_id);
        $stmt->execute();
    }

    // Update payment status for the existing rental_id
    $updateSql = "UPDATE payment SET payment_status = ?, payment_method = ?, payment_date = ?, amount = ? WHERE rental_id = ?";
    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param("ssssi", $payment_status, $payment_method, $payment_date, $total_price, $rental_id);
    $stmt->execute();

    // Redirect to the success page with rental_id
    header("Location: payment-success.php?rental_id=" . $rental_id);
    exit;
} else {
    die("Invalid access.");
}
?>
