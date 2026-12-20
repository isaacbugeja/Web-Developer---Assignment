<?php

namespace com\icemalta\kahuna\controller;

require_once __DIR__ . '/../model/Users.php';
require_once __DIR__ . '/../model/Token.php';

use com\icemalta\kahuna\model\Users;
use com\icemalta\kahuna\model\Token;

class UserAuthentication
{
    public static function handle(string $requestMethod, array $requestData): void
    {
        $action = $requestData["dataId"] ?? "";

        if ($requestMethod !== "POST") {
            \sendResponse(null, 405, "Method not allowed.");
            return;
        }

        switch ($action) {
            case "login":
                self::login($requestData);
                break;

            case "logout":
                self::logout($requestData);
                break;

            default:
                \sendResponse(null, 404, "Action not found.");
                break;
        }
    }


    private static function login(array $requestData): void
    {
        // Retrieve login details
        $email = $requestData["email"] ?? "";
        $password = $requestData["password"] ?? "";

        // Validate input
        if (!is_string($email) || !is_string($password)) {
            \sendResponse(null, 400, "Invalid input.");
            return;
        }

        $email = trim($email);

        if ($email === "" || $password === "") {
            \sendResponse(null, 400, "Email and password are required.");
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            \sendResponse(null, 400, "Invalid email address.");
            return;
        }

        if (strlen($password) > 72 || str_contains($password, "\0")) {
            \sendResponse(null, 400, "Invalid password format.");
            return;
        }

        try {
            // Retrieve the user from the database
            $user = Users::findByEmail($email);

            // Verify login credentials
            if (
                $user === null ||
                !password_verify($password, $user["password_hash"])
            ) {

                \sendResponse(null, 401, "Invalid email or password.");
                return;
            }

            // Generate authentication token
            $token = Token::create((int) $user["id"]);

            // Prevent caching of authentication response
            header("Cache-Control: no-store");

            // Return successful login response
            \sendResponse([
                "message" => "Login successful.",
                "token" => $token,
                "expiresIn" => 3600,
                "user" => [
                    "id" => (int) $user["id"],
                    "name" => $user["name"],
                    "email" => $user["email"],
                    "role" => $user["role"]
                ]
            ], 200);

        } catch (\Exception $e) {
            error_log($e->getMessage());

            \sendResponse(null, 500, "Login failed due to a server error.");
        }
    }



    private static function logout(array $requestData): void
    {
        // Retrieve the authentication token
        $token = $_SERVER["HTTP_X_API_KEY"] ?? "";

        // Check whether a token was provided
        if ($token === "") {
            \sendResponse(null, 401, "Authentication required.");
            return;
        }

        try {
            // Delete the authentication token
            if (!Token::delete($token)) {
                \sendResponse(null, 401, "Invalid or expired token.");
                return;
            }

            // Return successful logout response
            \sendResponse([
                "message" => "Logout successful."
            ], 200);

        } catch (\PDOException $e) {
            error_log($e->getMessage());

            \sendResponse(null, 500, "Logout failed.");
        }
    }

}
