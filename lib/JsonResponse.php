<?php
/**
 * JsonResponse.php — Формирование JSON-ответов для REST API.
 *
 * Устанавливает правильные заголовки (Content-Type, CORS),
 * кодирует данные в JSON и отправляет клиенту.
 *
 * Совместимость: PHP 7.0+ / 8.x
 */

class JsonResponse
{
    /**
     * Отправить JSON-ответ с указанным HTTP-кодом.
     *
     * @param mixed $data     — данные для JSON-кодирования
     * @param int   $httpCode — HTTP-код ответа (200, 201, 204, 400, 404, 500)
     * @return void
     */
    public static function send($data, $httpCode = 200)
    {
        // Устанавливаем HTTP-код
        http_response_code($httpCode);

        // Заголовки: JSON + CORS (для локальной разработки)
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        // Для DELETE с кодом 204 — пустое тело
        if ($httpCode === 204) {
            return;
        }

        // Кодируем в JSON (с поддержкой кириллицы)
        $options = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_PRETTY_PRINT')) {
            $options = $options | JSON_PRETTY_PRINT;
        }

        $json = json_encode($data, $options);
        if ($json === false) {
            // Если json_encode упал — отправляем ошибку
            http_response_code(500);
            echo json_encode(array(
                'error'   => true,
                'message' => 'Ошибка кодирования JSON: ' . json_last_error_msg()
            ));
            return;
        }

        echo $json;
    }

    /**
     * Отправить JSON-ответ с ошибкой.
     *
     * @param string $message  — текст ошибки
     * @param int    $httpCode — HTTP-код (400, 404, 500)
     * @return void
     */
    public static function error($message, $httpCode = 400)
    {
        self::send(array(
            'error'   => true,
            'message' => $message
        ), $httpCode);
    }

    /**
     * Отправить успешный JSON-ответ.
     *
     * @param mixed $data     — данные
     * @param int   $httpCode — HTTP-код (200 или 201)
     * @return void
     */
    public static function ok($data, $httpCode = 200)
    {
        self::send($data, $httpCode);
    }

    /**
     * Обработать preflight-запрос (OPTIONS).
     * Браузер отправляет OPTIONS перед POST/DELETE с заголовком Content-Type.
     *
     * @return void
     */
    public static function handleOptions()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

        if ($method === 'OPTIONS') {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type');
            header('Access-Control-Max-Age: 86400');
            http_response_code(204);
            exit;
        }
    }
}
