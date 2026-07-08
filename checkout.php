<?php
$page_title = "Checkout Page";
$custom_css = "./css/check.css";

include_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/load_env.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    date_default_timezone_set('Africa/Nairobi');

    // M-PESA API Credentials
    $consumerKey    = $_ENV['CONSUMER_KEY'];
    $consumerSecret = $_ENV['CONSUMER_SECRET'];
    $BusinessShortCode = $_ENV['BUSINESS_SHORT_CODE'];
    $Passkey        = $_ENV['PASS_KEY'];
    
    // Process input data
    $rawPhone = preg_replace('/[^0-9]/', '', $_POST['phone']);
    $phoneLength = strlen($rawPhone);

    if ($phoneLength < 9 || $phoneLength > 12) {
        $_SESSION['user_message'] = "Error! Please enter a valid phone number.";
        header("Location: checkout.php");
        exit();
    }

    if (substr($rawPhone, 0, 1) === '0') {
        $PartyA = '254' . substr($rawPhone, 1);
    } elseif (substr($rawPhone, 0, 3) === '254') {
        $PartyA = $rawPhone;
    } else {
        $PartyA = '254' . $rawPhone;
    }

    $ProcessedAmount = str_replace(',', '', $_POST['amount']);
    $Amount = 1;
    $AccountReference = 'Khaya Ecommerce';
    $TransactionDesc  = 'Sandbox Test, The actual Amount: Ksh '.$ProcessedAmount;
    
    $Timestamp = date('YmdHis');
    $Password  = base64_encode($BusinessShortCode . $Passkey . $Timestamp);

    // Endpoints
    $access_token_url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $initiate_url     = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
    $CallBackURL      = 'https://361e-41-209-60-94.ngrok-free.app/callback_url.php';

    // Access Token
    $headers = ['Content-Type: application/json; charset=utf8'];
    $ch = curl_init($access_token_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
    
    $token_response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($token_response);
    
    if (!isset($token_data->access_token)) {
        $_SESSION['user_message'] = "Error! Failed to authenticate with payment gateway.";
        header("Location: checkout.php");
        exit();
    }
    
    $access_token = $token_data->access_token;

    // Initiate STK push request
    $stkheader = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token
    ];

    $curl_post_data = [
        'BusinessShortCode' => $BusinessShortCode,
        'Password'          => $Password,
        'Timestamp'         => $Timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => $Amount,
        'PartyA'            => $PartyA,
        'PartyB'            => $BusinessShortCode,
        'PhoneNumber'       => $PartyA,
        'CallBackURL'       => $CallBackURL,
        'AccountReference'  => $AccountReference,
        'TransactionDesc'   => $TransactionDesc
    ];

    $ch = curl_init($initiate_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $stkheader);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($curl_post_data));
    
    $stk_response = curl_exec($ch);
    curl_close($ch);

    $response = json_decode($stk_response, true);

    if (isset($response['ResponseCode']) && $response['ResponseCode'] == "0") {
        $_SESSION['user_message'] = "Success! Your payment request was accepted. Please check your phone for the M-PESA prompt.";
    } else {
        $_SESSION['user_message'] = "Error! There was a problem with your payment request. Please try again.";
    }

    header("Location: checkout.php");
    exit();
}


if (isset($_SESSION['mpesa_result'])) {
    $mpesa_result = $_SESSION['mpesa_result'];
    $user_message = ($mpesa_result['ResultCode'] != 0) 
        ? "Transaction failed or was canceled. " . htmlspecialchars($mpesa_result['ResultDesc']) 
        : "";
    unset($_SESSION['mpesa_result']);
} elseif (isset($_SESSION['user_message'])) {
    $user_message = $_SESSION['user_message'];
    unset($_SESSION['user_message']);
} else {
    $user_message = "";
}

$username = $_SESSION['username'] ?? '';
?>


