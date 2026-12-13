<?php

namespace com\icemalta\kahuna\controller;

class UserRegistration
{
    public static function handle(string $requestMethod, array $requestData): void
    {
        if ($requestMethod === "POST") {
            self::register($requestData);
        } else {
            \sendResponse(null, 405, "Method not allowed.");
        }
    }

    private static function register(array $requestData): void
    {
        \sendResponse("User registration endpoint.");
    }
}
