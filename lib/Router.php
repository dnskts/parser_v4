<?php
/**
 * Router.php — Простой вспомогательный роутер.
 *
 * Содержит утилиты:
 *   - Определение MIME-типа по расширению файла
 *   - Отдача статических файлов с правильными заголовками
 *   - Чтение JSON-тела запроса
 *   - Получение сегментов пути
 *
 * Совместимость: PHP 7.0+ / 8.x
 */

class Router
{
    /**
     * Карта расширений → MIME-типов.
     * Покрывает все типы файлов, используемых в проекте.
     *
     * @var array
     */
    private static $mimeTypes = array(
        'html' => 'text/html; charset=utf-8',
        'htm'  => 'text/html; charset=utf-8',
        'css'  => 'text/css; charset=utf-8',
        'js'   => 'application/javascript; charset=utf-8',
        'mjs'  => 'application/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'xml'  => 'application/xml; charset=utf-8',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
        'txt'  => 'text/plain; charset=utf-8',
    );

    /**
     * Получить MIME-тип по расширению файла.
     *
     * @param string $filePath — путь к файлу
     * @return string — MIME-тип (по умолчанию application/octet-stream)
     */
    public static function getMimeType($filePath)
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (isset(self::$mimeTypes[$ext])) {
            return self::$mimeTypes[$ext];
        }
        return 'application/octet-stream';
    }

    /**
     * Отдать статический файл клиенту с правильным Content-Type.
     * Выводит содержимое файла и завершает выполнение.
     *
     * @param string $filePath — абсолютный путь к файлу
     * @return void
     */
    public static function serveStaticFile($filePath)
    {
        $mime = self::getMimeType($filePath);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));

        // Кэширование статики на 1 час (для CSS/JS/изображений)
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $cacheable = array('css', 'js', 'mjs', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'woff', 'woff2');
        if (in_array($ext, $cacheable, true)) {
            header('Cache-Control: public, max-age=3600');
        } else {
            // HTML и прочее — без кэша (для удобства разработки)
            header('Cache-Control: no-cache, no-store, must-revalidate');
        }

        readfile($filePath);
    }

    /**
     * Прочитать JSON из тела POST/PUT запроса.
     * Возвращает ассоциативный массив или null при ошибке.
     *
     * @return array|null
     */
    public static function readJsonBody()
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return $data;
    }

    /**
     * Получить чистый путь запроса (без query string и trailing slash).
     *
     * @return string
     */
    public static function getPath()
    {
        $uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);

        if ($path === false || $path === null) {
            return '/';
        }

        // Убираем trailing slash (кроме корня)
        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    /**
     * Получить HTTP-метод запроса (GET, POST, PUT, DELETE).
     *
     * @return string
     */
    public static function getMethod()
    {
        return isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
    }

    /**
     * Извлечь сегмент пути по индексу (0-based).
     * Пример: путь "/api/providers/abc" → segment(0)="api", segment(1)="providers", segment(2)="abc"
     *
     * @param int    $index   — индекс сегмента
     * @param string $default — значение по умолчанию
     * @return string
     */
    public static function segment($index, $default = '')
    {
        $path = self::getPath();
        $segments = array_values(array_filter(explode('/', $path), function ($s) {
            return $s !== '';
        }));

        if (isset($segments[$index])) {
            return $segments[$index];
        }

        return $default;
    }
}
