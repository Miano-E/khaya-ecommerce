<footer>
    2026 Khaya. All Rights Reserved. 
</footer>
<a href="https://edwinmiano.co.ke/index.html" class="back-to-portfolio"><span class="btn-text">Back to Portfolio</span></a>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Navigation / Sidebar controls
    const body = document.getElementById('body');
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobileNav');
    const navMenu = document.getElementById('nav-menu');
    const closeBtn = document.getElementById('close');
    const closeMobileBtn = document.getElementById('closeMobileNav');
    const cartIcon = document.getElementById('cart-icon');
    const closeSidebar = document.getElementById('close-sidebar');

    if (hamburger) {
        hamburger.addEventListener('click', () => {
            document.getElementById('mobileNav').classList.add('open');
        });
    }

    if (closeMobileBtn) {
        closeMobileBtn.addEventListener('click', () => {
            document.getElementById('mobileNav').classList.remove('open');
        });
    }
    
    if (cartIcon) {
        cartIcon.addEventListener('click', () => {
            document.getElementById('cart-sidebar').classList.add('open');
            updateCartSidebar();
        });
    }
    if (closeSidebar) {
        closeSidebar.addEventListener('click', () => {
            document.getElementById('cart-sidebar').classList.remove('open');
        });
    }

    const username = '<?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ""; ?>';
    const getCartKey = (user) => `cart_${user || 'guest'}`;
    let cart = JSON.parse(localStorage.getItem(getCartKey(username))) || [];

    // Match the counter attached to the cart icon
    function updateNavCounter() {
        const totalCount = cart.reduce((sum, item) => sum + parseInt(item.quantity || 0), 0);
        const counterElement = document.getElementById('cart-quantity');
        if (counterElement) {
            counterElement.textContent = totalCount;
        }
    }

    function showNotification(message) {
        const container = document.getElementById('notification-container');
        if (!container) return;
        const notification = document.createElement('div');
        notification.className = 'notification show';
        notification.textContent = message;
        container.appendChild(notification);

        setTimeout(() => {
            notification.classList.remove('show');
            notification.classList.add('hide');
            setTimeout(() => notification.remove(), 500);
        }, 3000);
    }

    // add products to cart
    function addProductToCart(productId, quantity = 1) {
        productId = parseInt(productId);
        if (isNaN(productId)) return;

        const existingItem = cart.find(item => item.product_id === productId);
        if (existingItem) {
            existingItem.quantity += quantity;
        } else {
            cart.push({ product_id: productId, quantity: quantity });
        }

        localStorage.setItem(getCartKey(username), JSON.stringify(cart));
        updateNavCounter();

        // if logged in, save cart items to database
        if (username) {
            fetch('sync_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart, username })
            })
            .catch(err => console.error('Database sync failure:', err));
        }

        updateCartSidebar();
    }

    function updateCartSidebar() {
        const sidebarContent = document.getElementById('sidebar-content');
        const sidebarTotal = document.getElementById('sidebar-cart-total');
        if (!sidebarContent || !sidebarTotal) return;

        if (cart.length === 0) {
            sidebarContent.innerHTML = '<p class="text-center empty-cart-msg" style="padding: 20px; color: #3c3c3c; font-size: 1.2rem;">Your cart is empty.</p>';
            sidebarTotal.textContent = 'Ksh 0.00';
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
            const items = data.cart || [];
            sidebarContent.innerHTML = '';
            let total = 0;

            items.forEach(item => {
                total += item.price * item.quantity;
                const row = document.createElement('div');
                row.className = 'cart-item';
                row.style = 'display: flex; gap: 10px; margin-bottom: 15px; align-items: center; border-bottom: 1px solid #6a7bca; padding-bottom: 10px;';
                row.innerHTML = `
                    <img src="${item.image}" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                    <div style="flex-grow: 1;">
                        <p style="margin: 0; font-weight: bold; font-size: 14px;">${item.product_name}</p>
                        <p style="margin: 0; font-size: 12px; color: #242424;">Ksh ${item.price.toLocaleString()} x ${item.quantity}</p>
                    </div>
                `;
                sidebarContent.appendChild(row);
            });

            sidebarTotal.textContent = `Ksh ${total.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        })
        .catch(err => {
            console.error('Sidebar error:', err);
            sidebarContent.innerHTML = '<p class="text-center" style="color: red; padding: 10px;">Error updating sidebar.</p>';
        });
    }

    // Display the name of the item added to cart when the add to cart button is clicked
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', (event) => {
            const btn = event.currentTarget;
            const productId = btn.dataset.id;
            
            const card = btn.closest('.card') || btn.closest('.product-card');
            const productName = card ? card.querySelector('.card-title').textContent.trim() : "Item";

            addProductToCart(productId, 1);
            showNotification(`${productName} added to cart`);
        });
    });

    // single product details
    const mainDetailsBtn = document.getElementById('add-to-cart-button');
    if (mainDetailsBtn) {
        mainDetailsBtn.addEventListener('click', (e) => {
            const productId = e.currentTarget.dataset.id;
            const productName = document.getElementById('product-title').textContent.trim();
            const quantityDisplay = document.getElementById('quantity-display');
            const quantity = quantityDisplay ? parseInt(quantityDisplay.textContent) : 1;

            addProductToCart(productId, quantity);
            showNotification(`${productName} added to cart`);
        });
    }

    // Single product quantity selector buttons
    const incrementBtn = document.getElementById('increment-btn');
    const decrementBtn = document.getElementById('decrement-btn');
    const quantityDisplay = document.getElementById('quantity-display');

    if (incrementBtn && decrementBtn && quantityDisplay) {
        let currentQty = parseInt(quantityDisplay.textContent);
        incrementBtn.addEventListener('click', () => {
            currentQty += 1;
            quantityDisplay.textContent = currentQty;
        });
        decrementBtn.addEventListener('click', () => {
            if (currentQty > 1) {
                currentQty -= 1;
                quantityDisplay.textContent = currentQty;
            }
        });
    }

    updateNavCounter();
    updateCartSidebar();
});
</script>