<?php

namespace com\icemalta\kahuna\controller;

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
        \sendResponse("View registered products endpoint.");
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
