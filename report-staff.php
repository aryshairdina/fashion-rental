<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fashion-rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize filters
$reportType = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$rentalStatus = isset($_GET['rental_status']) ? $_GET['rental_status'] : '';
$paymentStatus = isset($_GET['payment_status']) ? $_GET['payment_status'] : '';
$deliveryStatus = isset($_GET['delivery_status']) ? $_GET['delivery_status'] : '';
$productName = isset($_GET['product_name']) ? $_GET['product_name'] : '';
$rating = isset($_GET['rating']) ? $_GET['rating'] : '';
$deliveryPersonnel = isset($_GET['delivery_personnel']) ? $_GET['delivery_personnel'] : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Define report queries and columns
$reports = [
    "rental_report" => [
        "query" => "SELECT r.rental_id, u.full_name, r.rental_start_date, r.rental_status, 
                        p.payment_status, p.amount, d.delivery_status, bk.product_name
                    FROM rental r
                    JOIN user_account u ON r.user_id = u.user_id
                    LEFT JOIN payment p ON r.rental_id = p.rental_id
                    LEFT JOIN delivery d ON r.rental_id = d.rental_id
                    LEFT JOIN rental_details rd ON r.rental_id = rd.rental_id
                    LEFT JOIN baju_kurung bk ON rd.product_id = bk.product_id",
        "columns" => ["Rental ID", "Full Name", "Rental Start Date", "Rental Status", "Payment Status", "Amount", "Delivery Status", "Product Name"],
        "purpose" => "Track rental activity, revenue, and rental status along with the rented product."
    ],
    "payment_report" => [
        "query" => "SELECT p.payment_id, u.full_name, p.payment_date, p.payment_status, 
                        p.amount 
                    FROM payment p
                    JOIN rental r ON p.rental_id = r.rental_id
                    JOIN user_account u ON r.user_id = u.user_id",
        "columns" => ["Payment ID", "Full Name", "Payment Date", "Payment Status", "Amount"],
        "purpose" => "Track payments, identify pending payments, and monitor revenue."
    ],
    "product_review_report" => [
        "query" => "SELECT pr.review_id, bk.product_name, pr.rating, pr.comment, pr.review_date 
                    FROM product_review pr
                    JOIN baju_kurung bk ON pr.product_id = bk.product_id
                    ORDER BY pr.review_date DESC",
        "columns" => ["Review ID", "Product Name", "Rating", "Comment", "Review Date"],
        "purpose" => "Monitor customer feedback and product ratings."
    ],
    "delivery_report" => [
        "query" => "SELECT d.delivery_id AS delivery_id, r.rental_id AS rental_id, 
                        dp.delivery_personnel_name AS delivery_personnel, 
                        d.delivery_address AS address, 
                        d.delivery_date AS delivery_date, 
                        d.delivery_status AS delivery_status
                    FROM delivery d
                    JOIN rental r ON d.rental_id = r.rental_id
                    JOIN delivery_personnel dp ON d.delivery_personnel_id = dp.delivery_personnel_id",
        "columns" => ["Delivery ID", "Rental ID", "Delivery Personnel", "Address", "Delivery Date", "Delivery Status"],
        "purpose" => "Track delivery status, delivery personnel performance, and delivery timeliness."
    ],
    "baju_kurung_sale_report" => [
        "query" => "SELECT bks.sell_id, u.full_name, bks.baju_name, bks.price, bks.status, bks.submission_date
                    FROM baju_kurung_sell bks
                    JOIN user_account u ON bks.user_id = u.user_id",
        "columns" => ["Sell ID", "Full Name", "Baju Name", "Price", "Status", "Submission Date"],
        "purpose" => "Track baju kurung sales and monitor sale statuses."
    ]
];

// Select report query and columns based on type
$sql = isset($reports[$reportType]) ? $reports[$reportType]['query'] : '';
$columns = isset($reports[$reportType]) ? $reports[$reportType]['columns'] : [];
$purpose = isset($reports[$reportType]) ? $reports[$reportType]['purpose'] : '';

// Dynamic header title
$headerTitle = empty($reportType) ? "Generate Reports" : ucfirst(str_replace('_', ' ', $reportType));

