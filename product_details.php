<?php
require_once __DIR__ . "/includes/connection.php";
$fallback_url = $_SESSION['last_shop_url'] ?? 'shop.php';

$page_title = "Product Details";
$custom_css = "./css/s_product.css";

include_once __DIR__ . "/includes/header.php";

$name = '';
$description = '';
$alt_text = '';
$price = 0;
$category_id = 0;
$category_name = '';
$tags = '';
$related_products = [];
$error_msg = '';


// Check if id is set and is a number
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = $_GET['id'];

    // Fetch product details 
    $productStmt = $connection->prepare("
        SELECT p.name, p.description, p.alt_text, p.price, p.category_id, p.tags, c.name as category_name 
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?");

    $productStmt->bind_param("i", $product_id);
    $productStmt->execute();
    $productStmt->bind_result($name, $description, $alt_text, $price, $category_id, $tags, $category_name);
    $productStmt->fetch();
    $productStmt->close();

    // Fetch product images
    $imageStmt = $connection->prepare("SELECT image_path FROM products_images WHERE product_id = ?");
    $imageStmt->bind_param("i", $product_id);
    $imageStmt->execute();
    $imageStmt->bind_result($imagepath);
    $images = [];
    while ($imageStmt->fetch()) {
        $images[] = $imagepath;
    }
    $imageStmt->close();

    // String convertion to array for the related products section best match with tags
    $current_tags_array = explode(',', $tags);

    $like_conditions = [];
    $score_conditions = [];

    foreach($current_tags_array as $tag) {
        $tag = trim($tag);
        if(!empty($tag)) {
            $condition = "CONCAT(',', tags, ',') LIKE '%,$tag,%'";
            $like_conditions[] = $condition;
            $score_conditions[] = "IF($condition, 1, 0)";
        }
    } 

    if(!empty($like_conditions)) {
        $sql_condition = implode(' OR ', $like_conditions);
        $score_string = implode(' + ', $score_conditions);
        
        // Fetch related products from the same category in random order
        $relatedProductsStmt = $connection->prepare("
            SELECT p.id, p.name, p.price, p.tags, pi.image_path, ($score_string) AS relevance_score
            FROM products p 
            JOIN (
                SELECT product_id, MIN(image_path) AS image_path
                FROM products_images 
                GROUP BY product_id
                ) pi ON p.id = pi.product_id
            WHERE ($sql_condition) AND p.category_id = ? AND p.id != ? 
            ORDER BY relevance_score DESC
            LIMIT 4
        ");
            
        $relatedProductsStmt->bind_param("ii", $category_id, $product_id);
        $relatedProductsStmt->execute();
        $result = $relatedProductsStmt->get_result();

        if ($result->num_rows === 0) {
            echo $error_msg = "Error! No related products found!";
        } else {
            while ($row = $result->fetch_assoc()) {
                $related_products[] = $row;
            }
        }
        $relatedProductsStmt->close();
    }

} else {
    die("Product ID is missing or invalid.");
}

$connection->close();
?>


<body>

    <div class="container continue-shopping">
        <a href="<?php echo htmlspecialchars($fallback_url); ?>" 
            class="back-btn" 
            onclick="if(window.history.length > 1) { window.history.back(); return false; }">
            Go Back
        </a>
    </div>

    <section class="product-details-section">
        <div class="container">
            <div class="product-details row">
                <div class="product_img">
                    <?php if (!empty($images)): ?>
                        <img id="product-image" src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($alt_text); ?>" class="product__img" loading="eager" fetchpriority="high">
                    <?php endif; ?>
                </div>
                <div class="product-summary">
                    <p class="product-category"><?php echo htmlspecialchars($category_name); ?></p>
                    <h2 id="product-title" class="card-title product-name"><?php echo htmlspecialchars($name); ?></h2>
                    <p class="price" id="product-price">Ksh <?php echo number_format($price, 2); ?></p>
                    <div class="actions">
                        <div class="quantity-selector">
                            <button class="quantity-btn" id="decrement-btn">-</button>
                            <span id="quantity-display">1</span>
                            <button class="quantity-btn" id="increment-btn">+</button>
                        </div>
                        <button id="add-to-cart-button" data-id="<?php echo intval($_GET['id']); ?>">
                            <span class="btn-text">Add to Cart</span>
                        </button>                    
                    </div>
                    <div class="description">
                        <h2>
                            Description 
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" style="width: 0.80em; height: 0.80em; fill: #333; vertical-align: middle; margin-left: .5em;">
                                <path d="M0 64C0 46.3 14.3 32 32 32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32H32C14.3 96 0 81.7 0 64zm192 128c0-17.7 14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32H224c-17.7 0-32-14.3-32-32zm0 128c0-17.7 14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32H224c-17.7 0-32-14.3-32-32zM0 448c0-17.7 14.3-32 32-32H416c17.7 0 32 14.3 32 32s-14.3 32-32 32H32C14.3 480 0 465.7 0 448zM22.6 214.6c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0l64 64c12.5 12.5 12.5 32.8 0 45.3l-64 64c-12.5 12.5-32.8 12.5-45.3 0s-12.5-32.8 0-45.3L66.7 256 22.6 214.6z"/>
                            </svg>
                        </h2>
                        <p id="product-description"><?php echo htmlspecialchars($description); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="container">
            <h2 class="related-products-title text-center">Related Products</h2>
            <?php if ($error_msg): ?>
                <div class="alert <?php echo (strpos($error_msg, 'Error') !== false) ? 'alert-error' : 'alert-success'; ?>">
                    <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>
            <div class="related-products-grid">
                <?php foreach ($related_products as $related_product): ?>
                    <div class="card">
                        <a href="product_details.php?id=<?php echo htmlspecialchars($related_product['id']); ?>">
                            <img src="<?php echo htmlspecialchars($related_product['image_path']); ?>" alt="Related Product Image" class="related-product-img" loading="lazy">
                        </a>
                        <div class="card-content">
                            <p class="card-category"><?php echo htmlspecialchars($category_name); ?></p>
                            <h3 class="card-title"><?php echo htmlspecialchars($related_product['name']); ?></h3>
                            <p class="card-price">Ksh <?php echo number_format($related_product['price'], 2); ?></p>
                            <button class="add-to-cart-btn" data-id="<?php echo htmlspecialchars($related_product['id']); ?>">
                                <span class="btn-text">Add to Cart</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Hamburger menu functionality
            const hamburger = document.getElementById('hamburger');
            if(hamburger) {
                hamburger.addEventListener('click', function() {
                    document.getElementById('nav-menu').classList.add('open');
                });
            }

            const closeMenu = document.getElementById('close');
            if(closeMenu) {
                closeMenu.addEventListener('click', function() {
                    document.getElementById('nav-menu').classList.remove('open');
                });
            }

            const username = '<?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ""; ?>';

            function getCartKey(username) {
                return `cart_${username || 'guest'}`;
            }

            let cart = JSON.parse(localStorage.getItem(getCartKey(username))) || [];
            let totalAmount = cart.reduce((sum, product) => sum + product.price * product.quantity, 0);

            document.getElementById('cart-quantity').textContent = cart.reduce((sum, product) => sum + product.quantity, 0);

            function showNotification(message) {
                const notificationContainer = document.getElementById('notification-container');
                if(!notificationContainer) return;
                
                const notification = document.createElement('div');
                notification.className = 'notification show';
                notification.textContent = message;
                notificationContainer.appendChild(notification);

                setTimeout(() => {
                    notification.classList.remove('show');
                    notification.classList.add('hide');
                    setTimeout(() => notification.remove(), 500);
                }, 2000);
            }

            function addProductToCart(product_name, price, image, quantity = 1) {
                const existingProduct = cart.find(product => product.product_name === product_name);
                if (existingProduct) {
                    existingProduct.quantity += quantity;
                } else {
                    cart.push({
                        product_name,
                        price,
                        image,
                        quantity
                    });
                }
                totalAmount += price * quantity;
                document.getElementById('cart-quantity').textContent = parseInt(document.getElementById('cart-quantity').textContent) + quantity;
                localStorage.setItem(getCartKey(username), JSON.stringify(cart));

                if (username) {
                    fetch('update_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ cart, username })
                    })
                    .then(response => response.text())
                    .then(text => {
                        console.log('Cart updated in database:', JSON.parse(text));
                    }).catch(error => {
                        console.error('Error updating database cart:', error);
                    });
                }

                updateCartSidebar();
            }

            function updateCartSidebar() {
                const sidebarContent = document.getElementById('sidebar-content');
                const cartTotal = document.getElementById('sidebar-cart-total');
                if(!sidebarContent || !cartTotal) return;

                sidebarContent.innerHTML = '';
                cart.forEach(product => {
                    const productDiv = document.createElement('div');
                    productDiv.className = 'cart-item';
                    productDiv.innerHTML = `
                        <img src="${product.image}">
                        <div class="item-details">
                            <span class="item-name">${product.product_name}</span>
                            <span class="item-price">Ksh ${product.price}</span>
                            <span class="item-quantity">Quantity: ${product.quantity}</span>
                        </div>
                    `;
                    sidebarContent.appendChild(productDiv);
                });
                cartTotal.textContent = `Ksh ${totalAmount.toFixed(2)}`;
            }


            const cartIcon = document.getElementById('cart-icon');
            if(cartIcon) {
                cartIcon.addEventListener('click', () => {
                    document.getElementById('cart-sidebar').classList.add('open');
                });
            }

            const closeSidebar = document.getElementById('close-sidebar');
            if(closeSidebar) {
                closeSidebar.addEventListener('click', () => {
                    document.getElementById('cart-sidebar').classList.remove('open');
                });
            }

            // Quantity controls
            const quantityDisplay = document.getElementById('quantity-display');
            if (quantityDisplay) {
                let quantity = parseInt(quantityDisplay.textContent);

                document.getElementById('increment-btn').addEventListener('click', () => {
                    quantity += 1;
                    quantityDisplay.textContent = quantity;
                });

                document.getElementById('decrement-btn').addEventListener('click', () => {
                    if (quantity > 1) {
                        quantity -= 1;
                        quantityDisplay.textContent = quantity;
                    }
                });
            }

            updateCartSidebar();
        });
    </script>
    <?php include_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>