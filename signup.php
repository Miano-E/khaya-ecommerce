<?php
require_once __DIR__ . "/includes/connection.php"; 
$page_title = "Signup Page";
$custom_css = "./css/form.css";

include_once __DIR__ . "/includes/header.php";

if (!isset($_SESSION['previous_page']) && isset($_SERVER['HTTP_REFERER'])) {
    $_SESSION['previous_page'] = $_SERVER['HTTP_REFERER'];
}

$username = "";
$email = "";
$password = "";
$confirmPassword = "";
$account_creation_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    $errors = array();

    // Validation of the input fields
    if($username == "") {
        $errors['username'] = "Username field required";
    } else if(strlen($username) < 3) {
        $errors['username'] = "Username should be at least 3 characters";
    } else if(!empty($username)) {
        $stmt = $connection->prepare("SELECT username FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows > 0) {
            $errors['username'] = "Username already exists";
        }
        $stmt->close();
    }

    if($email == "") {
        $errors['email'] = "Email field required";
    } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Input a valid email";
    } else if(!empty($email)) {
        $stmt = $connection->prepare("SELECT email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if($stmt->num_rows > 0) {
            $errors['email'] = "Email already exists";
        }
        $stmt->close();
    }

    if($password == "") {
        $errors['password'] = "Password field required";
    } else if(strlen($password) < 4) {
        $errors['password'] = "Password must be at least 4 characters";
    } else if(!preg_match("#[A-Z]+#", $password)) {
        $errors['password'] = "Uppercase characters required";
    } else if(!preg_match("#[0-9]#", $password)) {
        $errors['password'] = "Please include numbers";
    }

    if($confirmPassword == "") {
        $errors['confirmPassword'] = "Confirm field password";
    } else if($confirmPassword != $password) {
        $errors['confirmPassword'] = "Password Mismatch!";
    }

    // If there are no errors, insert the user into the database
    if(empty($errors)) {
        $encpass = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $connection->prepare("INSERT INTO users(username, email, password, role) VALUES (?, ?, ?, 'customer')");
        $stmt->bind_param("sss", $username, $email, $encpass);

        if($stmt->execute()) {
            $username = "";
            $email = "";
            $password = "";
            $confirmPassword = "";

            $account_creation_message = "Success! Account created. You may proceed to login...";
        } else {
            $account_creation_message = "Error! Failed to create account. Please try again later.";
        }
        $stmt->close();
    }
}
?>

<body>

    <div class="signup_container">
        <form action="" method="POST">
            <h1 class="text-center">Create Account</h1>
            
            <?php if ($account_creation_message): ?>
                <div class="alert <?php echo (strpos($account_creation_message, 'Success') !== false) ? 'alert-success' : 'alert-error'; ?>">
                    <?php echo $account_creation_message; ?>
                </div>
            <?php endif; ?>

            <label for="username">Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
            <p class="error"><?php if(isset($errors["username"])) echo $errors["username"]; ?></p>

            <label for="email">Email</label>
            <input type="text" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <p class="error"><?php if(isset($errors["email"])) echo $errors["email"]; ?></p>

            <div class="password-input-container">
            <label for="password">Password</label>
            <input type="password" name="password" id="id_password" value="<?php echo htmlspecialchars($password); ?>">
            
            <!-- SVG Eye Icon -->
            <svg class="password-toggle" id="togglePassword" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="cursor: pointer;">
                <!-- The eye-slash path is default -->
                <path class="eye-off" d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line class="eye-off" x1="1" y1="1" x2="23" y2="23"></line>
                <path class="eye-on" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" style="display: none;"></path>
                <circle class="eye-on" cx="12" cy="12" r="3" style="display: none;"></circle>
            </svg>
        </div>
        <p class="error"><?php if(isset($errors['password'])) echo $errors['password']; ?></p>

        <div class="password-input-container">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" name="confirmPassword" id="id_confirm_password" value="<?php echo htmlspecialchars($confirmPassword); ?>">
            
            <!-- SVG Eye Icon -->
            <svg class="password-toggle" id="toggleconfirmPassword" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="cursor: pointer;">
                <path class="eye-off" d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line class="eye-off" x1="1" y1="1" x2="23" y2="23"></line>
                <path class="eye-on" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" style="display: none;"></path>
                <circle class="eye-on" cx="12" cy="12" r="3" style="display: none;"></circle>
            </svg>
        </div>
        <p class="error"><?php if(isset($errors['confirmPassword'])) echo $errors['confirmPassword']; ?></p>

            <button type="submit" name="register" class="submitbtn"><span class="btn-text">Create</span></button>
            <p class="check">Already have an account? <a href="login.php"><span class="acc">Login</span></a></p>
        </form>
    </div>

    <?php include_once __DIR__ . '/includes/footer.php'; ?>

    <script src="eye.js"></script>

</body>
</html>