<body>
    <section>
        <div class="container">
            <a href="view_cart.php" class="return-cart-btn back-btn">
                <span class="btn-text">Return to Cart</span>
            </a>
            <div class="checkout-split">
                <div class="order-summary" id="order-summary">
                    <h3 class="order-title">Order Summary</h3>
                    
                    <!-- Order summary will be populated here by JavaScript -->
                </div>
                <div class="payment-section">
                    <h3 class="text-center form-title">Payment</h3>
                    <?php if ($user_message): ?>
                        <div class="alert <?php echo (strpos($user_message, 'Success') !== false) ? 'alert-success' : 'alert-error'; ?>">
                            <?php echo $user_message; ?>
                        </div>
                    <?php endif; ?>

                    <form action="checkout.php" method="POST" id="checkoutForm">
                        <label for="amount">Amount</label>
                        <input type="text" id="amount" name="amount" readonly>

                        <label for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            placeholder="0712345678" 
                            pattern="^(07|01|2547|2541|\+2547|\+2541|7|1)[0-9]{8}$"
                            title="Please enter a valid Safaricom/Airtel/Telkom number"
                            required>

                        <small>Enter the remaining 9 digits (e.g., 712345678 or 112345678)</small>
                        <button type="submit" class="cta-btn btn-success" name="submit" value="submit"> <span class="btn-text">Checkout</span></button>
                    </form>
                </div>
            </div>
        </div>
    </section>


    <?php include_once __DIR__ . "/includes/footer.php"; ?>

    <script>
document.addEventListener('DOMContentLoaded', () => {
    const username = '<?php echo $username; ?>';

    function getCartKey(username) {
        return `cart_${username || 'guest'}`;
    }

    const cart = JSON.parse(localStorage.getItem(getCartKey(username))) || [];
    const orderSummaryContainer = document.getElementById('order-summary');
    const amountInput = document.getElementById('amount');
    const checkoutForm = document.getElementById('checkoutForm');

    // Handle loading state on Form Submit
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            const btnText = submitBtn.querySelector('.btn-text');
            
            // Disable button to prevent double submissions
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
            submitBtn.style.cursor = 'not-allowed';
            
            // Show subtle loading state
            if (btnText) {
                btnText.textContent = 'Processing...';
            } else {
                submitBtn.textContent = 'Processing...';
            }
        });
    }

    function loadCheckoutDetails() {
        if (cart.length === 0) {
            orderSummaryContainer.innerHTML = '<p class="text-center" style="padding: 20px;">Your cart is empty. Please add items before checking out.</p>';
            amountInput.value = 0;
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
            
            const titleHeader = orderSummaryContainer.querySelector('.order-title');
            orderSummaryContainer.innerHTML = '';
            if (titleHeader) orderSummaryContainer.appendChild(titleHeader);

            const scrollWrapper = document.createElement('div');
            scrollWrapper.classList.add('order-items-scroll');

            let totalAmount = 0;

            items.forEach((item, index) => {
                totalAmount += item.price * item.quantity;

                const itemElement = document.createElement('div');
                itemElement.classList.add('order-item');
                if (index < items.length - 1) {
                    itemElement.classList.add('border-bottom');
                }
                itemElement.innerHTML = `
                    <img src="${item.image}" alt="Product Thumbnail" loading="lazy">
                    <div>
                        <p>${item.product_name}</p>
                        <p>Ksh ${item.price.toLocaleString(undefined, {minimumFractionDigits: 2})} x ${item.quantity}</p>
                    </div>
                `;
                scrollWrapper.appendChild(itemElement);
            });

            orderSummaryContainer.appendChild(scrollWrapper);

            const rawTotal = Math.floor(totalAmount);
            const totalDisplay = document.createElement('div');
            totalDisplay.classList.add('total');
            totalDisplay.innerHTML = `Total: Ksh ${rawTotal.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
            orderSummaryContainer.appendChild(totalDisplay);

            amountInput.value = rawTotal.toLocaleString('en-US');
        })
        .catch(err => {
            console.error('Checkout validation step failed:', err);
            orderSummaryContainer.innerHTML = '<p class="text-center" style="color: red;">Error processing your checkout selection. Please reload.</p>';
        });
    }

    const alert = document.querySelector('.alert');
    if (alert) {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.style.display = 'none', 500);
        }, 5500);
    }

    loadCheckoutDetails();
});
</script>

</body>
</html>