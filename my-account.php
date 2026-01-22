<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: sign-in.php");
    exit();
}

// Get the user ID from the session
$user_id = $_SESSION['user_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$full_name = $phone = $address = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_account'])) {
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    // Update user account details in the database
    $sql_update = "UPDATE user_account SET full_name = ?, phone = ?, address = ? WHERE user_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("sssi", $full_name, $phone, $address, $user_id);
    if ($stmt_update->execute()) {
        // Store the success message in session
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Details updated successfully!'];
    } else {
        // Store the error message in session
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Error updating details. Please try again.'];
    }

    // Redirect to the same page to trigger SweetAlert2
    header("Location: my-account.php");
    exit();
}

// Fetch user details from the user_account table
$sql_user = "SELECT * FROM user_account WHERE user_id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user_data = $result_user->fetch_assoc();

// Fetch rental history from the rental table
$sql_rentals = "SELECT r.rental_id, r.rental_start_date, r.rental_end_date, r.total_amount, bk.product_name
                FROM rental r
                JOIN rental_details rd ON r.rental_id = rd.rental_id
                JOIN baju_kurung bk ON rd.product_id = bk.product_id
                WHERE r.user_id = ?";
$stmt_rentals = $conn->prepare($sql_rentals);
$stmt_rentals->bind_param("i", $user_id);
$stmt_rentals->execute();
$result_rentals = $stmt_rentals->get_result();

// Close the prepared statements
$stmt_user->close();
$stmt_rentals->close();

// Close the database connection
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="my-account.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
                <img src="images/account-icon.png" alt="Cart">
            </button>
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <!-- Account Section -->
    <section class="account-container">
        <h1 class="account-title">My Account</h1>
        
        <?php if (isset($_SESSION['message'])): ?>
    <div class="alert <?php echo $_SESSION['message']['type'] === 'success' ? 'success' : 'error'; ?>">
        <?php echo $_SESSION['message']['text']; ?>
    </div>
    <?php unset($_SESSION['message']); // Clear the message after displaying ?>
<?php endif; ?>

        
        <!-- Account Details -->
        <div class="account-details">
            <p><span>Name:</span> <?php echo $user_data['full_name']; ?></p>
            <p><span>Email:</span> <?php echo $user_data['email']; ?></p>
            <p><span>Phone:</span> <?php echo $user_data['phone']; ?></p>
            <p><span>Address:</span> <?php echo $user_data['address']; ?></p>
        </div>

        <!-- Rental History -->
        <div class="order-history">
            <h2 class="section-title">Rental History</h2>
            <ul class="order-list">
                <?php if ($result_rentals->num_rows > 0): ?>
                    <?php while ($rental = $result_rentals->fetch_assoc()): ?>
    <li>
        <span>Rental #<?php echo $rental['rental_id']; ?>:</span><br>
        <a href="cust-rentaldetails.php?rental_id=<?php echo $rental['rental_id']; ?>">
            <?php echo $rental['product_name']; ?> - RM <?php echo number_format($rental['total_amount'], 2); ?>
        </a><br>
        Rental Period: <?php echo $rental['rental_start_date']; ?> to <?php echo $rental['rental_end_date']; ?>
    </li>
<?php endwhile; ?>

                <?php else: ?>
                    <p>No recent rental history.</p>
                <?php endif; ?>
            </ul>
        </div><br><br>

        <!-- Account Options -->
        <div class="account-options">
            <h2 class="section-title">Account Options</h2>
            <button id="updateAccountBtn">Update Account Details</button>
            <button onclick="location.href='sign-out.php'">Log Out</button>
        </div>
    </section>

    <!-- Popup Form for Updating Account Details -->
    <div id="updateAccountModal" class="modal">
        <div class="modal-content">
            <h2>Update Account Details</h2>
            <form action="my-account.php" method="POST">
                <input type="text" name="full_name" placeholder="Full Name" value="<?php echo $user_data['full_name']; ?>" required>
                <input type="text" name="phone" placeholder="Phone Number" value="<?php echo $user_data['phone']; ?>" required>
                <input type="text" name="address" placeholder="Address" value="<?php echo $user_data['address']; ?>">
                <button type="submit" name="update_account">Update</button>  
                <button type="button" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <script>
        // Open the update account modal
        document.getElementById('updateAccountBtn').onclick = function() {
            document.getElementById('updateAccountModal').style.display = "block";
        }

        // Close the update account modal
        function closeModal() {
            document.getElementById('updateAccountModal').style.display = "none";
        }

    // Check for the PHP session message
    <?php if (isset($_SESSION['message'])): ?>
        Swal.fire({
            title: "<?php echo $_SESSION['message']['type'] === 'success' ? 'Success!' : 'Error!'; ?>",
            text: "<?php echo $_SESSION['message']['text']; ?>",
            icon: "<?php echo $_SESSION['message']['type']; ?>",
            confirmButtonText: 'OK'
        });
        <?php unset($_SESSION['message']); // Clear the message after displaying ?>
    <?php endif; ?>
    
    </script>
</body>
</html>
