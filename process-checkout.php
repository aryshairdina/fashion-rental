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
    // Fetch user inputs
    $user_id = $_SESSION['user_id']; // Get user ID from session
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'] ?? null;
    $new_address = $_POST['new_address'] ?? null;
    $delivery_method = $_POST['delivery_method'];
    $payment_method = $_POST['payment_method'];
    $product_id = $_POST['product_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $total_price = $_POST['total_price'];

    // Check if new address was provided
    if ($new_address && empty($address)) {
        // Update the user_account table with the new address
        $updateAddressSql = "UPDATE user_account SET address = ? WHERE user_id = ?";
        $stmt = $conn->prepare($updateAddressSql);
        $stmt->bind_param("si", $new_address, $user_id);
        if ($stmt->execute()) {
            $address = $new_address; // Use the new address
        } else {
            die("Failed to update address.");
        }
    }

    // Calculate rental period (in days)
    $startDateObj = new DateTime($start_date);
    $endDateObj = new DateTime($end_date);
    $rental_days = $startDateObj->diff($endDateObj)->days + 1;

    // Insert rental details into `rental` table
    $rentalStatus = "Rental";
    $insertRentalSql = "INSERT INTO rental (user_id, rental_start_date, rental_end_date, rental_status, total_amount, delivery_address) 
                        VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertRentalSql);
    $stmt->bind_param("isssds", $user_id, $start_date, $end_date, $rentalStatus, $total_price, $address);
    if (!$stmt->execute()) {
        die("Failed to create rental record.");
    }
    $rental_id = $conn->insert_id;

    // Insert rental details into `rental_details` table
    $insertRentalDetailsSql = "INSERT INTO rental_details (rental_id, product_id, rental_period, delivery_method) 
                               VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($insertRentalDetailsSql);
    $stmt->bind_param("iiis", $rental_id, $product_id, $rental_days, $delivery_method);
    if (!$stmt->execute()) {
        die("Failed to create rental details record.");
    }

    // Update the status of the product in `baju_kurung` table to "0"
    $updateProductStatusSql = "UPDATE baju_kurung SET status = '0' WHERE product_id = ?";
    $stmt = $conn->prepare($updateProductStatusSql);
    $stmt->bind_param("i", $product_id);
    if (!$stmt->execute()) {
        die("Failed to update product status.");
    }

    // Insert payment details into `payment` table
    $paymentStatus = ($payment_method === "Credit Card" || $payment_method === "QR Transfer") ? "Pending" : "Unpaid";
    $paymentDate = date("Y-m-d H:i:s");
    $insertPaymentSql = "INSERT INTO payment (rental_id, payment_date, payment_method, payment_status, amount) 
                         VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertPaymentSql);
    $stmt->bind_param("isssd", $rental_id, $paymentDate, $payment_method, $paymentStatus, $total_price);
    if (!$stmt->execute()) {
        die("Failed to create payment record.");
    }

    // Redirect user to the payment page
    header("Location: payment-.php?rental_id=$rental_id&payment_method=" . urlencode($payment_method));
    exit();
} else {
    die("Invalid access.");
}
?>
