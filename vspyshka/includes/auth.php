<?php
session_start();

require_once 'db.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Регистрация пользователя
    public function register($username, $email, $password) {
        // Проверка на существование пользователя
        $check = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $result = $check->get_result();
        
        if($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Пользователь с таким именем или email уже существует'];
        }
        
        // Хэширование пароля
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Вставка пользователя
        $stmt = $this->db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hashedPassword);
        
        if($stmt->execute()) {
            return ['success' => true, 'message' => 'Регистрация успешна! Теперь вы можете войти'];
        } else {
            return ['success' => false, 'message' => 'Ошибка регистрации: ' . $this->db->error];
        }
    }
    
    // Авторизация пользователя
    public function login($login, $password) {
        // Поиск по username или email
        $stmt = $this->db->prepare("SELECT id, username, email, password FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if(password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['logged_in'] = true;
                
                return ['success' => true, 'message' => 'Добро пожаловать, ' . $user['username'] . '!'];
            } else {
                return ['success' => false, 'message' => 'Неверный пароль'];
            }
        } else {
            return ['success' => false, 'message' => 'Пользователь не найден'];
        }
    }
    
    // Проверка авторизации
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    // Получение данных текущего пользователя
    public function getCurrentUser() {
        if($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email']
            ];
        }
        return null;
    }
    
    // Выход из аккаунта
    public function logout() {
        $_SESSION = array();
        session_destroy();
        return ['success' => true, 'message' => 'Вы вышли из аккаунта'];
    }
}

// Создаем глобальный объект авторизации
$auth = new Auth();
?>