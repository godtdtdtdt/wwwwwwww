<?php
require_once '../includes/db.php';

$db = Database::getInstance()->getConnection();
$orders = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель - Заказы</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #ffb347; }
    </style>
</head>
<body>
<h1>Управление заказами</h1>
<table>
    <thead>
        <tr><th>ID</th><th>Клиент</th><th>Телефон</th><th>Сумма</th><th>Статус</th><th>Дата</th></tr>
    </thead>
    <tbody>
        <?php while($order = $orders->fetch_assoc()): ?>
        <tr>
            <td><?php echo $order['id']; ?></td>
            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
            <td><?php echo $order['customer_phone']; ?></td>
            <td><?php echo number_format($order['total_amount'], 0, '.', ' '); ?> ₽</td>
            <td><?php echo $order['status']; ?></td>
            <td><?php echo $order['created_at']; ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
</body>
</html>