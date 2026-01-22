<?php
// Database connection
$servername = "localhost";
$username = "root"; // Default for XAMPP
$password = "";     // Default for XAMPP
$dbname = "fashion-rentaldb";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get Rental ID from URL or set a default for testing
if (isset($_GET['rental_id'])) {
    $rentalId = $_GET['rental_id'];
} else {
    die("Rental ID is required.");
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['prepare_delivery'])) {
        // Check if the delivery entry exists for this rental_id
        $checkDeliverySql = "SELECT * FROM delivery WHERE rental_id = ?";
        $stmt = $conn->prepare($checkDeliverySql);
        $stmt->bind_param("i", $rentalId);
        $stmt->execute();
        $deliveryResult = $stmt->get_result();

        // Insert new delivery entry if not exists
        if ($deliveryResult->num_rows === 0) {
            $insertDeliverySql = "INSERT INTO delivery (rental_id, delivery_address, delivery_status) 
                                  SELECT rental_id, delivery_address, 'Prepare Delivery' 
                                  FROM rental WHERE rental_id = ?";
            $stmt = $conn->prepare($insertDeliverySql);
            $stmt->bind_param("i", $rentalId);
            $stmt->execute();
        } else {
            // Update the delivery_status to 'Prepare Delivery' if it already exists
            $updateDeliverySql = "UPDATE delivery SET delivery_status = 'Prepare Delivery' WHERE rental_id = ?";
            $stmt = $conn->prepare($updateDeliverySql);
            $stmt->bind_param("i", $rentalId);
            $stmt->execute();
        }

        // Redirect to prepare-delivery.php
        header("Location: prepare-delivery.php?rental_id=$rentalId");
        exit();
    }

    if (isset($_POST['check_condition'])) {
        // Update delivery status to "Delivered"
        $updateDeliveryStatusSql = "UPDATE delivery SET delivery_status = 'Delivered' WHERE rental_id = ?";
        $stmt = $conn->prepare($updateDeliveryStatusSql);
        $stmt->bind_param("i", $rentalId);
        $stmt->execute();

        // Redirect to rental-condition.php or provide a message
        header("Location: rental-condition.php?rental_id=$rentalId");
        exit();
    }
}

// Fetch rental details
$sql = "
    SELECT r.*, u.full_name, u.email, u.phone, u.address, p.payment_status, 
           p.amount, d.delivery_status, rd.delivery_method
    FROM rental r
    JOIN user_account u ON r.user_id = u.user_id
    LEFT JOIN payment p ON r.rental_id = p.rental_id
    LEFT JOIN delivery d ON r.rental_id = d.rental_id
    LEFT JOIN rental_details rd ON r.rental_id = rd.rental_id
    WHERE r.rental_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $rentalId);
$stmt->execute();
$result = $stmt->get_result();
$rental = $result->fetch_assoc();

// Check if rental exists
if (!$rental) {
    die("<p>Rental not found for ID: $rentalId.</p>");
}

// Close the connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Details | Rentique</title>
    <link rel="stylesheet" href="rental-details.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">Rentique</div>
        <nav>
            <ul>
                <li><a href="dashboard-staff.php">Home</a></li>
                <li><a href="manage-sell.php">Manage Selling Requests</a></li>
                <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                <li><a href="manage-rental.php">Manage Rental</a></li>
                <li><a href="manage-staff.php">Manage Staff</a></li>
            </ul>
        </nav>
    </header>
    <main>
        <!-- Rental Header -->
        <div class="rental-header">
            <!-- Back Button -->
            <a href="manage-rental.php" class="back-button">
                <img src="images/back-icon.png" alt="Back Icon">
            </a>
            <h1>Rental #<?= $rentalId ?></h1>
            <p><?= date("F j, Y, g:i a", strtotime($rental['created_at'])) ?></p>   
            <span class="status"><?= $rental['rental_status'] ?></span>
        </div>

        <!-- Rental Sections -->
        <div class="rental-sections">
            <!-- Order Details -->
            <section class="order-section">
                <h2>Rental Details</h2>
                <p><strong>Rental Status:</strong> <?= $rental['rental_status'] ?></p>
                <p><strong>Delivery Status:</strong> <?= $rental['delivery_status'] ?></p>
                <p><strong>Delivery Method:</strong> <?= $rental['delivery_method'] ?></p>
                <p><strong>Total Amount:</strong> RM<?= number_format($rental['amount'], 2) ?></p>
            </section>

            <!-- Customer Information -->
            <section class="customer-section">
                <h2>Customer Information</h2>
                <p><strong>Name:</strong> <?= $rental['full_name'] ?></p>
                <p><strong>Email:</strong> <?= $rental['email'] ?></p>
                <p><strong>Phone:</strong> <?= $rental['phone'] ?></p>
                <p><strong>Address:</strong> <?= $rental['address'] ?></p>
            </section>
        </div>

        <!-- Action Buttons -->
        <form id="prepare-delivery-form" method="POST" class="actions">
            <?php if ($rental['delivery_status'] !== "Ready for Delivery" && $rental['delivery_status'] !== "Delivered" 
            && $rental['delivery_status'] !== "Returning" && $rental['delivery_status'] !== "Received"): ?>
                <button type="button" id="prepare-delivery" class="btn prepare-delivery">Prepare Delivery</button>
            <?php endif; ?>
            <?php if ($rental['rental_status'] !== 'Complete'): ?>
                <button type="submit" name="check_condition" class="btn check-condition">Check Condition</button>
            <?php endif; ?>
        </form>
    </main>
    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <!-- SweetAlert2 Integration -->
    <script>
        document.getElementById('prepare-delivery').addEventListener('click', function (e) {
            e.preventDefault(); // Prevent default form submission

            // Show SweetAlert2 dialog
            Swal.fire({
                title: 'Confirm Prepare Delivery',
                text: 'Are you sure you want to mark this rental as "Prepare Delivery"?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, confirm!',
                cancelButtonText: 'No, cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // If confirmed, submit the form
                    const form = document.getElementById('prepare-delivery-form');
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'prepare_delivery';
                    form.appendChild(hiddenInput);
                    form.submit();
                }
            });
        });
    </script>
</body>
</html>
