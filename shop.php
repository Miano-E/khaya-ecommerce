<?php
$page_title = "Shop Page";

include_once __DIR__ . "/includes/header.php";
$current_url = $_SERVER['REQUEST_URI'];
$_SESSION['last_shop_url'] = $current_url;

require_once __DIR__ . "/includes/connection.php";

// Function to fetch products with pagination and category filtering
function fetch_products(mysqli $connection, $category_id = null, $limit = 10, $offset = 0) {

    $query = "SELECT p.id, p.name, p.alt_text, p.price, p.category_id, pi.image_path, c.name as category,
                     ROW_NUMBER() OVER (PARTITION BY p.category_id ORDER BY p.id DESC) as category_rank
              FROM products p
              LEFT JOIN (
                  SELECT product_id, MIN(image_path) AS image_path
                  FROM products_images
                  GROUP BY product_id
              ) pi ON p.id = pi.product_id
              JOIN categories c ON p.category_id = c.id
              WHERE p.is_featured = 0 AND p.is_new_arrival = 0";

    // Add category filter if a specific one is selected
    if ($category_id) {
        $query .= " AND category_id = ?";
        $query .= " ORDER BY p.id DESC";  
    } else {
        $query .= " ORDER BY category_rank ASC, p.category_id ASC";
    }

    $query .= " LIMIT ? OFFSET ?";
    $fetchProductStmt = $connection->prepare($query);

    if ($category_id) {
        $fetchProductStmt->bind_param("iii", $category_id, $limit, $offset);
    } else {
        $fetchProductStmt->bind_param("ii", $limit, $offset);
    }

    $fetchProductStmt->execute();
    $result = $fetchProductStmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);

}

// Function to get total product count
function get_total_products(mysqli $connection, $category_id = null) {
    $queryTotal = "SELECT COUNT(*) as total FROM products
                    WHERE is_featured = 0 AND is_new_arrival = 0";

    if ($category_id) {
        $queryTotal .= " AND category_id = ?";
        $totalProductStmt = $connection->prepare($queryTotal);
        $totalProductStmt->bind_param("i", $category_id);
    } else {
        $totalProductStmt = $connection->prepare($queryTotal);
    }

    $totalProductStmt->execute();
    $result = $totalProductStmt->get_result();
    return $result->fetch_assoc()['total'];
}


// Get current page and category filter from request
$category_id = isset($_GET['category']) && $_GET['category'] !== 'all' ? intval($_GET['category']) : null; //Condition ? Value if true : Value if false

$productsPerPage = 10;
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $productsPerPage;


// Fetch products for current page
$products = fetch_products($connection, $category_id, $productsPerPage, $offset);

// Get total number of products for pagination
$totalProducts = get_total_products($connection, $category_id);
$totalPages = ceil($totalProducts / $productsPerPage);

?>

    <section class="products-section">

        <div class="container">
            <div class="filter-section">

                <label for="category-filter" class="filter-label">Filter By</label>

                <select name="category" id="category-filter" onchange="filterByCategory()">

                    <option value="all" <?php echo is_null($category_id) ? 'selected' : ''; ?>>All Products</option>

                    <option value="1" <?php echo $category_id == 1 ? 'selected' : ''; ?>>Furniture</option>

                    <option value="2" <?php echo $category_id == 2 ? 'selected' : ''; ?>>Lighting</option>

                    <option value="3" <?php echo $category_id == 3 ? 'selected' : ''; ?>>Watches</option>

                </select>

            </div>
            <div class="product-grid" id="product-grid">

                <?php foreach ($products as $index => $product): ?>
                    <?php
                    $loadingStrategy = ($index < 10) ? 'eager' : 'lazy';
                    $fetchPriority = ($index < 10) ? 'fetchpriority="high"' : '';
                    ?>
                    <div class="card" data-category="<?php echo htmlspecialchars($product['category']); ?>">

                        <a href="product_details.php?id=<?php echo htmlspecialchars($product['id']); ?>">
                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['alt_text']); ?>" class="card-image" loading="<?php echo $loadingStrategy; ?>" <?php echo $fetchPriority; ?>>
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

         <div class="pagination">

            <?php if ($currentPage > 1): ?>
                <a href="shop.php?page=<?php echo $currentPage - 1; ?>&category=<?php echo isset($category_id) ? $category_id : 'all'; ?>" class="pagination-arrow">&laquo; Previous</a>
            <?php endif; ?>



            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="shop.php?page=<?php echo $i; ?>&category=<?php echo isset($category_id) ? $category_id : 'all'; ?>" class="pagination-link <?php echo ($i == $currentPage) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>



            <?php if ($currentPage < $totalPages): ?>
                <a href="shop.php?page=<?php echo $currentPage + 1; ?>&category=<?php echo isset($category_id) ? $category_id : 'all'; ?>" class="pagination-arrow">Next &raquo;</a>
            <?php endif; ?>

        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>
    
    <script>
         document.getElementById('category-filter').addEventListener('change', function() {

            const selectedCategory = this.value;

            window.location.href = `shop.php?category=${selectedCategory}`;

        });
    </script>

</body>
</html>
