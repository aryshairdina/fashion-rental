<?php
session_start(); // Ensure the session is started

// Connect to the database
$servername = "localhost";
$username = "root";  // Default for XAMPP
$password = "";      // Default for XAMPP
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the logged-in user's ID from the session
$user_id = $_SESSION['user_id'] ?? null; // Use null coalescing operator to prevent errors

if ($user_id === null) {
    die("User not logged in. Please log in to submit your Baju Kurung.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $baju_name = $_POST['baju_name'];
    $price = $_POST['price'];
    $contact_details = $_POST['contact_details'];

    // Handle file upload
    $target_dir = "images/";
    $picture_url = $target_dir . basename($_FILES["picture"]["name"]);
    move_uploaded_file($_FILES["picture"]["tmp_name"], $picture_url);

    // Use prepared statements to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO baju_kurung_sell (user_id, baju_name, price, picture_url, contact_details, status) VALUES (?, ?, ?, ?, ?, ?)");
    $status = 'Pending'; // Default status

    // Bind parameters and execute the statement
    $stmt->bind_param("isdsis", $user_id, $baju_name, $price, $picture_url, $contact_details, $status);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Your Baju Kurung has been submitted for review!'];
        header("Location: sell-yours.php"); // Redirect to clear POST data
        exit();
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Error: ' . $stmt->error];
    }

    $stmt->close(); // Close the statement after execution
}

// Fetch the baju submitted by the logged-in user
$sql = "SELECT * FROM baju_kurung_sell WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$stmt->close(); // Close the statement after fetching data

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell yours | Rentique</title> 
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="sell-yours.css">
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
            <button class="btn-signout" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="Sign Out">
            </button>
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <main>
        <h1>Sell Your Baju Kurung</h1>
        <?php if (isset($message)) { echo "<p class='message'>$message</p>"; } ?>
        
        <!-- Form to Submit Baju Kurung -->
        <form action="sell-yours.php" method="POST" enctype="multipart/form-data">
            <label for="baju_name">Baju Kurung Name:</label>
            <input type="text" id="baju_name" name="baju_name" required>

            <label for="price">Selling Price (RM):</label>
            <input type="number" id="price" name="price" step="0.01" required>

            <label for="picture">Upload Picture:</label>
            <input type="file" id="picture" name="picture" accept="image/*" required>

            <label for="contact_details">Contact Details:</label>
            <input type="text" id="contact_details" name="contact_details" required>

            <button class="btn-submit" type="submit">Submit</button>
        </form>

        <!-- Section to View Submitted Baju Kurung -->
        <section class="status-section">
            <h2 class="status-heading">Your Beautiful Creations Under Review</h2>
            <?php
            if ($result->num_rows > 0) {
                echo "<table>";
                echo "<thead><tr><th>Baju Name</th><th>Price (RM)</th><th>Status</th><th>Remarks</th></tr></thead>";
                echo "<tbody>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['baju_name'] . "</td>";
                    echo "<td>" . number_format($row['price'], 2) . "</td>";
                    echo "<td>" . $row['status'] . "</td>";
                    echo "<td>" . ($row['admin_remark'] ?? '-') . "</td>";
                    echo "</tr>";
                }
                echo "</tbody>";
                echo "</table>";
            } else {
                echo "<p>No submissions yet.</p>";
            }
            ?>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

<script>
    // Check for the PHP success/error message
    <?php if (isset($_SESSION['message'])): ?>
        Swal.fire({
            title: "<?php echo $_SESSION['message']['type'] === 'success' ? 'Success!' : 'Error!'; ?>",
            text: "<?php echo $_SESSION['message']['text']; ?>",
            icon: "<?php echo $_SESSION['message']['type']; ?>",
            confirmButtonText: 'OK'
        });
        <?php unset($_SESSION['message']); // Clear the message after displaying ?>
    <?php endif; ?>

    // Add confirmation before form submission
    document.querySelector('form').addEventListener('submit', function(e) {
        e.preventDefault(); // Prevent immediate form submission

        Swal.fire({
            title: 'Are you sure?',
            text: 'Do you want to submit this Baju Kurung?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, submit it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                this.submit(); // Submit the form if confirmed
            }
        });
    });
</script>

</body>
</html>
