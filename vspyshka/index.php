<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';

// Создание таблиц при первом запуске
$db = Database::getInstance()->getConnection();

// Таблица услуг
$db->query("CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    icon VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Таблица заказов
$db->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(50) NOT NULL,
    customer_email VARCHAR(255),
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('new', 'processing', 'completed', 'cancelled') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Таблица деталей заказов
$db->query("CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    service_name VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
)");

// Добавление тестовых услуг
$checkServices = $db->query("SELECT COUNT(*) as count FROM services");
$servicesCount = $checkServices->fetch_assoc()['count'];

if ($servicesCount == 0) {
    $db->query("INSERT INTO services (name, description, price, icon) VALUES 
        ('Портретная съёмка', 'Профессиональная портретная фотосессия в студии с профессиональным светом', 3500, '📷'),
        ('Свадебная съёмка', 'Полный день свадебной фотосъёмки с обработкой и созданием альбома', 25000, '💍'),
        ('Семейная фотосессия', 'Тёплая семейная фотосессия с детьми и домашними питомцами', 5000, '👶'),
        ('Love Story', 'Романтическая фотосессия для пар в любом месте города', 4000, '💕'),
        ('Выпускной альбом', 'Профессиональная съёмка для выпускников и создание памятного альбома', 8000, '🎓'),
        ('Фуд-фотография', 'Стильная съёмка блюд для меню, соцсетей и рекламы', 4500, '🍕')
    ");
}

// Обработка добавления в корзину
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_to_cart') {
        addToCart(
            $_POST['service_id'],
            $_POST['service_name'],
            floatval($_POST['service_price']),
            intval($_POST['quantity'])
        );
        header('Location: index.php?added=1');
        exit();
    }
    
    if ($_POST['action'] === 'update_cart') {
        foreach ($_POST['quantities'] as $id => $qty) {
            updateCartQuantity($id, intval($qty));
        }
        header('Location: index.php?updated=1');
        exit();
    }
    
    if ($_POST['action'] === 'remove_item') {
        removeFromCart($_POST['service_id']);
        header('Location: index.php?removed=1');
        exit();
    }
}

