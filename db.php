<?php

class Database {
//настройка подключения
    private $host = "127.0.0.1";
    private $db_name = "novgu";
    private $username = "novgu_bot";
    private $password = "";
    private $charset = "utf8mb4";
    
    // Объект подключения PDO
    private $conn = null;
    

    //Создание и возвращение подключения к БД
    public function getConnection() {
        // Если подключение уже есть — возвращаем его
        if ($this->conn !== null) {
            return $this->conn;
        }
        
        try {
            // Создание новое подключение через PDO
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,           // Показывать ошибки
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Возвращать массивы
                    PDO::ATTR_EMULATE_PREPARES => false,                   // Безопасные запросы
                ]
            );
        } catch (PDOException $e) {
            // Если ошибка — выводим сообщение (в продакшене лучше логировать)
            error_log("Ошибка подключения к БД: " . $e->getMessage());
            die("Не удалось подключиться к базе данных");
        }
        
        return $this->conn;
    }
}
?>