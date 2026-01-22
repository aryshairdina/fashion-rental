<?php
// Database connection
$servername = "localhost";
$username = "root";  // Default username for XAMPP
$password = "";      // Default password for XAMPP
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start a session to store messages
session_start();

$message = ""; // To store the SweetAlert2 message

// Handle form submission for adding new Baju Kurung
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_name'])) {
    $product_name = $_POST['product_name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $image = $_FILES['product_image']['name'];
    $image_tmp = $_FILES['product_image']['tmp_name'];

    // Validate form data
    if (!empty($product_name) && !empty($description) && !empty($price) && !empty($image)) {
        // Move the uploaded image to the 'images' directory
        $target_dir = "images/";
        $target_file = $target_dir . basename($image);
        if (move_uploaded_file($image_tmp, $target_file)) {
            // Insert the data into the database with status as active (1)
            $sql = "INSERT INTO baju_kurung (product_name, description, price, image, status) 
                    VALUES ('$product_name', '$description', '$price', '$image', 1)";

            if ($conn->query($sql) === TRUE) {
                $message = "New Baju Kurung added successfully!";
            } else {
                $message = "Error adding Baju Kurung.";
            }
        } else {
            $message = "Error uploading file.";
        }
    } else {
        $message = "All fields are required.";
    }
}

// Handle edit form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_product_name'])) {
    $id = $_POST['id'];
    $edit_product_name = $_POST['edit_product_name'];
    $edit_description = $_POST['edit_description'];
    $edit_price = $_POST['edit_price'];
    $edit_status = $_POST['edit_status'];

    // Check if a new image was uploaded
    if ($_FILES['edit_product_image']['name'] != '') {
        $edit_image = $_FILES['edit_product_image']['name'];
        $edit_image_tmp = $_FILES['edit_product_image']['tmp_name'];
        $target_dir = "images/";
        $target_file = $target_dir . basename($edit_image);
        move_uploaded_file($edit_image_tmp, $target_file);
    } else {
        // Keep the existing image
        $edit_image = $_POST['existing_image'];
    }

    // Update the product details in the database
    $sql = "UPDATE baju_kurung SET product_name = '$edit_product_name', description = '$edit_description', 
            price = '$edit_price', image = '$edit_image', status = '$edit_status' WHERE product_id = $id";

    if ($conn->query($sql) === TRUE) {
        $message = "Baju Kurung updated successfully!";
    } else {
        $message = "Error updating Baju Kurung.";
    }
}

// Handle search functionality
$search_query = "";
if (isset($_GET['search'])) {
    $search_query = $_GET['search_query'];
    $sql = "SELECT * FROM baju_kurung WHERE product_id LIKE '%$search_query%' OR product_name LIKE '%$search_query%'";
} else {
    $sql = "SELECT * FROM baju_kurung";
}

$result = $conn->query($sql);

