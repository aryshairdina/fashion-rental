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

// Get rental ID and payment method from URL
$rental_id = $_GET['rental_id'];
$payment_method = $_GET['payment_method'];

// Query to fetch total price from the payment table
$sql = "SELECT amount FROM payment WHERE rental_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $rental_id);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($total_price);

// Fetch the total price
if ($stmt->fetch()) {
    // Total price is now in $total_price
} else {
    // Handle case if no result is found
    $total_price = 0;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="payment-.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <?php
                $nav_links = [
                    'dashboard-customer.php' => 'Home',
                    'baju-kurung.php' => 'Baju Kurung',
                    'sell-yours.php' => 'Sell Yours',
                    'faq.php' => 'FAQ',
                    'about-us.php' => 'About Us',
                ];
                foreach ($nav_links as $link => $label) {
                    echo "<li><a href=\"$link\">$label</a></li>";
                }
                ?>
            </ul>
        </nav>
        <div class="header-buttons">
            <button class="btn-search" onclick="location.href='search-page.php'">
                <img src="images/search-icon.png" alt="Search">
            </button>
            <button class="btn-account" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="Account">
            </button>
            <button class="btn-signout" onclick="location.href='index.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="payment-page">
            <h1>Payment</h1>
            <div class="payment-details">
                <p><strong>Total Amount:</strong> RM<?= number_format($total_price, 2) ?></p>

                <?php if ($payment_method === 'Credit Card'): ?>
                    <div class="credit-card-form">
                        <h2>Pay with Credit/Debit Card</h2>
                        <form action="process-payment.php" method="POST">
                            <label for="card_number">Card Number:</label>
                            <input type="text" id="card_number" name="card_number" required placeholder="1234 5678 9101 1121">
                            
                            <div class="form-row">
                                <div>
                                    <label for="expiry_date">Expiry Date:</label>
                                    <input type="month" id="expiry_date" name="expiry_date" required>
                                </div><br>
                                <div>
                                    <label for="cvv">CVV:</label>
                                    <input type="text" id="cvv" name="cvv" required placeholder="123">
                                </div>
                            </div>
                            
                            <input type="hidden" name="rental_id" value="<?= $rental_id ?>">
                            <input type="hidden" name="total_price" value="<?= $total_price ?>">
                            <input type="hidden" name="payment_method" value="Credit Card">
                            
                            <button type="submit" class="pay-button">Pay Now</button>
                        </form>
                    </div>
                <?php elseif ($payment_method === 'QR Transfer'): ?>
                    <div class="qr-payment">
                        <h2>Pay with QR Transfer</h2>
                        <p>Scan the QR code below to complete the payment:</p>
                        <img src="images/qr-code.png" alt="QR Code" class="qr-image">
                        <form action="process-payment.php" method="POST" enctype="multipart/form-data">
                            <label for="payment_receipt">Upload Payment Receipt:</label>
                            <input type="file" id="payment_receipt" name="payment_receipt" required>
                            
                            <input type="hidden" name="rental_id" value="<?= $rental_id ?>">
                            <input type="hidden" name="total_price" value="<?= $total_price ?>">
                            <input type="hidden" name="payment_method" value="QR Transfer">
                            
                            <button type="submit" class="pay-button">Confirm Payment</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
