<?php

namespace com\icemalta\kahuna\controller;

require_once __DIR__ . '/../model/Registration.php';
require_once __DIR__ . '/../model/Token.php';

use com\icemalta\kahuna\model\Registration;
use com\icemalta\kahuna\model\Token;

class ProductRegistration
{
    public static function handle(string $requestMethod, array $requestData): void
    {
        $dataId = $requestData["dataId"] ?? "";

        switch ($requestMethod) {
            case "POST":
                if ($dataId === "add") {
                    self::addProduct($requestData);
                } elseif ($dataId === "") {
                    self::registerProduct($requestData);
                } else {
                    \sendResponse(null, 404, "Action not found.");
                }
                break;

            case "GET":
                if ($dataId === "") {
                    self::viewProducts($requestData);
                } else {
                    self::viewProduct($requestData);
                }
                break;

            default:
                \sendResponse(null, 405, "Method not allowed.");
                break;
        }
    }

    private static function registerProduct(array $requestData): void
    {
        \sendResponse("Product registration endpoint.");
    }


    private static function viewProducts(array $requestData): void
    {
        // Retrieve authentication token
        $token = $requestData["token"] ?? "";

        if (!is_string($token) || $token === "") {
            \sendResponse(null, 401, "Authentication required.");
            return;
        }

        try {
            // Validate token and identify user
            $userId = Token::getUserId($token);

            if ($userId === null) {
                \sendResponse(null, 401, "Invalid or expired token.");
                return;
            }

            // Retrieve registered products
            $products = Registration::findByUserId($userId);

            // Return product list
            \sendResponse([
                "products" => $products
            ], 200);

        } catch (\PDOException $e) {
            error_log($e->getMessage());

            \sendResponse(null, 500, "Failed to retrieve products.");
        }
    }


    private static function viewProduct(array $requestData): void
    {
        \sendResponse("View product: " . $requestData["dataId"]);
    }

    private static function addProduct(array $requestData): void
    {
        \sendResponse("Add new product endpoint.");
    }
}