$conn->close();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Baju Kurung | Rentique</title> 
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="manage-bajukurung.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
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
                <li><a href="manage-rental.php">List Rentals</a></li>
                <li><a href="manage-staff.php">Manage Staff</a></li>
            </ul>
        </nav>
    </header>

    <!-- Admin Product Management -->
    <section class="admin-container">
        <h1 class="form-title">Manage Baju Kurung</h1>

        <!-- Search Form -->
        <form action="manage-bajukurung.php" method="GET" class="search-form">
            <input type="text" name="search_query" placeholder="Search by ID or Name" value="<?php echo $search_query; ?>">
            <button type="submit" name="search" class="btn">Search</button>
        </form>

        <!-- Button to open the popup form -->
        <button class="btn" id="addNewBajuBtn">Add New Baju Kurung</button>

        <!-- Table to display existing Baju Kurung -->
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Description</th>
                    <th>Price (RM)</th>
                    <th>Image</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Display each product from the database
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row['product_name'] . "</td>";
                        echo "<td>" . $row['description'] . "</td>";
                        echo "<td>RM " . number_format($row['price'], 2) . "</td>";
                        echo "<td><img src='images/" . $row['image'] . "' alt='" . $row['product_name'] . "' width='100'></td>";
                        echo "<td>" . ($row['status'] == 1 ? 'Active' : 'Inactive') . "</td>";
                        echo "<td><button class='btn edit-btn' data-id='" . $row['product_id'] . "' data-name='" . addslashes($row['product_name']) . "' data-description='" . addslashes($row['description']) . "' data-price='" . $row['price'] . "' data-image='" . addslashes($row['image']) . "' data-status='" . $row['status'] . "'>Edit</button></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No products found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </section>

    <!-- Insert Popup Form -->
    <div class="popup-form" id="popupForm">
        <div class="form-container">
            <h2>Add New Baju Kurung</h2>
            <form action="manage-bajukurung.php" method="POST" enctype="multipart/form-data">
                <label for="product-name">Baju Kurung Name</label>
                <input type="text" id="product-name" name="product_name" required>

                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required></textarea>

                <label for="price">Price (RM)</label>
                <input type="number" id="price" name="price" step="0.01" required>

                <label for="product-image">Product Image</label>
                <input type="file" id="product-image" name="product_image" accept="image/*" required>

                <button type="submit">Add Baju Kurung</button>  
                <button class="close-btn" id="closePopupBtn">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Edit Popup Form -->
    <div class="popup-form" id="editPopupForm">
        <div class="form-container">
            <h2>Edit Baju Kurung</h2>
            <form action="manage-bajukurung.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="edit-id" name="id">
                <input type="hidden" id="existing-image" name="existing_image">

                <label for="edit-product-name">Baju Kurung Name</label>
                <input type="text" id="edit-product-name" name="edit_product_name" required>

                <label for="edit-description">Description</label>
                <textarea id="edit-description" name="edit_description" rows="4" required></textarea>

                <label for="edit-price">Price (RM)</label>
                <input type="number" id="edit-price" name="edit_price" step="0.01" required>

                <label for="edit-status">Status</label>
                <select id="edit-status" name="edit_status" required>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>

                <label for="edit-product-image">Product Image</label>
                <input type="file" id="edit-product-image" name="edit_product_image" accept="imageS/*">

                <button type="submit">Save Changes</button>  
                <button class="close-btn" id="closeEditPopupBtn">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <script>
        // Add New Baju Kurung Popup
        const addNewBajuBtn = document.getElementById('addNewBajuBtn');
        const popupForm = document.getElementById('popupForm');
        const closePopupBtn = document.getElementById('closePopupBtn');

        addNewBajuBtn.addEventListener('click', () => {
            popupForm.style.display = 'flex';
        });

        closePopupBtn.addEventListener('click', () => {
            popupForm.style.display = 'none';
        });

        // Edit Baju Kurung Popup
        const editButtons = document.querySelectorAll('.edit-btn');
        const editPopupForm = document.getElementById('editPopupForm');
        const closeEditPopupBtn = document.getElementById('closeEditPopupBtn');

        editButtons.forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const description = button.getAttribute('data-description');
                const price = button.getAttribute('data-price');
                const image = button.getAttribute('data-image');
                const status = button.getAttribute('data-status');

                document.getElementById('edit-id').value = id;
                document.getElementById('edit-product-name').value = name;
                document.getElementById('edit-description').value = description;
                document.getElementById('edit-price').value = price;
                document.getElementById('existing-image').value = image;
                document.getElementById('edit-status').value = status;

                editPopupForm.style.display = 'flex';
            });
        });

        closeEditPopupBtn.addEventListener('click', () => {
            editPopupForm.style.display = 'none';
        });
    </script>
    <script>
    // Check if there's a PHP message to display
    <?php if (!empty($message)): ?>
        Swal.fire({
            title: "Success",
            text: "<?php echo $message; ?>",
            icon: "success",
            timer: 2000,
            showConfirmButton: false
        });
    <?php endif; ?>

    // Check if there's a PHP message to display
    <?php if (!empty($message)): ?>
        Swal.fire({
            title: "<?php echo strpos($message, 'successfully') !== false ? 'Success' : 'Error'; ?>",
            text: "<?php echo $message; ?>",
            icon: "<?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>",
            confirmButtonText: 'OK',
            timer: 2000,
            showConfirmButton: false
        });
    <?php endif; ?>

</script>
</body>
</html>
