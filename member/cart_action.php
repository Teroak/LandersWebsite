<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['user_type'] !== 'Member') {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

switch ($action) {
    case 'add':
        $prodId = intval($data['prod_id'] ?? 0);
        $qty = intval($data['qty'] ?? 1);
        
        // Validate product via Firebase REST API
        $firebaseUrl = "https://landers2-811e6-default-rtdb.asia-southeast1.firebasedatabase.app/products/prod_" . str_pad($prodId, 3, "0", STR_PAD_LEFT) . ".json";
        
        $options = [
            "http" => [
                "method" => "GET",
                "header" => "Accept: application/json\r\n"
            ]
        ];
        $context = stream_context_create($options);
        $productJson = @file_get_contents($firebaseUrl, false, $context);
        $productData = $productJson ? json_decode($productJson, true) : null;
        
        if (!$productData || !isset($productData['isAvailable']) || $productData['isAvailable'] != true || !isset($productData['stockQty']) || $productData['stockQty'] <= 0) {
            echo json_encode(['success' => false, 'message' => 'Product not available or out of stock.']);
            exit;
        }
        
        $product = [
            'Prod_Name' => $productData['name'],
            'Prod_Price' => $productData['price'],
            'Prod_ImageURL' => $productData['imageUrl'],
            'Prod_StockQty' => $productData['stockQty']
        ];
        
        if (isset($_SESSION['cart'][$prodId])) {
            $newQty = $_SESSION['cart'][$prodId]['qty'] + $qty;
            $_SESSION['cart'][$prodId]['qty'] = min($newQty, $product['Prod_StockQty']);
        } else {
            $_SESSION['cart'][$prodId] = [
                'prod_id' => $prodId,
                'name' => $product['Prod_Name'],
                'price' => $product['Prod_Price'],
                'image' => $product['Prod_ImageURL'],
                'qty' => $qty
            ];
        }
        
        $count = array_sum(array_column($_SESSION['cart'], 'qty'));
        echo json_encode(['success' => true, 'cart_count' => $count]);
        break;

    case 'update':
        $prodId = intval($data['prod_id'] ?? 0);
        $qty = intval($data['qty'] ?? 1);
        
        if ($qty <= 0) {
            unset($_SESSION['cart'][$prodId]);
        } else {
            if (isset($_SESSION['cart'][$prodId])) {
                $_SESSION['cart'][$prodId]['qty'] = $qty;
            }
        }
        
        // Recalculate total
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['qty'];
        }
        $count = array_sum(array_column($_SESSION['cart'], 'qty'));
        echo json_encode(['success' => true, 'total' => number_format($total, 2), 'cart_count' => $count]);
        break;

    case 'remove':
        $prodId = intval($data['prod_id'] ?? 0);
        unset($_SESSION['cart'][$prodId]);
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['qty'];
        }
        $count = array_sum(array_column($_SESSION['cart'], 'qty'));
        echo json_encode(['success' => true, 'total' => number_format($total, 2), 'cart_count' => $count]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
