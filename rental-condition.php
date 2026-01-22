<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$rentalId = $_GET['rental_id'] ?? null;
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_condition'])) {
        // Update rental condition
        $rentalCondition = $_POST['rental_condition'];
        $updateSql = "UPDATE rental SET rental_condition = ? WHERE rental_id = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("si", $rentalCondition, $rentalId);
        if ($stmt->execute()) {
            // Update delivery status to Delivered
            $updateDeliveryStatusSql = "UPDATE delivery SET delivery_status = 'Received' WHERE rental_id = ?";
            $stmtDelivery = $conn->prepare($updateDeliveryStatusSql);
            $stmtDelivery->bind_param("i", $rentalId);
            if ($stmtDelivery->execute()) {
                $message = "Rental condition updated successfully and delivery status updated to Delivered!";
            } else {
                $message = "Rental condition updated, but failed to update delivery status.";
            }
        } else {
            $message = "Failed to update rental condition.";
        }
    }

    if (isset($_POST['mark_complete'])) {
        // Update rental status to Complete
        $updateStatusSql = "UPDATE rental SET rental_status = 'Complete' WHERE rental_id = ?";
        $stmt = $conn->prepare($updateStatusSql);
        $stmt->bind_param("i", $rentalId);
        if ($stmt->execute()) {
            // Update baju_kurung table status to 1 for all items in the rental
            $updateBajuKurungSql = "
                UPDATE baju_kurung 
                SET status = '1' 
                WHERE product_id IN (
                    SELECT product_id FROM rental_details WHERE rental_id = ?
                )";
            $stmtBajuKurung = $conn->prepare($updateBajuKurungSql);
            $stmtBajuKurung->bind_param("i", $rentalId);
            if ($stmtBajuKurung->execute()) {
                $message = "Rental marked as complete successfully, and Baju Kurung status updated!";
            } else {
                $message = "Rental marked as complete, but failed to update Baju Kurung status.";
            }
        } else {
            $message = "Failed to mark rental as complete.";
        }
    }
}


// Fetch rental details
$rentalSql = "
    SELECT r.*, u.full_name, u.email, u.phone, u.address, p.amount, d.delivery_status
    FROM rental r
    JOIN user_account u ON r.user_id = u.user_id
    LEFT JOIN payment p ON r.rental_id = p.rental_id
    LEFT JOIN delivery d ON r.rental_id = d.rental_id
    WHERE r.rental_id = ?";
$stmt = $conn->prepare($rentalSql);
$stmt->bind_param("i", $rentalId);
$stmt->execute();
$rentalResult = $stmt->get_result();
$rental = $rentalResult->fetch_assoc();

// Fetch rental items (rental_details)
$rentalDetailsSql = "
    SELECT rd.*, bk.product_name AS item_name, bk.description
    FROM rental_details rd
    JOIN baju_kurung bk ON rd.product_id = bk.product_id
    WHERE rd.rental_id = ?";
$stmt = $conn->prepare($rentalDetailsSql);
$stmt->bind_param("i", $rentalId);
$stmt->execute();
$rentalDetailsResult = $stmt->get_result();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Condition | Rentique</title>
    <link rel="stylesheet" href="rental-condition.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
    <!-- SweetAlert2 Script -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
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
        <div class="title-container">
            <!-- Back Button -->
            <a href="manage-rental.php" class="back-button">
                <img src="images/back-icon.png" alt="Back Icon">
            </a>
            <h1>Rental #<?= htmlspecialchars($rentalId) ?> - Update Condition</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= strpos($message, 'successfully') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Rental and Customer Information -->
        <section>
            <h2>Rental Information</h2>
            <p><strong>Status:</strong> <?= htmlspecialchars($rental['rental_status']) ?></p>
            <p><strong>Total Amount:</strong> RM<?= number_format($rental['amount'], 2) ?></p>
            <p><strong>Delivery Status:</strong> <?= htmlspecialchars($rental['delivery_status']) ?></p>
        </section>

        <section>
            <h2>Customer Information</h2>
            <p><strong>Name:</strong> <?= htmlspecialchars($rental['full_name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($rental['email']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($rental['phone']) ?></p>
            <p><strong>Address:</strong> <?= htmlspecialchars($rental['address']) ?></p>
        </section>

        <!-- Rental Items -->
        <section>
            <h2>Rental Items</h2>
            <ul>
                <?php while ($item = $rentalDetailsResult->fetch_assoc()): ?>
                    <li><?= htmlspecialchars($item['item_name']) ?> (<?= htmlspecialchars($item['description']) ?>)</li>
                <?php endwhile; ?>
            </ul>
        </section>

        <!-- Update Rental Condition -->
        <section>
            <h2>Update Rental Condition</h2>
            <form id="update-condition-form" method="POST">
                <label for="rental_condition">Rental Condition:</label>
                <textarea id="rental_condition" name="rental_condition"><?= htmlspecialchars($rental['rental_condition'] ?? '') ?></textarea><br><br><br>
                <div class="actions">
                    <button type="button" id="update-condition-btn" class="btn update">Update Condition</button>
                    <button type="button" id="mark-complete-btn" class="btn complete">Mark as Complete</button>
                </div>
                <!-- Hidden inputs for form submission -->
                <input type="hidden" name="update_condition" value="1" id="update-condition-input">
                <input type="hidden" name="mark_complete" value="1" id="mark-complete-input">
            </form>
        </section>
    </main>
    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <!-- SweetAlert2 Integration -->
    <script>
        // Update Condition Button
        document.getElementById('update-condition-btn').addEventListener('click', function () {
            const form = document.getElementById('update-condition-form');
            const condition = document.getElementById('rental_condition').value;

            if (!condition) {
                Swal.fire('Error', 'Rental condition cannot be empty.', 'error');
                return;
            }

            Swal.fire({
                title: 'Success!',
                text: 'Rental condition updated successfully.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                // Submit form with update_condition set
                document.getElementById('update-condition-input').value = '1';
                form.submit();
            });
        });

        // Mark as Complete Button
        document.getElementById('mark-complete-btn').addEventListener('click', function () {
            Swal.fire({
                title: 'Are you sure?',
                text: 'This will mark the rental as complete.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark as complete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Rental marked as complete successfully.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Submit form with mark_complete set
                        document.getElementById('mark-complete-input').value = '1';
                        document.getElementById('update-condition-form').submit();
                    });
                }
            });
        });
    </script>
</body>
</html>
