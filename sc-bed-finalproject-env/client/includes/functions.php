<?php

function getConnection(): PDO
{

    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $database = getenv('DB_NAME');
    $username = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    return $pdo;
}

function registerUser(
    string $first_name,
    string $last_name,
    string $email,
    string $password,
    string $confirm_password
): bool {
    $pdo = getConnection();

    // Remove unnecessary whitespace
    $first_name = trim($first_name);
    $last_name = trim($last_name);
    $email = trim($email);

    // Check required fields
    if (empty($first_name) || empty($last_name) || empty($email)) {
        return false;
    }

    // Validate email address
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Validate password
    if (strlen($password) < 8 || $password !== $confirm_password) {
        return false;
    }

    // Check if the email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE email = :email");
    $stmt->execute(['email' => $email]);

    if ($stmt->fetchColumn() > 0) {
        throw new DomainException("An account with this email already exists.");
    }

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert the new user into the database
    $stmt = $pdo->prepare(
        "INSERT INTO Users (first_name, last_name, email, password_hash)
         VALUES (:first_name, :last_name, :email, :password_hash)"
    );

    return $stmt->execute([
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'password_hash' => $hashedPassword
    ]);
}