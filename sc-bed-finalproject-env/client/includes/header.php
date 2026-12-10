<?php
$pageTitle = $pageTitle ?? "Kahuna";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="/client/css/styles.css">
    <script src="/client/js/theme.js" defer></script>
</head>

<body>

    <?php require_once __DIR__ . '/theme-toggle.php'; ?>