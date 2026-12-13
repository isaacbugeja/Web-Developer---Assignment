<?php

namespace com\icemalta\kahuna\controller;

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
        \sendResponse("User login endpoint.");
    }

    private static function logout(array $requestData): void
    {
        \sendResponse("User logout endpoint.");
    }
}
