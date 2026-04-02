<?php
/**
 * Скрипт получения данных из базы данных
 * Поддерживает фильтрацию по группе и поиск
 */

// Заголовки для JSON и CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

try {
    $db = (new Database())->getConnection();
    
    // Получаем параметры из GET-запроса
    $group = $_GET['group'] ?? '';      // Фильтр по группе (например, "ИВТ-11")
    $search = $_GET['search'] ?? '';    // Поиск по предмету/преподавателю
    $day = $_GET['day'] ?? '';          // Фильтр по дню недели
    
    // Формируем базовый запрос
    $sql = "SELECT * FROM schedule WHERE 1=1";
    $params = [];
    
    // Добавляем условия фильтрации
    if (!empty($group)) {
        $sql .= " AND group_name LIKE :group";
        $params[':group'] = "%$group%";
    }
    
    if (!empty($search)) {
        $sql .= " AND (subject LIKE :search OR teacher LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($day)) {
        $sql .= " AND day = :day";
        $params[':day'] = $day;
    }
    
    // Сортировка: по группе, затем по дням недели, затем по времени
    $sql .= " ORDER BY 
        group_name, 
        FIELD(day, 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота'),
        time";
    
    // Подготовка и выполнение запроса
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    
    // Получаем все результаты
    $data = $stmt->fetchAll();
    
    // Возвращаем данные в формате JSON
    echo json_encode([
        'success' => true,
        'count' => count($data),
        'data' => $data
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка БД: ' . $e->getMessage()
    ]);
}
?>