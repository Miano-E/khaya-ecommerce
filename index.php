<?php
require_once __DIR__ . "/includes/connection.php";

$page_title = "Home Page";
include_once __DIR__ . "/includes/header.php";

$products = [];

// Function to fetch featured products
function fetch_featured_products(mysqli $connection, $category_name = null) {

    $query = "SELECT p.id, p.name, p.alt_text, p.price, p.category_id, pi.image_path, c.name as category,
                     ROW_NUMBER() OVER (PARTITION BY p.category_id ORDER BY p.id DESC) as category_rank
              FROM products p
              LEFT JOIN (
                  SELECT product_id, MIN(image_path) AS image_path
                  FROM products_images
                  GROUP BY product_id
              ) pi ON p.id = pi.product_id
              JOIN categories c ON p.category_id = c.id
              WHERE p.is_featured = 1 AND p.is_new_arrival = 0";

    // Add category filter if a specific one is selected
    if ($category_name) {
        $query .= " AND c.name = ?";
    } else {
        $query .= " ORDER BY category_rank ASC, p.category_id ASC";
    }

    $featuredProductStmt = $connection->prepare($query);

    $featuredProductStmt->execute();
    $result = $featuredProductStmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);

}

function fetch_new_arrival(mysqli $connection) {
$query = "SELECT p.id, p.name, p.description, p.alt_text, p.price, p.category_id, pi.image_path, c.name as category
              FROM products p
              LEFT JOIN (
                  SELECT product_id, MIN(image_path) AS image_path
                  FROM products_images
                  GROUP BY product_id
              ) pi ON p.id = pi.product_id
              JOIN categories c ON p.category_id = c.id
              WHERE p.is_featured = 0 AND p.is_new_arrival = 1 
              LIMIT 1";
    $newArrivalProductStmt = $connection->prepare($query);

    $newArrivalProductStmt->execute();
    $result = $newArrivalProductStmt->get_result();
    return $result->fetch_assoc();

}

$products = fetch_featured_products($connection);
$new_arrival = fetch_new_arrival($connection);


?>
    <section class="hero-container">
        <img src="./images/vintage-armchair-next-to-a-wooden-table.webp" 
            alt="A cozy vintage armchair next to a wooden table with a potted plant in a minimalist room" 
            class="hero-bg-img"
            fetchpriority="high">
            
        <div class="hero-overlay"></div>
        
        <div class="container content">
            <h1 class="hero-title">For the moments that require nothing but your presence</h1>
            <a href="shop.php" class="cta-btn">Start Shopping</a>
        </div>
    </section>

    <section>
        <div class="container">
            <h2 class="category-header text-center">Our Collections</h2>
            <div class="category-product-grid">
                
            <div class="card">
                    <a href="shop.php?category=1"><img src="./images/luxurious-vintage-leather-sofa.webp" alt="Luxurious vintage leather sofa with tufted upholstery and ornate frame, ideal for classic interiors." class="card-image">
                        <div class="category-card-content">
                            <h2 class="category-name">Furniture</h2>
                        </div>
                    </a>
                </div>
                

                <div class="card">
                    <a href="shop.php?category=2"><img src="./images/clear-incandescent-bulb-01.webp" alt="A classic clear incandescent bulb, encapsulating energy and innovation concepts." class="card-image">
                        <div class="category-card-content">
                            <h2 class="category-name">Lighting</h2>
                        </div>
                    </a>
                </div>

                <div class="card">
                    <a href="shop.php?category=3"><img src="./images/pink-and-white-silver-luxury-watches-for-women.webp" alt="Watch" class="card-image">
                        <div class="category-card-content">
                            <h2 class="category-name">Watches</h2>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>


    <section>
        <div class="container">
            <div class="featured-products">
                <h2 class="featured-products-title">Featured Products</h2>
                <a href="shop.php"><button class="see-more-btn"><span class="btn-text">See More</span></button></a>
            </div>

            <div class="product-grid" id="product-grid">

                <?php foreach ($products as $index => $product): ?>
                
                    <div class="card" data-category="<?php echo htmlspecialchars($product['category']); ?>">

                        <a href="product_details.php?id=<?php echo htmlspecialchars($product['id']); ?>">
                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['alt_text']); ?>" class="card-image" loading="lazy">
                        </a>

                        <div class="card-content">

                            <a href="shop.php?category=<?php echo htmlspecialchars($product['category_id']); ?>">
                                <h4 class="card-category"><?php echo htmlspecialchars($product['category']); ?></h4>
                            </a>

                            <a href="product_details.php?id=<?php echo htmlspecialchars($product['id']); ?>">
                                <h2 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h2>
                            </a>

                            <p class="card-price">Ksh <?php echo number_format($product['price'], 2); ?></p>

                            <button class="add-to-cart-btn" data-id="<?php echo htmlspecialchars($product['id']); ?>">
                                <span class="btn-text">Add to Cart</span>
                            </button>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>
        </div>
    </section>

    <section class="new-arrivals">
        <div class="container">
            <h2 class="new-arrivals-title text-center">New Arrival</h2>
            <div class="new-arrival-container">
                <?php if ($new_arrival): ?>
                <div class="left-col">
                    <a href="shop.php?category=<?php echo urlencode($new_arrival['category']); ?>" class="category-link">
                    `   <h4 class="new-arrival-category">
                            <?php echo htmlspecialchars($new_arrival['category']); ?>
                        </h4>
                    </a>
                    
                    <a href="product_details.php?id=<?php echo htmlspecialchars($new_arrival['id']); ?>" class="product-title-link">
                        <h3 class="new-arrival-product-name"><?php echo htmlspecialchars($new_arrival['name']); ?></h3>
                    </a>

                    <p class="new-arrival-price">Ksh <?php echo number_format($new_arrival['price'], 2); ?></p>
                    
                    <p class="new-arrival-description">
                        <?php echo htmlspecialchars($new_arrival['description']); ?>
                    </p>
                                        
                    <button class="new-arrival-cta-btn" 
                            onclick="window.location.href='product_details.php?id=<?php echo htmlspecialchars($new_arrival['id']); ?>'" 
                            data-id="<?php echo htmlspecialchars($new_arrival['id']); ?>">
                        <span class="btn-text">Shop Now</span>
                    </button>
                </div>
                
                <div class="right-col">
                    <img src="<?php echo htmlspecialchars($new_arrival['image_path']); ?>" 
                        alt="<?php echo htmlspecialchars($new_arrival['alt_text']); ?>" 
                        class="new-arrival-image" 
                        id="new-arrival-img" 
                        loading="lazy">
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php include_once __DIR__ . "/includes/footer.php"; ?>

    <script>
        const imgAlt = document.getElementById("new-arrival-img").addEventListener('click', () => {
            if(imgAlt) {
                console.log("hovering ");
                }
            });
        
    </script>


