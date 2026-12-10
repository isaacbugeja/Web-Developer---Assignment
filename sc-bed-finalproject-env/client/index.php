<?php
$pageTitle = "Kahuna - Home";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/theme-toggle.php';
?>

<main class="landing">

  <body>

    <div class="container">

      <h1>Welcome to Kahuna</h1>

      <div class="buttons">

        <a href="register.php" class="btn register">
          Create Account
        </a>

        <a href="login.php" class="btn login">
          Login
        </a>

      </div>

    </div>

</main>

<?php
require_once __DIR__ . '/includes/footer.php'; ?>