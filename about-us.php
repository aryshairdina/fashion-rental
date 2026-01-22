<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Rentique</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="about-us.css">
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
            <button class="btn-signout" onclick="location.href='my-account.php'">
                <img src="images/account-icon.png" alt="Sign Out">
            </button>
            <button class="btn-signout" onclick="location.href='sign-out.php'">
                <img src="images/signout-icon.png" alt="Sign Out">
            </button>
        </div>
    </header>

    <!-- About Us Section -->
    <section class="about-container">
        <h1 class="about-title">About Us</h1>
        <p class="about-content">
            At Rentique, we bring together tradition and modernity with our curated collection of baju kurung rentals. Whether it's for a special occasion or daily wear, we offer a seamless and affordable experience, allowing you to wear the perfect baju kurung without the commitment of ownership.
        </p>

        <!-- Mission Section -->
        <div class="mission-section">
            <h2 class="mission-title">Our Mission</h2>
            <p class="mission-content">
                Our mission is to provide high-quality, traditional, and modern baju kurung rentals to those looking for style, elegance, and convenience. We aim to make fashion accessible for every occasion and to empower our customers to express their unique style effortlessly.
            </p>
        </div>

        <!-- Team Section -->
        <div class="team-section">
            <h2 class="team-title">Meet Our Team</h2>
            <div class="team-container">
                <?php
                $team_members = [
                    ['image' => 'images/team-member1.png', 'name' => 'NUR AINAA ATHIRAH', 'role' => 'Founder & CEO'],
                    ['image' => 'images/team-member2.png', 'name' => 'NOR SALWA FITRIAH', 'role' => 'Creative Director'],
                    ['image' => 'images/team-member3.png', 'name' => 'NUR ELIEZA BALQIS', 'role' => 'Operations Manager'],
                    ['image' => 'images/team-member4.png', 'name' => 'NUR ARYSNA IRDINA', 'role' => 'Marketing Strategist'],
                    ['image' => 'images/team-member5.png', 'name' => 'NOORSYAFIKA ILYANA', 'role' => 'Customer Relations Lead'],
                ];
                foreach ($team_members as $member) {
                    echo "<div class=\"team-member\">
                            <img src=\"{$member['image']}\" alt=\"{$member['name']}\">
                            <h3>{$member['name']}</h3>
                            <p>{$member['role']}</p>
                          </div>";
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        &copy; <?php echo date('Y'); ?> Rentique. All Rights Reserved. | <a href="#">Privacy Policy</a>
    </footer>
</body>
</html>
