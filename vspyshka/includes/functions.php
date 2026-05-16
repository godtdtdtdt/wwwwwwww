<?php
session_start();

// Инициализация корзины
function initCart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

// Добавление товара в корзину
function addToCart($serviceId, $serviceName, $price, $quantity = 1) {
    initCart();
    
    if (isset($_SESSION['cart'][$serviceId])) {
        $_SESSION['cart'][$serviceId]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$serviceId] = [
            'id' => $serviceId,
            'name' => $serviceName,
            'price' => $price,
            'quantity' => $quantity
        ];
    }
}

// Удаление товара из корзины
function removeFromCart($serviceId) {
    if (isset($_SESSION['cart'][$serviceId])) {
        unset($_SESSION['cart'][$serviceId]);
    }
}

// Обновление количества
function updateCartQuantity($serviceId, $quantity) {
    if (isset($_SESSION['cart'][$serviceId])) {
        if ($quantity <= 0) {
            removeFromCart($serviceId);
        } else {
            $_SESSION['cart'][$serviceId]['quantity'] = $quantity;
        }
    }
}

// Получение корзины
function getCart() {
    initCart();
    return $_SESSION['cart'];
}

// Получение общей суммы
function getCartTotal() {
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

// Очистка корзины
function clearCart() {
    $_SESSION['cart'] = [];
}

// Подсчет количества товаров
function getCartCount() {
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
    return $count;
}
?>