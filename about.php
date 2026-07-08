<?php
$page_title = "About Page";
$custom_css = "./css/about.css";

include_once __DIR__ . "/includes/header.php";
?>

<body>

        <div class="container">
            <div class="about-row">
                <div class="primary-content">
                    <p class="about-description">
                        The name Khaya is derived from the Nguni languages of Southern Africa,
                        particularly isiXhosa and isiZulu, where it translates directly to
                        "home". It symbolizes a profound sense of belonging, comfort, and
                        familiar warmth<b>.</b> At Khaya, we have channeled this essence into a curated
                        selection of quality <a href="shop.php?category=1">furniture</a>, ambient <a href="shop.php?category=2">lighting</a>, and <a href="shop.php?category=3">watches</a>; bringing
                        together the visual elements and moments that make a house truly feel
                        like home<b>.</b>
                    </p>
                </div>

                <div class="about-sidebar">
                    <h2 class="sidebar-title">Key features</h2>
                    <div class="wrap">
                        <h4 class="subtitle">Product Discovery</h4>
                       <ul>
                            <li><p>A dedicated single product details page with a section for related products<b>.</b></p></li>
                       </ul>
                    </div>
                    <div class="wrap">
                        <h4 class="subtitle">Cart Management</h4>
                        <ul>
                            <li>
                                <p>A responsive cart sidebar and a dedicated cart page handling continuous quantity adjustments and deletions<b>.</b></p>
                            </li>
                        </ul>
                    </div>
                    <div class="wrap">
                        <h4 class="subtitle">Checkout &amp; Login</h4>
                        <ul>
                            <li>
                            <p>A simulated checkout experience that triggers a live M-Pesa STK Push to the user's phone, and a secure login system for onboarding users<b>.</b></p>
                        </li>
                        </ul>
                
                    </div>
                </div>
            </div>
    </div>
        
    <?php include_once __DIR__ . "/includes/footer.php"; ?>

</body>
</html>