// Получаем услуги из БД
$services = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY id");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Фотоателье "ВСПЫШКА" | Профессиональная фотосъёмка</title>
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
            background: #0a0a0a;
            color: #ffffff;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* Анимированный градиентный фон */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 50%, rgba(255, 107, 107, 0.05) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(255, 184, 77, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        /* Кастомный скроллбар */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #1a1a1a;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            border-radius: 10px;
        }

        /* Шапка */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -1px;
        }

        .logo i {
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
            color: #ffb84d;
        }

        nav {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        nav a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            position: relative;
        }

        nav a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            transition: width 0.3s;
        }

        nav a:hover::after {
            width: 100%;
        }

        nav a:hover {
            color: #ffb84d;
        }

        .user-menu {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .user-name {
            color: #ffb84d;
            font-weight: 600;
        }

        /* Hero секция */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            z-index: 2;
            animation: fadeInUp 1s ease;
        }

        .hero h2 {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #ffb84d);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero p {
            font-size: 1.2rem;
            color: #cccccc;
            margin-bottom: 2rem;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3);
        }

        .btn-outline {
            border: 2px solid #ffb84d;
            color: #ffb84d;
            background: transparent;
        }

        .btn-outline:hover {
            background: #ffb84d;
            color: #0a0a0a;
            transform: translateY(-3px);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff4444, #ff6b6b);
            color: white;
        }

        /* Анимированные фоновые элементы */
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }

        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 20s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Общие стили для секций */
        section {
            padding: 6rem 2rem;
            max-width: 1280px;
            margin: 0 auto;
        }

        h2 {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 3rem;
            position: relative;
            display: inline-block;
            width: 100%;
        }

        h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            margin: 1rem auto 0;
            border-radius: 3px;
        }

        /* Карточки услуг */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .service-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s;
        }

        .service-card:hover::before {
            left: 100%;
        }

        .service-card:hover {
            transform: translateY(-10px);
            border-color: #ffb84d;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .service-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .service-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #ffb84d;
        }

        .service-price {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 1rem 0;
            color: #ffffff;
        }

        .service-price span {
            font-size: 1rem;
            color: #999;
        }

        .quantity-input {
            width: 80px;
            padding: 8px;
            border-radius: 10px;
            border: 1px solid #333;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-align: center;
        }

        .buy-btn {
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            margin-left: 10px;
        }

        .buy-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        }

        /* О нас */
        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }

        .about-text p {
            margin-bottom: 1.5rem;
            color: #cccccc;
        }

        .about-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .stat {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #ffb84d;
        }

        .about-image {
            position: relative;
        }

        .about-image img {
            width: 100%;
            border-radius: 20px;
            filter: grayscale(30%);
            transition: all 0.3s;
        }

        .about-image:hover img {
            filter: grayscale(0%);
            transform: scale(1.02);
        }

        /* Галерея */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            cursor: pointer;
        }

        .gallery-item img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .gallery-overlay {
            position: absolute;
            bottom: -100%;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.9));
            padding: 20px;
            transition: bottom 0.3s;
        }

        .gallery-item:hover .gallery-overlay {
            bottom: 0;
        }

        /* Корзина */
        .cart-icon {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s;
        }

        .cart-icon:hover {
            transform: scale(1.1);
        }

        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff6b6b;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        /* Модальное окно */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            z-index: 2000;
            overflow-y: auto;
        }

        .modal-content {
            background: linear-gradient(135deg, #1a1a1a, #0a0a0a);
            margin: 50px auto;
            padding: 30px;
            max-width: 600px;
            border-radius: 20px;
            position: relative;
            border: 1px solid rgba(255, 184, 77, 0.3);
        }

        .close {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 30px;
            cursor: pointer;
            color: #ffb84d;
        }

        .cart-item {
            border-bottom: 1px solid #333;
            padding: 15px;
            margin-bottom: 10px;
        }

        /* Контакты */
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .contact-item {
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            transition: all 0.3s;
        }

        .contact-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 184, 77, 0.1);
        }

        .contact-item i {
            font-size: 2rem;
            color: #ffb84d;
            margin-bottom: 1rem;
        }

        /* Футер */
        footer {
            background: linear-gradient(135deg, #0a0a0a, #050505);
            text-align: center;
            padding: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Адаптивность */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav {
                justify-content: center;
            }
            
            .hero h2 {
                font-size: 2rem;
            }
            
            .about-content {
                grid-template-columns: 1fr;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            section {
                padding: 3rem 1rem;
            }
        }

        /* Уведомления */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #ff6b6b, #ffb84d);
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            z-index: 3000;
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
            }
            to {
                transform: translateX(0);
            }
        }

        .welcome-message {
            background: rgba(255, 184, 77, 0.2);
            border: 1px solid #ffb84d;
            border-radius: 10px;
            padding: 10px 20px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <i class="fas fa-camera"></i> ВСПЫШКА
    </div>
    <nav>
        <a href="#about">О нас</a>
        <a href="#services">Услуги</a>
        <a href="#portfolio">Портфолио</a>
        <a href="#contact">Контакты</a>
        <?php if(isset($auth) && $auth->isLoggedIn()): ?>
            <a href="profile.php" style="color: #ffb84d;">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Выйти
            </a>
        <?php else: ?>
            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i> Вход
            </a>
            <a href="register.php">
                <i class="fas fa-user-plus"></i> Регистрация
            </a>
        <?php endif; ?>
    </nav>
</header>

<!-- Hero секция -->
<section class="hero">
    <div class="floating-shapes">
        <div class="shape" style="top: 20%; left: 10%; animation-duration: 15s;">
            <i class="fas fa-camera" style="font-size: 50px; opacity: 0.3;"></i>
        </div>
        <div class="shape" style="bottom: 20%; right: 10%; animation-duration: 20s;">
            <i class="fas fa-image" style="font-size: 70px; opacity: 0.2;"></i>
        </div>
    </div>
    <div class="hero-content">
        <?php if(isset($auth) && $auth->isLoggedIn()): ?>
            <div class="welcome-message">
                <i class="fas fa-smile-wink"></i> С возвращением, <?php echo htmlspecialchars($_SESSION['username']); ?>!
            </div>
        <?php endif; ?>
        <h2>Запечатлим ваши<br>лучшие моменты</h2>
        <p>Профессиональная фотосъёмка в студии и на выезде</p>
        <div class="hero-buttons">
            <a href="#services" class="btn btn-primary">Выбрать услугу</a>
            <a href="#contact" class="btn btn-outline">Связаться</a>
        </div>
    </div>
</section>

<!-- О нас -->
<section id="about">
    <h2>О нас</h2>
    <div class="about-content">
        <div class="about-text">
            <p>Наша команда состоит из профессиональных фотографов и ретушёров с опытом более 5 лет. Мы работаем как в студии, так и на выезде, подбирая идеальный свет, ракурс и атмосферу для каждого клиента.</p>
            <p>Мы уделяем внимание деталям: от подготовки к съёмке до финальной обработки. Благодаря этому вы получаете качественные, стильные и современные фотографии.</p>
            <p>Для нас важно, чтобы вы чувствовали себя комфортно перед камерой — поэтому мы всегда помогаем с позированием и создаём дружелюбную атмосферу.</p>
            <div class="about-stats">
                <div class="stat">
                    <div class="stat-number">500+</div>
                    <div>Довольных клиентов</div>
                </div>
                <div class="stat">
                    <div class="stat-number">5+</div>
                    <div>Лет опыта</div>
                </div>
                <div class="stat">
                    <div class="stat-number">1000+</div>
                    <div>Фотосессий</div>
                </div>
            </div>
        </div>
        <div class="about-image">
            <img src="https://placehold.co/600x400/2a2e35/ffb84d?text=Наша+студия" alt="Наша студия">
        </div>
    </div>
</section>

<!-- Услуги -->
<section id="services">
    <h2>Наши услуги</h2>
    <div class="services-grid">
        <?php while($service = $services->fetch_assoc()): ?>
        <div class="service-card">
            <div class="service-icon"><?php echo $service['icon']; ?></div>
            <h3><?php echo htmlspecialchars($service['name']); ?></h3>
            <p><?php echo htmlspecialchars($service['description']); ?></p>
            <div class="service-price">
                <?php echo number_format($service['price'], 0, '.', ' '); ?> <span>₽</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_to_cart">
                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                <input type="hidden" name="service_name" value="<?php echo htmlspecialchars($service['name']); ?>">
                <input type="hidden" name="service_price" value="<?php echo $service['price']; ?>">
                <input type="number" name="quantity" value="1" min="1" class="quantity-input">
                <button type="submit" class="buy-btn"><i class="fas fa-shopping-cart"></i> Купить</button>
            </form>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Портфолио -->
<section id="portfolio">
    <h2>Портфолио</h2>
    <div class="gallery-grid">
        <div class="gallery-item">
            <img src="https://placehold.co/400x400/2a2e35/fee3c0?text=Портрет" alt="Портретная съёмка">
            <div class="gallery-overlay">
                <h3>Портретная съёмка</h3>
                <p>Индивидуальный подход к каждому клиенту</p>
            </div>
        </div>
        <div class="gallery-item">
            <img src="https://placehold.co/400x400/3a2c2a/f7e5c2?text=Свадьба" alt="Свадебная съёмка">
            <div class="gallery-overlay">
                <h3>Свадебная съёмка</h3>
                <p>Ваш самый важный день в наших руках</p>
            </div>
        </div>
        <div class="gallery-item">
            <img src="https://placehold.co/400x400/2d3e3a/f9efdb?text=Семья" alt="Семейная съёмка">
            <div class="gallery-overlay">
                <h3>Семейная съёмка</h3>
                <p>Тёплые моменты с самыми близкими</p>
            </div>
        </div>
    </div>
</section>

<!-- Контакты -->
<section id="contact">
    <h2>Контакты</h2>
    <div class="contact-grid">
        <div class="contact-item">
            <i class="fas fa-map-marker-alt"></i>
            <h3>Адрес</h3>
            <p>Стерлитамак,<br>ул. Фотографов, 12</p>
        </div>
        <div class="contact-item">
            <i class="fas fa-phone"></i>
            <h3>Телефон</h3>
            <p>+7 (987) 654-32-10</p>
        </div>
        <div class="contact-item">
            <i class="fas fa-envelope"></i>
            <h3>Email</h3>
            <p>hello@vspyshka.ru</p>
        </div>
        <div class="contact-item">
            <i class="fas fa-clock"></i>
            <h3>Режим работы</h3>
            <p>Ежедневно<br>10:00 – 21:00</p>
        </div>
    </div>
</section>

<footer>
    <p>© 2026 ВСПЫШКА — фотоателье в Стерлитамаке</p>
</footer>

<!-- Корзина -->
<div class="cart-icon" onclick="openCartModal()">
    <i class="fas fa-shopping-cart"></i>
    <span class="cart-count"><?php echo getCartCount(); ?></span>
</div>

<!-- Модальное окно корзины -->
<div id="cartModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeCartModal()">&times;</span>
        <h2><i class="fas fa-shopping-cart"></i> Ваша корзина</h2>
        <div id="cartItems">
            <?php 
            $cart = getCart();
            if(empty($cart)): 
            ?>
                <p style="text-align: center; padding: 20px;">Корзина пуста</p>
            <?php else: ?>
                <form method="POST" id="cartForm">
                    <input type="hidden" name="action" value="update_cart">
                    <?php foreach($cart as $id => $item): ?>
                    <div class="cart-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                            <?php echo number_format($item['price'], 0, '.', ' '); ?> ₽
                        </div>
                        <div style="margin-top: 10px;">
                            <input type="number" name="quantities[<?php echo $id; ?>]" value="<?php echo $item['quantity']; ?>" min="0" style="width: 60px; padding: 5px; margin-right: 10px; background: rgba(255,255,255,0.1); border: 1px solid #333; color: white; border-radius: 5px;">
                            <button type="submit" formaction="index.php" formmethod="POST" style="background: #ff6b6b; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer;" onclick="removeCartItem(event, <?php echo $id; ?>)"><i class="fas fa-trash"></i> Удалить</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </form>
                <div style="margin-top: 20px; text-align: right;">
                    <strong>Итого: <?php echo number_format(getCartTotal(), 0, '.', ' '); ?> ₽</strong>
                </div>
                <button class="btn btn-primary" onclick="checkout()" style="margin-top: 20px; width: 100%;">
                    <i class="fas fa-credit-card"></i> Оформить заказ
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function openCartModal() {
    document.getElementById('cartModal').style.display = 'block';
}

function closeCartModal() {
    document.getElementById('cartModal').style.display = 'none';
}

function checkout() {
    window.location.href = 'checkout.php';
}

function removeCartItem(event, serviceId) {
    event.preventDefault();
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="remove_item">
        <input type="hidden" name="service_id" value="${serviceId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

<?php if(isset($_GET['added'])): ?>
    showNotification('Товар добавлен в корзину!');
<?php elseif(isset($_GET['updated'])): ?>
    showNotification('Корзина обновлена!');
<?php elseif(isset($_GET['removed'])): ?>
    showNotification('Товар удален из корзины');
<?php elseif(isset($_GET['logout'])): ?>
    showNotification('Вы вышли из аккаунта');
<?php endif; ?>

function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
    document.body.appendChild(notification);
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

window.onclick = function(event) {
    const modal = document.getElementById('cartModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Плавная прокрутка
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if(target) {
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});
</script>

</body>
</html>