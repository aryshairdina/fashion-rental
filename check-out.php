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


// Fetch product details and rental info
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    // Calculate rental days
    $startDateObj = new DateTime($start_date);
    $endDateObj = new DateTime($end_date);
    $rental_days = $startDateObj->diff($endDateObj)->days + 1;

    // Fetch product info
    $productSql = "SELECT * FROM baju_kurung WHERE product_id = ?";
    $stmt = $conn->prepare($productSql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $productResult = $stmt->get_result();
    $product = $productResult->fetch_assoc();

    if (!$product) {
        die("Product not found.");
    }

    // Calculate total price
    $price_per_day = $product['price'];
    $total_price = $price_per_day * $rental_days;

    // Fetch user address using the logged-in user ID
    $user_id = $_SESSION['user_id'];
    $addressSql = "SELECT address FROM user_account WHERE user_id = ?";
    $stmt = $conn->prepare($addressSql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $addressResult = $stmt->get_result();
    $addressRow = $addressResult->fetch_assoc();
    $address = $addressRow['address'] ?? null;
} else {
    die("Invalid access.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Out | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="check-out.css">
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

    <main>
        <h1>Checkout</h1>
        <div class="checkout-container">
            <div class="rental-details">
                <h2>Rental Details</h2>
                <div class="details-container">
                    <div class="details-text">
                        <p><strong>Baju Kurung:</strong> <?= htmlspecialchars($product['product_name']) ?></p>
                        <p><strong>Start Date:</strong> <?= htmlspecialchars($start_date) ?></p>
                        <p><strong>End Date:</strong> <?= htmlspecialchars($end_date) ?></p>
                        <p><strong>Total Days:</strong> <?= $rental_days ?> days</p>
                        <p><strong>Price per Day:</strong> RM<?= number_format($price_per_day, 2) ?></p>
                        <p><strong>Total Price:</strong> RM<?= number_format($total_price, 2) ?></p>
                    </div>
                    <div class="details-image">
                        <img src="images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
                    </div>
                </div>
            </div>

            <!-- Address and Payment -->
            <div class="checkout-form">
                <h2>Delivery and Payment</h2>
                <form action="process-checkout.php" method="POST">
                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" required><br><br>

                    <label for="phone">Phone Number:</label>
                    <input type="text" id="phone" name="phone" required><br><br>

                    <label for="address">Address:</label>
                    <?php if ($address): ?>
                        <textarea id="address" name="address" rows="3" readonly><?= htmlspecialchars($address) ?></textarea>
                    <?php else: ?>
                        <textarea id="new_address" name="new_address" rows="3" placeholder="Enter your address" required></textarea>
                    <?php endif; ?><br><br>
                    <label for="delivery_method">Delivery Method:</label>
                    <select name="delivery_method" id="delivery_method" required>
                        <option value="Pickup">Pickup at Store</option>
                        <option value="Delivery">Delivery</option>
                    </select><br><br>
                    <label for="payment_method">Payment Method:</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="Credit Card">Credit Card</option>
                        <option value="QR Transfer">QR Transfer</option>
                    </select>
                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">
                    <input type="hidden" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                    <input type="hidden" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                    <input type="hidden" name="total_price" value="<?= htmlspecialchars($total_price) ?>">
                    <button type="submit" class="checkout-button">Proceed to Payment</button>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
