<?php
$pageTitle = "Kahuna - Create Account"; // Title page
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/theme-toggle.php';
require_once __DIR__ . '/includes/home-button.php';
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

        <p class="auth-redirect">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

</main>

<?php
require_once __DIR__ . '/includes/footer.php'; ?>