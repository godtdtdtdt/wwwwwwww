<?php
require_once 'config.php';

class Database {
    private $connection;
    private static $instance = null;
    
    private function __construct() {
        // Устанавливаем кодировку для соединения
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->connection->connect_error) {
            die("Ошибка подключения: " . $this->connection->connect_error);
        }
        
        // Явно устанавливаем кодировку utf8mb4
        $this->connection->set_charset("utf8mb4");
        
        // Альтернативный способ установки кодировки
        $this->connection->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_general_ci'");
        $this->connection->query("SET CHARACTER SET utf8mb4");
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql) {
        return $this->connection->query($sql);
    }
    
    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }
    
    public function lastInsertId() {
        return $this->connection->insert_id;
    }
    
    // Проверка кодировки
    public function getCharset() {
        return $this->connection->character_set_name();
    }
}
?>