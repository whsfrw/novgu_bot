<?php
/**
 * Скрипт импорта CSV-файла в базу данных
 * Вызывается через fetch() из JavaScript
 */

// Заголовки для CORS и JSON-ответа
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');

// Подключаем класс базы данных
require_once '../config/database.php';

// Проверяем, что запрос пришел методом POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Только POST-запросы']);
    exit;
}

try {
    // Получаем подключение к БД
    $db = (new Database())->getConnection();
    
    // Путь к CSV-файлу
    $csvFile = '../data/schedule.csv';
    
    // Проверяем, существует ли файл
    if (!file_exists($csvFile)) {
        throw new Exception("CSV-файл не найден: $csvFile");
    }
    
    // Открываем файл для чтения
    $handle = fopen($csvFile, 'r');
    if (!$handle) {
        throw new Exception("Не удалось открыть файл");
    }
    
    // Читаем заголовок (первая строка) и пропускаем его
    $header = fgetcsv($handle, 1000, ',');
    
    // Счетчик импортированных записей
    $imported = 0;
    $errors = 0;
    
    // Читаем файл построчно
    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
        // Пропускаем пустые строки
        if (count($row) < 3) continue;
        
        try {
            // Подготавливаем SQL-запрос с параметрами (защита от инъекций)
            $stmt = $db->prepare("
                INSERT INTO schedule (group_name, day, time, subject, classroom, teacher) 
                VALUES (:group, :day, :time, :subject, :classroom, :teacher)
                ON DUPLICATE KEY UPDATE 
                    day = VALUES(day),
                    time = VALUES(time),
                    subject = VALUES(subject),
                    classroom = VALUES(classroom),
                    teacher = VALUES(teacher)
            ");
            
            // Привязываем данные из CSV к параметрам запроса
            $stmt->execute([
                ':group' => trim($row[0] ?? ''),
                ':day' => trim($row[1] ?? ''),
                ':time' => trim($row[2] ?? ''),
                ':subject' => trim($row[3] ?? ''),
                ':classroom' => trim($row[4] ?? ''),
                ':teacher' => trim($row[5] ?? '')
            ]);
            
            $imported++;
            
        } catch (PDOException $e) {
            $errors++;
            error_log("Ошибка при импорте строки: " . $e->getMessage());
        }
    }
    
    // Закрываем файл
    fclose($handle);
    
    // Возвращаем результат в формате JSON
    echo json_encode([
        'success' => true,
        'message' => "Импортировано: $imported записей",
        'imported' => $imported,
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    // Обработка ошибок
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка импорта: ' . $e->getMessage()
    ]);
}
?>