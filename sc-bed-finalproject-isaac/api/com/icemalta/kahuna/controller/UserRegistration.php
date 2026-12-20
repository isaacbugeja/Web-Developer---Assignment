<?php

namespace com\icemalta\kahuna\controller;

require_once __DIR__ . '/../model/Users.php';

use com\icemalta\kahuna\model\Users;

class UserRegistration
{
    public static function handle(
        string $requestMethod,
        array $requestData
    ): void {
        if ($requestMethod === "POST") {
            self::register($requestData);
        } else {
            header("Allow: POST");
            \sendResponse(null, 405, "Method not allowed.");
        }
    }

    private static function register(array $requestData): void
    {
        // Retrieve request data
        $name = $requestData["name"] ?? "";
        $email = $requestData["email"] ?? "";
        $password = $requestData["password"] ?? "";
        $role = $requestData["role"] ?? "client";

        // Validate input types
        if (
            !is_string($name) || !is_string($email) ||
            !is_string($password) || !is_string($role)
        ) {
            \sendResponse(null, 400, "Invalid input.");
            return;
        }

        $name = trim($name);
        $email = trim($email);

        // Check required fields
        if ($name === "" || $email === "" || $password === "") {
            \sendResponse(null, 400, "All fields are required.");
            return;
        }

        // Validate field lengths
        if (strlen($name) > 100 || strlen($email) > 255) {
            \sendResponse(null, 400, "Name or email is too long.");
            return;
        }

        // Validate email address
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            \sendResponse(null, 400, "Invalid email address.");
            return;
        }

        // Validate password
        if (
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            str_contains($password, "\0")
        ) {
            \sendResponse(null, 400, "Invalid password length or format.");
            return;
        }

        // Validate role
        if (!in_array($role, ["client", "admin"], true)) {
            \sendResponse(null, 400, "Invalid role.");
            return;
        }
        /* This section created an admin authentication password input from env variables*/
        // // Protect admin registration
        // if ($role === "admin") {
        //     $adminCode = $requestData["adminCode"] ?? "";
        //     $expectedCode = getenv("KAHUNA_ADMIN_CODE");

        //     if (
        //         !$expectedCode || !is_string($adminCode) ||
        //         !hash_equals($expectedCode, $adminCode)
        //     ) {
        //         \sendResponse(null, 403, "Admin registration not authorised.");
        //         return;
        //     }
        // }

        try {
            // Check whether the email already exists
            if (Users::emailExists($email)) {
                \sendResponse(null, 409, "Email already registered.");
                return;
            }

            // Hash the password
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create the user
            $userId = Users::create(
                $name,
                $email,
                $passwordHash,
                $role
            );

            // Return successful response
            \sendResponse([
                "message" => "User created successfully.",
                "id" => $userId,
                "name" => $name,
                "email" => $email,
                "role" => $role
            ], 201);

        } catch (\PDOException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                \sendResponse(null, 409, "Email already registered.");
                return;
            }

            error_log($e->getMessage());

            \sendResponse(null, 500, "Database error.");
        }
    }
}
