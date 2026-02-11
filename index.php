<?php
/**
 * index.php — Главный роутер приложения.
 *
 * Обрабатывает:
 *   1) REST API запросы (/api/providers/...)
 *   2) Статические файлы (если .htaccess не справился — fallback)
 *   3) Главную страницу (/) → public/index.html
 *
 * Совместимость: PHP 7.0+ / 8.x
 */

// Подключаем вспомогательные классы
require_once __DIR__ . '/lib/Router.php';
require_once __DIR__ . '/lib/JsonResponse.php';
require_once __DIR__ . '/lib/ProviderStorage.php';

// Определяем метод и путь запроса
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
$uri    = isset($_SERVER['REQUEST_URI'])    ? $_SERVER['REQUEST_URI']               : '/';

// Убираем query string из URI для чистого маршрутизации
$path = parse_url($uri, PHP_URL_PATH);
if ($path === false || $path === null) {
    $path = '/';
}

// Убираем trailing slash (кроме корня)
if ($path !== '/' && substr($path, -1) === '/') {
    $path = rtrim($path, '/');
}

// ============================================================
// 1) REST API: /api/providers[/{id}]
// ============================================================
if (strpos($path, '/api/providers') === 0) {
    require_once __DIR__ . '/api/providers.php';
    exit;
}

// ============================================================
// 2) Статика из public/ — HTML, CSS, JS
//    Маппинг: / → public/index.html
//             /api.html → public/api.html
//             /styles.css → public/styles.css
//             /app.js → public/app.js
//             /modules/... → public/modules/...
// ============================================================
$staticMap = array(
    '/'          => '/public/index.html',
    '/index.html' => '/public/index.html',
    '/api.html'  => '/public/api.html',
);

// Проверяем прямое соответствие в карте статики
if (isset($staticMap[$path])) {
    $filePath = __DIR__ . $staticMap[$path];
    if (file_exists($filePath)) {
        Router::serveStaticFile($filePath);
        exit;
    }
}

// Проверяем файлы в public/ (css, js, modules/...)
$publicFile = __DIR__ . '/public' . $path;
if (file_exists($publicFile) && is_file($publicFile)) {
    Router::serveStaticFile($publicFile);
    exit;
}

// ============================================================
// 3) Статика из client/ — парсеры JS и JSON провайдеров
//    Маппинг: /client/parsers/... → client/parsers/...
// ============================================================
if (strpos($path, '/client/') === 0) {
    $clientFile = __DIR__ . $path;
    if (file_exists($clientFile) && is_file($clientFile)) {
        Router::serveStaticFile($clientFile);
        exit;
    }
}

// ============================================================
// 4) Ничего не подошло → 404
// ============================================================
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'error'   => true,
    'message' => 'Страница не найдена: ' . $path
));
