<?php
require_once 'includes/auth.php';

// Проверка авторизации
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user = $auth->getCurrentUser();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - Фотоателье "ВСПЫШКА"</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 100%);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 184, 77, 0.3);
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #ffb84d;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .profile-header {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 184, 77, 0.3);
        }

        .avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .avatar i {
            font-size: 50px;
            color: white;
        }

        .profile-header h1 {
            color: white;
            margin-bottom: 10px;
        }

        .profile-header p {
            color: #ccc;
        }

        .profile-info {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(255, 184, 77, 0.3);
        }

        .info-card {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            padding: 20px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 15px;
        }

        .info-item i {
            font-size: 24px;
            color: #ffb84d;
            margin-right: 10px;
        }

        .info-item strong {
            color: white;
            font-size: 16px;
        }

        .info-item p {
            color: #ccc;
            margin-top: 10px;
            font-size: 18px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff4444, #ff6b6b);
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .orders-section {
            margin-top: 30px;
        }

        .orders-section h3 {
            color: white;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }
            
            .info-card {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-camera"></i> ВСПЫШКА
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Главная</a>
            <a href="logout.php" class="btn btn-danger" style="padding: 8px 15px;">
                <i class="fas fa-sign-out-alt"></i> Выйти
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="profile-header">
            <div class="avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <h1>Добро пожаловать, <?php echo htmlspecialchars($user['username']); ?>!</h1>
            <p>Ваш личный кабинет фотоателье "ВСПЫШКА"</p>
        </div>

        <div class="profile-info">
            <h2 style="color: white; margin-bottom: 20px;">Информация об аккаунте</h2>
            <div class="info-card">
                <div class="info-item">
                    <i class="fas fa-user"></i>
                    <strong>Имя пользователя</strong>
                    <p><?php echo htmlspecialchars($user['username']); ?></p>
                </div>
                <div class="info-item">
                    <i class="fas fa-envelope"></i>
                    <strong>Email</strong>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <strong>Дата регистрации</strong>
                    <p><?php echo date('d.m.Y'); ?></p>
                </div>
            </div>
            
            <div class="orders-section">
                <h3><i class="fas fa-shopping-cart"></i> Ваши заказы</h3>
                <div class="info-item" style="text-align: center;">
                    <i class="fas fa-info-circle"></i>
                    <p style="margin-top: 10px;">У вас пока нет заказов</p>
                    <a href="index.php#services" class="btn btn-primary" style="margin-top: 15px;">
                        <i class="fas fa-camera"></i> Выбрать услугу
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>