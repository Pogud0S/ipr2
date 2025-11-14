<?php
// Заголовки для CORS и JSON
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-API-Key");

// Подключаем необходимые классы
require_once 'config/Auth.php';
require_once 'models/SupplierModel.php';

// Инициализация аутентификации
$auth = new Auth();

// Получаем метод запроса
$method = $_SERVER['REQUEST_METHOD'];

// Получаем путь запроса
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Убираем базовый путь к папке проекта из URL
$base_path = '/api_project';
if (strpos($path, $base_path) === 0) {
    $path = substr($path, strlen($base_path));
}

// Разбиваем путь на сегменты
$path_segments = explode('/', trim($path, '/'));

// Извлекаем API-ключ из заголовка
$apiKey = isset($_SERVER['HTTP_X_API_KEY']) ? $_SERVER['HTTP_X_API_KEY'] : '';

// Для тестирования - также проверяем GET-параметр
if (empty($apiKey) && isset($_GET['api_key'])) {
    $apiKey = $_GET['api_key'];
}

// Проверяем аутентификацию для всех запросов, кроме OPTIONS
if ($method !== 'OPTIONS' && !$auth->authenticate($apiKey)) {
    http_response_code(401);
    echo json_encode(["message" => "Доступ запрещен. Неверный или отсутствующий API-ключ."]);
    exit;
}

// Обрабатываем маршруты API
if (count($path_segments) >= 2 && $path_segments[0] === 'api' && $path_segments[1] === 'suppliers') {
    $supplierModel = new SupplierModel();
    
    // Определяем ID, если он есть в URL
    $id = null;
    if (isset($path_segments[2]) && is_numeric($path_segments[2])) {
        $id = $path_segments[2];
    }

    // ОСТАЛЬНАЯ ЛОГИКА ОБРАБОТКИ МЕТОДОВ ОСТАЕТСЯ ПРЕЖНЕЙ
    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $supplierModel->getById($id);
                if ($stmt->rowCount() > 0) {
                    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);
                    http_response_code(200);
                    echo json_encode($supplier);
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "Поставщик не найден."]);
                }
            } else {
                $stmt = $supplierModel->getAll();
                $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                http_response_code(200);
                echo json_encode($suppliers);
            }
            break;

        // ... остальные case (POST, PUT, DELETE) остаются без изменений
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            
            if (!isset($data['company_name']) || !isset($data['contact_name'])) {
                http_response_code(400);
                echo json_encode(["message" => "Необходимы поля: company_name и contact_name."]);
                break;
            }
            
            $newId = $supplierModel->create($data);
            if ($newId) {
                http_response_code(201);
                echo json_encode([
                    "message" => "Поставщик создан.", 
                    "id" => $newId
                ]);
            } else {
                http_response_code(503);
                echo json_encode(["message" => "Ошибка при создании поставщика."]);
            }
            break;

        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(["message" => "Не указан ID поставщика."]);
                break;
            }
            
            $data = json_decode(file_get_contents("php://input"), true);
            $checkStmt = $supplierModel->getById($id);
            if ($checkStmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(["message" => "Поставщик не найден."]);
                break;
            }
            
            if ($supplierModel->update($id, $data)) {
                http_response_code(200);
                echo json_encode(["message" => "Поставщик обновлен."]);
            } else {
                http_response_code(503);
                echo json_encode(["message" => "Ошибка при обновлении поставщика."]);
            }
            break;

        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(["message" => "Не указан ID поставщика."]);
                break;
            }
            
            $checkStmt = $supplierModel->getById($id);
            if ($checkStmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(["message" => "Поставщик не найден."]);
                break;
            }
            
            if ($supplierModel->delete($id)) {
                http_response_code(200);
                echo json_encode(["message" => "Поставщик удален."]);
            } else {
                http_response_code(503);
                echo json_encode(["message" => "Ошибка при удалении поставщика."]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Метод не поддерживается."]);
            break;
    }
} else {
    http_response_code(404);
    echo json_encode(["message" => "API endpoint не найден.", "path" => $path, "segments" => $path_segments]);
}
?>