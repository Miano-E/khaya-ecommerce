<?php 
session_start();

// Determine the current page for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="./icons/online-shopping-96.png">
    <title><?php echo isset($page_title) ? "Khaya | $page_title" : "Khaya"; ?></title>  
    
    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="./css/nav.css">

    <?php if (isset($custom_css)): ?>
        <link rel="stylesheet" href="<?php echo $custom_css; ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400..700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
<header>
    <!-- Mobile Side Navigation -->
    <div id="mobileNav" class="mobile_side_nav">
        <a href="javascript:void(0)" id="closeMobileNav">
            <span class="close-icon">&times;</span>
        </a>
        <a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">Home</a>
        <a href="shop.php" class="<?php echo $current_page == 'shop.php' ? 'active' : ''; ?>">Shop</a>
        <a href="about.php" class="<?php echo $current_page == 'about.php' ? 'active' : ''; ?>">About</a>
        <a href="contact.php" class="<?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">Contact</a>
        <?php if (isset($_SESSION['username'])) { ?>
        <a href="logout.php" class="<?php echo $current_page == 'logout.php' ? 'active' : ''; ?>">Logout</a>
        <?php } else { ?>
        <a href="login.php" class="<?php echo $current_page == 'login.php' ? 'active' : ''; ?>">Login</a>
        <?php } ?>
    </div>

     <div class="container flex">
        <div class="mobile-nav-controls">
            <span class="menu_icon" id="hamburger">&#9776;</span>
        </div>
        <a href="index.php" class="logo"><span class="brand-logo">K</span>haya</a>

        <nav class="navbar" id="nav-menu">
            <div class="close" id="close">&times;</div>
            <ul class="nav_links nav_links--primary">
                <li class="nav_item"><a href="index.php" class="nav_link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                <li class="nav_item"><a href="shop.php" class="nav_link <?php echo $current_page == 'shop.php' ? 'active' : ''; ?>">Shop</a></li>
                <li class="nav_item"><a href="about.php" class="nav_link <?php echo $current_page == 'about.php' ? 'active' : ''; ?>">About</a></li>
                <li class="nav_item"><a href="contact.php" class="nav_link <?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                <?php if (isset($_SESSION['username'])) { ?>
                <li class="nav_item">
                    <a href="logout.php" class="nav_link nav__link_logout <?php echo $current_page == 'logout.php' ? 'active' : ''; ?>">Logout</a>
                </li>
                <?php } else { ?>
                <li class="nav_item">
                    <a href="login.php" class="nav_link nav__link_login <?php echo $current_page == 'login.php' ? 'active' : ''; ?>">Login</a>
                </li>
                <?php } ?>
            </ul>
        </nav>
        
        <div class="cart-container">
            <a href="#" class="cart-icon disable-cart-icon" id="cart-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" style="width: 1.5em; fill: #000; vertical-align: middle;">
                    <path d="M24 48C10.7 48 0 58.7 0 72C0 85.3 10.7 96 24 96L69.3 96C73.2 96 76.5 98.8 77.2 102.6L129.3 388.9C135.5 423.1 165.3 448 200.1 448L456 448C469.3 448 480 437.3 480 424C480 410.7 469.3 400 456 400L200.1 400C188.5 400 178.6 391.7 176.5 380.3L171.4 352L475 352C505.8 352 532.2 330.1 537.9 299.8L568.9 133.9C572.6 114.2 557.5 96 537.4 96L124.7 96L124.3 94C119.5 67.4 96.3 48 69.2 48L24 48zM208 576C234.5 576 256 554.5 256 528C256 501.5 234.5 480 208 480C181.5 480 160 501.5 160 528C160 554.5 181.5 576 208 576zM432 576C458.5 576 480 554.5 480 528C480 501.5 458.5 480 432 480C405.5 480 384 501.5 384 528C384 554.5 405.5 576 432 576z"/>
                </svg>                
                <span class="cart-quantity" id="cart-quantity">0</span>
            </a>
        </div>
    </div>
</header>

<!-- Notification container -->
<div id="notification-container"></div>

<div id="cart-sidebar">
    <div class="sidebar-header">
        <span class="close-sidebar" id="close-sidebar">&times;</span>
        <h3 class="text-center cart-title">Your Cart Items</h3>
    </div>
    <div class="sidebar-content" id="sidebar-content">
    </div>
    <div class="sidebar-footer">
        <p>Total: <span id="sidebar-cart-total">Ksh 0</span></p>
        <div class="btns">
            <a href="view_cart.php" class="sidebar-cta-btn"><span class="btn-text">View Cart</span></a>
            <a href="checkout.php" class="sidebar-cta-btn"><span class="btn-text">Checkout</span></a>
        </div>
    </div>
</div> 