if (!empty($sql)) {
    // Apply filters for each report
    $whereClauses = [];
    
    if ($reportType == 'rental_report') {
        if (!empty($rentalStatus)) {
            $whereClauses[] = "r.rental_status = '$rentalStatus'";
        }
        if (!empty($paymentStatus)) {
            $whereClauses[] = "p.payment_status = '$paymentStatus'";
        }
        if (!empty($deliveryStatus)) {
            $whereClauses[] = "d.delivery_status = '$deliveryStatus'";
        }
        if (!empty($productName)) {
            $whereClauses[] = "bk.product_name LIKE '%$productName%'";
        }
    }
    
    if ($reportType == 'payment_report') {
        if (!empty($paymentStatus)) {
            $whereClauses[] = "p.payment_status = '$paymentStatus'";
        }
        if (!empty($startDate) && !empty($endDate)) {
            $whereClauses[] = "p.payment_date BETWEEN '$startDate' AND '$endDate'";
        }
    }

    if ($reportType == 'product_review_report') {
        if (!empty($rating)) {
            $whereClauses[] = "pr.rating = '$rating'";
        }
        if (!empty($productName)) {
            $whereClauses[] = "bk.product_name LIKE '%$productName%'";
        }
    }

    if ($reportType == 'delivery_report') {
        if (!empty($deliveryStatus)) {
            $whereClauses[] = "d.delivery_status = '$deliveryStatus'";
        }
        if (!empty($deliveryPersonnel)) {
            $whereClauses[] = "dp.delivery_personnel_name LIKE '%$deliveryPersonnel%'";
        }
        if (!empty($startDate) && !empty($endDate)) {
            $whereClauses[] = "d.delivery_date BETWEEN '$startDate' AND '$endDate'";
        }
    }

    if ($reportType == 'baju_kurung_sale_report') {
        if (!empty($status)) {
            $whereClauses[] = "bks.status = '$status'";
        }
    }

    // Combine WHERE clauses and apply to query
    if (!empty($whereClauses)) {
        if (strpos($sql, 'ORDER BY') !== false) {
            $sql = str_replace('ORDER BY', 'WHERE ' . implode(' AND ', $whereClauses) . ' ORDER BY', $sql);
        } else {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }
    }

    $result = $conn->query($sql);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $headerTitle; ?> | Admin Panel</title>
    <link rel="stylesheet" href="manage-rental.css">
    <link rel="icon" type="image/x-icon" href="images/logo.png">
</head>
<style>
    button {
        background-color: #ff4b5c;
        color: #fff;
        border: none;
        border-radius: 5px;
        font-size: 1rem;
        cursor: pointer;
        transition: background-color 0.3s;
        padding: 10px 20px;
        margin-top: 10px;
    }
    button:hover {
        background-color: #e04351;
    }
    .table-container {
        margin-top: 20px;
        max-width: 100%;
    }
    .filters-container {
        margin-top: 20px;
        text-align: center;
    }
    .filters-container input,
    .filters-container select {
        margin-right: 10px;
    }
    .filter-button {
        display: inline-block;
        background-color: #ff4b5c;
        color: #fff;
        border: none;
        border-radius: 5px;
        font-size: 1rem;
        cursor: pointer;
        padding: 10px 20px;
        transition: background-color 0.3s;
    }
    .filter-button:hover {
        background-color: #e04351;
    }
</style>
<body>
    <div class="wrapper">
        <header>
            <div class="logo">Rentique</div>
            <nav>
                <ul>
                    <li><a href="dashboard-staff.php">Home</a></li>
                    <li><a href="manage-sell.php">Manage Selling Requests</a></li>
                    <li><a href="manage-bajukurung.php">Manage Baju Kurung</a></li>
                    <li><a href="report-staff.php" class="active">List Rental</a></li>
                </ul>
            </nav>
        </header>
        <main>
        <div class="title-container">
    <a href="javascript:history.back()" class="back-button">
        <img src="images/back-icon.png" alt="Back Icon">
    </a>
    <h1 class="form-title"><?= $headerTitle; ?></h1>
</div>


            <?php if (empty($reportType)): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Type of Reports</th>
                                <th>Purpose</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $key => $report): ?>
                                <tr>
                                    <td><?= ucwords(str_replace('_', ' ', $key)); ?></td>
                                    <td><?= $report['purpose']; ?></td>
                                    <td>
                                        <form method="GET" action="">
                                            <input type="hidden" name="report_type" value="<?= $key; ?>">
                                            <button type="submit">Generate Report</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="filters-container">
                    <form method="GET" action="">
                        <input type="hidden" name="report_type" value="<?= $reportType; ?>">

                        <!-- Filters for rental report -->
                        <?php if ($reportType == 'rental_report'): ?>
                            <label for="rental_status">Rental Status:</label>
                            <select name="rental_status">
                                <option value="">All</option>
                                <option value="rental" <?= $rentalStatus == 'rental' ? 'selected' : ''; ?>>Rental</option>
                                <option value="complete" <?= $rentalStatus == 'complete' ? 'selected' : ''; ?>>Complete</option>
                            </select>
                            <label for="payment_status">Payment Status:</label>
                            <select name="payment_status">
                                <option value="">All</option>
                                <option value="paid" <?= $paymentStatus == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="pending" <?= $paymentStatus == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                            <label for="delivery_status">Delivery Status:</label>
                            <select name="delivery_status">
                                <option value="">All</option>
                                <option value="delivered" <?= $deliveryStatus == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="prepare delivery" <?= $deliveryStatus == 'prepare delivery' ? 'selected' : ''; ?>>Prepare Delivery</option>
                                <option value="ready for delivery" <?= $deliveryStatus == 'ready for delivery' ? 'selected' : ''; ?>>Ready for Delivery</option>
                                <option value="returning" <?= $deliveryStatus == 'returning' ? 'selected' : ''; ?>>Returning</option>
                            </select>
                            <label for="product_name">Product Name:</label>
                            <input type="text" name="product_name" value="<?= $productName; ?>" placeholder="Enter product name">
                        <?php endif; ?>

                        <!-- Filters for payment report -->
                        <?php if ($reportType == 'payment_report'): ?>
                            <label for="payment_status">Payment Status:</label>
                            <select name="payment_status">
                                <option value="">All</option>
                                <option value="paid" <?= $paymentStatus == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="pending" <?= $paymentStatus == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                            <label for="start_date">Start Date:</label>
                            <input type="month" name="start_date" value="<?= $startDate; ?>">
                            <label for="end_date">End Date:</label>
                            <input type="month" name="end_date" value="<?= $endDate; ?>">
                        <?php endif; ?>

                        <!-- Filters for product review report -->
                        <?php if ($reportType == 'product_review_report'): ?>
                            <label for="rating">Rating:</label>
                            <select name="rating">
                                <option value="">All</option>
                                <option value="5" <?= $rating == '5' ? 'selected' : ''; ?>>5 Stars</option>
                                <option value="4" <?= $rating == '4' ? 'selected' : ''; ?>>4 Stars</option>
                                <option value="3" <?= $rating == '3' ? 'selected' : ''; ?>>3 Stars</option>
                                <option value="2" <?= $rating == '2' ? 'selected' : ''; ?>>2 Stars</option>
                                <option value="1" <?= $rating == '1' ? 'selected' : ''; ?>>1 Star</option>
                            </select>
                            <label for="product_name">Product Name:</label>
                            <input type="text" name="product_name" value="<?= $productName; ?>" placeholder="Enter product name">
                        <?php endif; ?>

                        <!-- Filters for delivery report -->
                        <?php if ($reportType == 'delivery_report'): ?>
                            <label for="delivery_status">Delivery Status:</label>
                            <select name="delivery_status">
                                <option value="">All</option>
                                <option value="delivered" <?= $deliveryStatus == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="ready for delivery" <?= $deliveryStatus == 'ready for delivery' ? 'selected' : ''; ?>>Ready for Delivery</option>
                            </select>
                            <label for="delivery_personnel">Delivery Personnel:</label>
                            <input type="text" name="delivery_personnel" value="<?= $deliveryPersonnel; ?>" placeholder="Enter delivery personnel">
                            <label for="start_date">Start Date:</label>
                            <input type="month" name="start_date" value="<?= $startDate; ?>">
                            <label for="end_date">End Date:</label>
                            <input type="month" name="end_date" value="<?= $endDate; ?>">
                        <?php endif; ?>

                        <!-- Filters for baju kurung sale report -->
                        <?php if ($reportType == 'baju_kurung_sale_report'): ?>
                            <label for="status">Status:</label>
                            <select name="status">
                                <option value="">All</option>
                                <option value="Accepted" <?= $status == 'Accepted' ? 'selected' : ''; ?>>Accepted</option>
                                <option value="Rejected" <?= $status == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        <?php endif; ?>

                        <button type="submit" class="filter-button">Filter</button>
                    </form>
                </div>

                <?php if (!empty($result) && $result->num_rows > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $column): ?>
                                        <th><?= $column; ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <?php foreach ($columns as $column): ?>
                                            <td><?= htmlspecialchars($row[strtolower(str_replace(' ', '_', $column))] ?? ''); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <button onclick="window.print()">🖨️ Print Report</button>
                <?php else: ?>
                    <p>No data available for this report.</p>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        <footer>
            &copy; 2024 Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
        </footer>
    </div>
</body>
</html>