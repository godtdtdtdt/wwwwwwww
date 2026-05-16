<?php
require_once 'includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Проверка кодировки</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f5f5f5; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: white; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔍 Проверка кодировки сайта</h1>";

// Проверка PHP кодировки
echo "<h2>1. Настройки PHP:</h2>";
echo "<pre>";
echo "default_charset: " . ini_get('default_charset') . "\n";
echo "UTF-8 поддержка: " . (utf8_encode('тест') ? 'Да' : 'Нет') . "\n";
echo "</pre>";

// Проверка базы данных
try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "<h2>2. Настройки MySQL:</h2>";
    $charset = $conn->character_set_name();
    echo "<p class='success'>✅ Текущая кодировка соединения: <strong>" . $charset . "</strong></p>";
    
    $result = $conn->query("SHOW VARIABLES LIKE 'character_set_database'");
    $row = $result->fetch_assoc();
    echo "<p>📊 Кодировка базы данных: <strong>" . $row['Value'] . "</strong></p>";
    
    $result = $conn->query("SHOW VARIABLES LIKE 'collation_database'");
    $row = $result->fetch_assoc();
    echo "<p>📊 Сравнение базы данных: <strong>" . $row['Value'] . "</strong></p>";
    
    // Проверка таблицы users
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if($result->num_rows > 0) {
        $result = $conn->query("SHOW FULL COLUMNS FROM users");
        echo "<h2>3. Структура таблицы users:</h2>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Поле</th><th>Тип</th><th>Сравнение</th></tr>";
        while($col = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $col['Field'] . "</td>";
            echo "<td>" . $col['Type'] . "</td>";
            echo "<td>" . ($col['Collation'] ?: 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Тестовая вставка
        $test_name = "Тестовый_пользователь_" . time();
        $test_email = "test_" . time() . "@test.com";
        $test_pass = password_hash("test123", PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $test_name, $test_email, $test_pass);
        
        if($stmt->execute()) {
            echo "<p class='success'>✅ Тестовая запись с русскими символами успешно создана!</p>";
            echo "<p>Имя: " . $test_name . "</p>";
            
            // Удаляем тестовую запись
            $conn->query("DELETE FROM users WHERE username = '$test_name'");
            echo "<p class='info'>🗑 Тестовая запись удалена</p>";
        } else {
            echo "<p class='error'>❌ Ошибка вставки: " . $conn->error . "</p>";
        }
    } else {
        echo "<p class='error'>❌ Таблица users не найдена. Выполните SQL запрос для создания.</p>";
    }
    
} catch(Exception $e) {
    echo "<p class='error'>❌ Ошибка: " . $e->getMessage() . "</p>";
}

echo "
<h2>4. Проверка эмодзи (должны отображаться):</h2>
<p>📸 Фотоателье \"ВСПЫШКА\"</p>
<p>💍 Свадебная съёмка</p>
<p>👶 Семейная фотосессия</p>
<p>🎓 Выпускной альбом</p>
<p>🍕 Фуд-фотография</p>

<h2>5. Рекомендации:</h2>
<ul>
    <li>✅ Все файлы сохраняйте в кодировке UTF-8 без BOM</li>
    <li>✅ В HTML-страницах должен быть тег: &lt;meta charset='UTF-8'&gt;</li>
    <li>✅ MySQL соединение должно использовать utf8mb4</li>
    <li>✅ Таблицы должны иметь collation: utf8mb4_general_ci</li>
</ul>

<p><a href='index.php'>← Вернуться на главную</a></p>
</body>
</html>";
?>