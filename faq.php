<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="faq.css">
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

    <!-- FAQ Section -->
    <section class="faq-container">
        <h1 class="faq-title">Frequently Asked Questions</h1>

        <?php
        // Define an array of FAQ items
        $faqs = [
            [
                "question" => "How do I rent a Baju Kurung?",
                "answer" => "To rent a Baju Kurung, simply browse through our collection, select your desired piece, choose the rental duration, and proceed to checkout. You will need to sign in to complete the rental process."
            ],
            [
                "question" => "What is the rental period for a Baju Kurung?",
                "answer" => "The rental period typically lasts from 3 days to 7 days. You can choose your preferred rental period during checkout."
            ],
            [
                "question" => "Can I purchase a Baju Kurung directly from your site?",
                "answer" => "At the moment, we only offer Baju Kurung for rental. However, if you’re interested in purchasing a piece, feel free to contact us, and we may have options available."
            ],
            [
                "question" => "How do I return the Baju Kurung after rental?",
                "answer" => "After your rental period ends, simply follow the return instructions provided in your confirmation email. You can return the Baju Kurung through the courier service we recommend."
            ],
            [
                "question" => "What happens if I damage the Baju Kurung during the rental period?",
                "answer" => "If the Baju Kurung is damaged during your rental, please notify us immediately. Depending on the extent of the damage, a fee may be charged to cover repairs or replacement costs."
            ],
        ];

        // Loop through the FAQ items and display them
        foreach ($faqs as $index => $faq) {
            echo '<div class="faq-item">';
            echo '<div class="faq-question" onclick="toggleAnswer(' . ($index + 1) . ')">' . htmlspecialchars($faq['question']) . '</div>';
            echo '<div class="faq-answer" id="answer-' . ($index + 1) . '">';
            echo '<p>' . htmlspecialchars($faq['answer']) . '</p>';
            echo '</div>';
            echo '</div>';
        }
        ?>
    </section>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>

    <script>
        // Function to toggle FAQ answers
        function toggleAnswer(id) {
            var answer = document.getElementById("answer-" + id);
            if (answer.style.display === "block") {
                answer.style.display = "none";
            } else {
                answer.style.display = "block";
            }
        }
    </script>
</body>
</html>
