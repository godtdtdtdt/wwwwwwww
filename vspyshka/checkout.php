<?php
require_once 'includes/functions.php';
require_once 'includes/db.php';

$cart = getCart();
if(empty($cart)) {
    header('Location: index.php');
    exit();
}

$total = getCartTotal();

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    
    $db = Database::getInstance()->getConnection();
    
    // Сохраняем заказ
    $stmt = $db->prepare("INSERT INTO orders (customer_name, customer_phone, customer_email, total_amount) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $name, $phone, $email, $total);
    $stmt->execute();
    $orderId = $db->insert_id;
    
    // Сохраняем детали заказа
    foreach($cart as $item) {
        $stmt = $db->prepare("INSERT INTO order_items (order_id, service_name, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isid", $orderId, $item['name'], $item['quantity'], $item['price']);
        $stmt->execute();
    }
    
    // Очищаем корзину
    clearCart();
    
    header('Location: order-success.php?id=' . $orderId);
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заказа - ВСПЫШКА</title>
    <style>
        body { font-family: Arial; padding: 50px; background: #f5f5f5; }
        .checkout-container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 20px; }
        input, textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #ffb347; color: white; padding: 12px 30px; border: none; border-radius: 30px; cursor: pointer; }
    </style>
</head>
<body>
<div class="checkout-container">
    <h1>Оформление заказа</h1>
    <p>Сумма заказа: <strong><?php echo number_format($total, 0, '.', ' '); ?> ₽</strong></p>
    
    <form method="POST">
        <input type="text" name="name" placeholder="Ваше имя" required>
        <input type="tel" name="phone" placeholder="Телефон" required>
        <input type="email" name="email" placeholder="Email">
        <button type="submit">Подтвердить заказ</button>
    </form>
</div>
</body>
</html>