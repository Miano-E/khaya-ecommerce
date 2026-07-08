<?php
require_once __DIR__ . "/includes/connection.php";
$page_title = "Login Page";
$custom_css = "./css/form.css";

include_once __DIR__ . "/includes/header.php";

if (!isset($_SESSION['previous_page']) && isset($_SERVER['HTTP_REFERER'])) {
    $_SESSION['previous_page'] = $_SERVER['HTTP_REFERER'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $myusername = mysqli_real_escape_string($connection, $_POST['username']);
    $mypassword = $_POST['password'];

    if (empty($myusername) || empty($mypassword)) {
        header("Location: login.php?error=All fields are required");
        exit();
    } else {
        $sql = "SELECT * FROM users WHERE username = ?";
        $stmt = mysqli_prepare($connection, $sql);
        mysqli_stmt_bind_param($stmt, "s", $myusername);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        if ($row && password_verify($mypassword, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];

            if (isset($_GET['return']) && $_GET['return'] === 'checkout') {
                header("Location: checkout.php?auto_submit=true");
                exit();
            } else {
            $redirect_target = $_SESSION['previous_page'] ?? 'shop.php';
            }
            
            echo "
                <script>
                    const guestCart = JSON.parse(localStorage.getItem('cart_guest')) || [];
                    const userKey = 'cart_' + '{$myusername}';
                    
                    if (guestCart.length > 0) {
                        // User had items as a guest. Sync them to the database instantly.
                        fetch('sync_cart.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ cart: guestCart, username: '{$myusername}' })
                        })
                        .then(res => res.json())
                        .then(data => {
                            // Move local items to their user file and remove the guest tracking file
                            localStorage.setItem(userKey, JSON.stringify(guestCart));
                            localStorage.removeItem('cart_guest');
                            
                            window.location.href = '" . $redirect_target . "';
                        })
                        .catch(() => {
                            window.location.href = '" . $redirect_target . "';
                        });
                    } else {
                        // Guest cart was empty. Just fetch whatever they previously saved on the server.
                        fetch('fetch_cart_details.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ username: '{$myusername}' })
                        })
                        .then(res => res.json())
                        .then(data => {
                            // Ensure data.cart is pulling the database column names perfectly
                            const minimalCart = (data.cart || []).map(item => ({
                                product_id: parseInt(item.product_id),
                                quantity: parseInt(item.quantity) // 
                            }));
                            localStorage.setItem(userKey, JSON.stringify(minimalCart));
                            window.location.href = '" . $redirect_target . "';
                        })
                        .catch(() => {
                            window.location.href = '" . $redirect_target . "';
                        });
                    }
                </script>";
            exit();
        } else {
            header("Location: login.php?error=Incorrect Username or Password");
            exit();
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<body>

    <div class="login_container">
        <form action="" method="post">
            <h2 class="text-center">Login Here</h2>

            <?php if (isset($_GET['error'])) { ?>
                <p class="error"><?php echo htmlspecialchars($_GET['error']); ?></p>
            <?php }?>

            <label for="username">Username</label>
            <input type="text" name="username" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="myInput" required>

            <div class="checkbox-remember-container">
                <input type="checkbox" id="showPassword" onclick="togglePassword()">
                <label for="showPassword">Show Password</label>
            </div>

            <button type="submit" name="login" class="submitbtn"><span class="btn-text">Login</span></button>
            <p class="check">Don't have an account? <a href="signup.php"><span class="acc">Register</span></a></p>
            <p class="demo">Demo Account: <strong>demo</strong> | <strong>Demo@123</strong></p>
        </form>
    </div>

    <?php include_once __DIR__ . '/includes/footer.php'; ?>

<script>
    function togglePassword() {
        var input = document.getElementById("myInput");
        input.type = (input.type === "password") ? "text" : "password";
    }
</script>
</body>
</html>