<?php

namespace com\icemalta\kahuna\controller;

require_once __DIR__ . '/../model/Registration.php';
require_once __DIR__ . '/../model/Token.php';
require_once __DIR__ . '/../model/Products.php';
require_once __DIR__ . '/../model/Users.php';

use com\icemalta\kahuna\model\Registration;
use com\icemalta\kahuna\model\Token;
use com\icemalta\kahuna\model\Products;
use com\icemalta\kahuna\model\Users;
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

            // Retrieve product registration details
            $serialNumber = $requestData["serialNumber"] ?? "";
            $purchaseDate = $requestData["purchaseDate"] ?? "";

            // Validate input
            if (
                !is_string($serialNumber) ||
                !is_string($purchaseDate)
            ) {
                \sendResponse(null, 400, "Invalid input.");
                return;
            }

            $serialNumber = trim($serialNumber);

            if ($serialNumber === "" || $purchaseDate === "") {
                \sendResponse(null, 400, "All fields are required.");
                return;
            }

            if (strlen($serialNumber) > 50) {
                \sendResponse(null, 400, "Invalid serial number.");
                return;
            }

            // Validate purchase date
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $purchaseDate)) {
                \sendResponse(null, 400, "Invalid date format.");
                return;
            }

            $date = \DateTimeImmutable::createFromFormat(
                "!Y-m-d",
                $purchaseDate
            );

            if (
                !$date ||
                $date->format("Y-m-d") !== $purchaseDate ||
                (int) $date->format("Y") < 1000 ||
                $date > new \DateTimeImmutable("today")
            ) {

                \sendResponse(null, 400, "Invalid purchase date.");
                return;
            }

            // Check whether the product exists
            if (!Products::exists($serialNumber)) {
                \sendResponse(null, 404, "Product not found.");
                return;
            }

            // Check for duplicate registrations
            if (Registration::isRegistered($serialNumber)) {
                \sendResponse(null, 409, "Product already registered.");
                return;
            }

            // Register the product
            $registrationId = Registration::register(
                $userId,
                $serialNumber,
                $purchaseDate
            );

            // Return successful response
            \sendResponse([
                "message" => "Product registered successfully.",
                "registrationId" => $registrationId,
                "serialNumber" => $serialNumber,
                "purchaseDate" => $purchaseDate
            ], 201);

        } catch (\PDOException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                \sendResponse(null, 409, "Product already registered.");
                return;
            }

            error_log($e->getMessage());

            \sendResponse(null, 500, "Product registration failed.");
        }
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

            // Retrieve serial number from the URL
            $serialNumber = $requestData["dataId"] ?? "";

            // Validate serial number
            if (!is_string($serialNumber)) {
                \sendResponse(null, 400, "Invalid serial number.");
                return;
            }

            $serialNumber = trim($serialNumber);

            if ($serialNumber === "" || strlen($serialNumber) > 50) {
                \sendResponse(null, 400, "Invalid serial number.");
                return;
            }

            // Retrieve the customer's registered product
            $product = Registration::findBySerialNumber(
                $userId,
                $serialNumber
            );

            if ($product === null) {
                \sendResponse(null, 404, "Registered product not found.");
                return;
            }

            // Return product details
            \sendResponse([
                "product" => $product
            ], 200);

        } catch (\PDOException $e) {
            error_log($e->getMessage());

            \sendResponse(null, 500, "Failed to retrieve product.");
        }
    }



    private static function addProduct(array $requestData): void
    {
        // Retrieve authentication token
        $token = $requestData["token"] ?? "";

        if (!is_string($token) || $token === "") {
            \sendResponse(null, 401, "Authentication required.");
            return;
        }

        try {
            // Validate authentication token
            $userId = Token::getUserId($token);

            if ($userId === null) {
                \sendResponse(null, 401, "Invalid or expired token.");
                return;
            }

            // Check administrator permissions
            if (!Users::isAdmin($userId)) {
                \sendResponse(null, 403, "Administrator access required.");
                return;
            }

            // Retrieve product details
            $serialNumber = $requestData["serialNumber"] ?? "";
            $productName = $requestData["productName"] ?? "";
            $warrantyYears = $requestData["warrantyYears"] ?? "";

            // Validate input types
            if (
                !is_string($serialNumber) ||
                !is_string($productName) ||
                (!is_string($warrantyYears) &&
                    !is_int($warrantyYears))
            ) {

                \sendResponse(null, 400, "Invalid input.");
                return;
            }

            $serialNumber = trim($serialNumber);
            $productName = trim($productName);

            // Validate required fields
            if ($serialNumber === "" || $productName === "") {
                \sendResponse(null, 400, "All fields are required.");
                return;
            }

            // Validate field lengths
            if (
                strlen($serialNumber) > 50 ||
                strlen($productName) > 150
            ) {

                \sendResponse(null, 400, "Serial number or product name is too long.");
                return;
            }

            // Validate warranty duration
            $warrantyYears = filter_var(
                $warrantyYears,
                FILTER_VALIDATE_INT,
                [
                    "options" => [
                        "min_range" => 1,
                        "max_range" => 2147483647
                    ]
                ]
            );

            if ($warrantyYears === false) {
                \sendResponse(null, 400, "Invalid warranty duration.");
                return;
            }

            // Prevent duplicate serial numbers
            if (Products::exists($serialNumber)) {
                \sendResponse(null, 409, "Product already exists.");
                return;
            }

            // Create the product
            Products::create(
                $serialNumber,
                $productName,
                $warrantyYears
            );

            // Return successful response
            \sendResponse([
                "message" => "Product added successfully.",
                "serialNumber" => $serialNumber,
                "productName" => $productName,
                "warrantyYears" => $warrantyYears
            ], 201);

        } catch (\PDOException $e) {

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                \sendResponse(null, 409, "Product already exists.");
                return;
            }

            error_log($e->getMessage());

            \sendResponse(null, 500, "Failed to add product.");
        }
    }

}
