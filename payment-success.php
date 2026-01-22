<?php
include('session.php'); // Include session check at the top of your page
?>


<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Fetch rental details
$rental_id = $_GET['rental_id'] ?? null;

if ($rental_id) {
    $sql = "SELECT r.rental_id, r.rental_start_date, r.rental_end_date, r.total_amount, 
                   rd.delivery_method, p.payment_method, p.payment_date, p.payment_status 
            FROM rental r
            JOIN rental_details rd ON r.rental_id = rd.rental_id
            JOIN payment p ON r.rental_id = p.rental_id
            WHERE r.rental_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rental_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rental = $result->fetch_assoc();
} else {
    die("Rental ID not provided.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="payment-success.css">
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
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <main>
        <div class="success-container">
            <h1>Payment Successful!</h1>
            <p>Thank you for renting with Rentique. Your rental details are as follows:</p>

            <div class="details">
                <p><strong>Rental ID:</strong> <?= htmlspecialchars($rental['rental_id']) ?></p>
                <p><strong>Start Date:</strong> <?= htmlspecialchars($rental['rental_start_date']) ?></p>
                <p><strong>End Date:</strong> <?= htmlspecialchars($rental['rental_end_date']) ?></p>
                <p><strong>Total Amount Paid:</strong> RM<?= number_format($rental['total_amount'], 2) ?></p>
                <p><strong>Delivery Method:</strong> <?= htmlspecialchars($rental['delivery_method']) ?></p>
                <p><strong>Payment Method:</strong> <?= htmlspecialchars($rental['payment_method']) ?></p>
                <p><strong>Payment Date:</strong> <?= htmlspecialchars($rental['payment_date']) ?></p>
                <p><strong>Payment Status:</strong> <?= htmlspecialchars($rental['payment_status']) ?></p>
            </div>

            <a href="dashboard-customer.php" class="back-button">Back to Home</a>
        </div>
    </main>
    
    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
