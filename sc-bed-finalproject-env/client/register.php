<?php

// Create session to store error messages
session_start();

$error = $_SESSION['error'] ?? null;

unset($_SESSION['error']);

$pageTitle = "Kahuna - Create Account"; // Title page
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/theme-toggle.php';
require_once __DIR__ . '/includes/home-button.php';
require_once __DIR__ . '/includes/functions.php';


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    try {
        $registered = registerUser(
            $first_name,
            $last_name,
            $email,
            $password,
            $confirm_password
        );
        // if successful, redirect to login page
        if ($registered) {
            header("Location: login.php", true, 303);
            exit;
        }
        // else, set an error message in the session
        else {
            $_SESSION['error'] = "Registration failed. Please check your details.";
        }

    } catch (DomainException $e) {
        $_SESSION['error'] = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $_SESSION['error'] = "An unexpected error occurred. Please try again.";
    }
    header("Location: register.php", true, 303);
    exit;
}

?>


<main class="auth-page">

    <div class="auth-container">

        <h1>Create Account</h1>
        <p class="auth-description">Create your Kahuna account.</p>

        <form class="auth-form" method="POST" action="register.php">

            <div class="form-group">
                <label for="first_name">First Name</label>

                <input type="text" id="first_name" name="first_name" placeholder="Enter your first name"
                    autocomplete="given-name" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>

                <input type="text" id="last_name" name="last_name" placeholder="Enter your last name"
                    autocomplete="family-name" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>

                <input type="email" id="email" name="email" placeholder="Enter your email" autocomplete="email"
                    maxlength="255" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input type="password" id="password" name="password" placeholder="Enter your password"
                    autocomplete="new-password" minlength="12" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>

                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password"
                    autocomplete="new-password" minlength="12" required>
            </div>

            <button type="submit" class="auth-submit">
                Create Account
            </button>

        </form>

        <!-- Display error message if exists -->
        <?php if (!empty($_SESSION['error'])): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <p class="auth-redirect">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

</main>

<?php
require_once __DIR__ . '/includes/footer.php'; ?>