<?php
$orderId = $_GET['id'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заказ оформлен - ВСПЫШКА</title>
    <style>
        body { font-family: Arial; text-align: center; padding: 100px; }
        .success { background: #d4edda; padding: 30px; border-radius: 20px; max-width: 500px; margin: 0 auto; }
    </style>
</head>
<body>
<div class="success">
    <h1>✅ Заказ успешно оформлен!</h1>
    <p>Номер заказа: #<?php echo $orderId; ?></p>
    <p>Мы свяжемся с вами в ближайшее время для уточнения деталей съёмки.</p>
    <a href="index.php">Вернуться на главную</a>
</div>
</body>
</html>