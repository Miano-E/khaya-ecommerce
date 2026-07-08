<?php
$page_title = "View Cart Page";
$custom_css = "./css/cart.css";

include_once __DIR__ . "/includes/header.php";
?>

<body>
    <section class="cart-section">
        <div class="container">
            <a href="shop.php" class="return-cart-btn back-btn">
                <span class="btn-text">Continue Shopping</span>
            </a>
            <div id="cart-items-container">
            </div>
            <div class="cart-summary">
                <p>Total: <span id="cart-total">Ksh 0.00</span></p>
                <div class="cart-buttons">
                    <a href="checkout.php" class="cta-btn"><span class="btn-text">Checkout</span></a>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const username = '<?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ""; ?>';
            const getCartKey = (user) => `cart_${user || 'guest'}`;

            const cartItemsContainer = document.getElementById('cart-items-container');
            const cartTotal = document.getElementById('cart-total');

            let cart = JSON.parse(localStorage.getItem(getCartKey(username))) || [];
            
            let displayCart = [];

            function formatCurrency(amount) {
                return amount.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            // Rendering items to cart sidebar
            function renderCartUI() {
                cartItemsContainer.innerHTML = '';

                if (displayCart.length === 0) {
                    cartItemsContainer.innerHTML = '<p class="text-center empty-cart-msg">Your cart is empty.</p>';
                    cartTotal.textContent = 'Ksh 0.00';
                    return;
                }

                let totalAmount = 0;

                displayCart.forEach((item, index) => {
                    totalAmount += item.price * item.quantity;

                    const cartItem = document.createElement('div');
                    cartItem.className = 'cart-item';
                    cartItem.innerHTML = `
                        <img src="${item.image}" alt="Product Thumbnail" class="cart-item-img" loading="lazy">
                        <div class="item-details">
                            <span class="item-name">${item.product_name}</span>
                            <span class="item-price">Ksh ${formatCurrency(item.price)}</span>
                            <div class="item-quantity">
                                <button class="quantity-btn decrease-quantity" data-index="${index}">-</button>
                                <span class="quantity-display">${item.quantity}</span>
                                <button class="quantity-btn increase-quantity" data-index="${index}">+</button>
                            </div>
                        </div>
                        <button class="remove-item" data-index="${index}"><span class="btn-text">Delete</span></button>
                    `;
                    cartItemsContainer.appendChild(cartItem);
                });

                cartTotal.textContent = `Ksh ${formatCurrency(totalAmount)}`;
            }

            function loadCartDetailsFromServer() {
                if (cart.length === 0) {
                    displayCart = [];
                    renderCartUI();
                    return;
                }

                const payload = username ? { username } : { cart: cart };

                fetch('fetch_cart_details.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    displayCart = data.cart || [];
                    renderCartUI();
                })
                .catch(err => {
                    console.error('Error fetching cart details:', err);
                    cartItemsContainer.innerHTML = '<p class="text-center">Error loading cart items. Please refresh.</p>';
                });
            }

            function saveAndSyncCartChanges() {
                localStorage.setItem(getCartKey(username), JSON.stringify(cart));

                if (username) {
                    fetch('sync_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ cart, username })
                    })
                    .catch(err => console.error('Background sync failed:', err));
                }

                renderCartUI();
            }

            cartItemsContainer.addEventListener('click', (e) => {
                const button = e.target.closest('button');
                if (!button) return;

                const index = parseInt(button.dataset.index);
                const targetProduct = displayCart[index];

                if (!targetProduct) return;


                if (button.classList.contains('remove-item')) {

                    if (button.dataset.status === "pending") {
                        cart = cart.filter(item => item.product_id !== targetProduct.product_id);
                        displayCart.splice(index, 1);
                        saveAndSyncCartChanges();
                        
                    } else {
                        button.dataset.status = "pending";
                        button.dataset.originalText = button.innerHTML;
                        
                        button.innerHTML = "Are you sure?";
                        button.classList.add('confirm-state'); 

                        setTimeout(() => {
                            if (button.dataset.status === "pending") {
                                button.dataset.status = "";
                                button.innerHTML = button.dataset.originalText;
                                button.classList.remove('confirm-state'); 
                            }
                        }, 4000);
                    }
                }

                else if (button.classList.contains('increase-quantity')) {
                    const localItem = cart.find(item => item.product_id === targetProduct.product_id);
                    if (localItem) {
                        localItem.quantity++;
                        targetProduct.quantity++;
                        saveAndSyncCartChanges();
                    }
                } 
               else if (button.classList.contains('decrease-quantity')) {
                    const localItem = cart.find(item => item.product_id === targetProduct.product_id);
                    
                    if (localItem) {
                        if (localItem.quantity > 1) {
                            localItem.quantity--;
                            targetProduct.quantity--;
                            saveAndSyncCartChanges();
                        } else {
                            cart = cart.filter(item => item.product_id !== targetProduct.product_id);
                            displayCart.splice(index, 1);
                            saveAndSyncCartChanges();
                            
                        }
                    }
                }
            });

            loadCartDetailsFromServer();
        });
    </script>

    <?php include_once __DIR__ . '/includes/footer.php'; ?>
    
</body>
</html>