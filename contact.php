<?php
require_once __DIR__ . "/includes/connection.php";

$page_title = "Contact Page";
$custom_css = "./css/contact.css";

include_once __DIR__ . "/includes/header.php";

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    //Fields validatation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {

        // Prepare the SQL query to insert data into the database
        $sql = "INSERT INTO contact_submissions (name, email, subject, message) VALUES (?, ?, ?, ?)";

        if ($stmt = mysqli_prepare($connection, $sql)) {

            mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);

            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Your message has been sent successfully!";
            } else {
                $error_message = "Error: Could not submit your message.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Error: Could not prepare the SQL statement.";
        }
    }

    mysqli_close($connection);
}
?>

<body>
 <section class="hero-container">
        <img src="./images/contact-channels.webp" 
            alt="Email, Phone and address icons" 
            class="hero-bg-img"
            fetchpriority="high">
            
        <div class="hero-overlay"></div>
        
        <div class="container content">
            <div class="contact-row">
                <div class="contact-details">
                    <h2 class="contact-title">Contact Us</h2>
                    <ul>
                        <li>Email: khaya@gmail.com</li>
                        <li>Phone: 012345678</li>
                        <li>Address: abc street,</li>
                    </ul>
                </div>
            

                <div class="form">
                    <form action="" method="POST">

                        <?php if (!empty($error_message)): ?>
                            <div class="message error" id="user-message"><?php echo $error_message; ?></div>
                        <?php elseif (!empty($success_message)): ?>
                            <div class="message success" id="user-message"><?php echo $success_message; ?></div>
                        <?php endif; ?>

                        <div class="row-group">
                            <div class="group-text">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name">
                            </div>
                            <div class="group-text">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email">
                            </div>
                        </div>
                        <label for="subject">Subject</label>
                        <select id="subject" name="subject">
                            <option value="" disabled selected>Select a subject</option>
                            <option value="Order Issue">Order Issue</option>
                            <option value="Product Inquiry">Product Inquiry</option>
                            <option value="Shipping Info">Shipping Info</option>
                            <option value="General Inquiry">General Inquiry</option>
                        </select>
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="3"></textarea>
                        <button type="submit" class="submit-btn"><span class="btn-text">Send Message</span></button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php include_once __DIR__  . "/includes/footer.php"; ?>

    <script>

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('hamburger').addEventListener('click', function() {
                document.getElementById('nav-menu').classList.add('open');
            });

            document.getElementById('close').addEventListener('click', function() {
                document.getElementById('nav-menu').classList.remove('open');
            });

            const username = '<?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ""; ?>';

            function getCartKey(username) {
                return `cart_${username || 'guest'}`;
            }

            let cart = JSON.parse(localStorage.getItem(getCartKey(username))) || [];
            document.getElementById('cart-quantity').textContent = cart.reduce((sum, product) => sum + product.quantity, 0);

            const userMessage = document.getElementById('user-message');

            if (userMessage) {
                setTimeout(() => {
                    userMessage.style.transition = 'opacity 0.5s ease';
                    userMessage.style.opacity = '0';
        
                    setTimeout(() => {

                        userMessage.style.display = 'none';

                    }, 500);

                }, 4000);
            }
        });

    </script>

</body>
</html>