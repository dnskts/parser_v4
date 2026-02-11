<?php
/**
 * ProviderStorage.php — Чтение / запись / удаление JSON-файлов провайдеров.
 *
 * Каждый провайдер хранится в отдельном JSON-файле:
 *   client/parsers/api/p_{id}.json
 *
 * Формат файла:
 *   {
 *     "id":       "p_abc123",
 *     "name":     "MyAgentAPI",
 *     "type":     "air",          // air | rail | hotel | transfer | mixed
 *     "baseUrl":  "http://...",
 *     "authType": "none",         // none | token | basic
 *     "token":    "",
 *     "username": "",
 *     "password": "",
 *     "note":     ""
 *   }
 *
 * Совместимость: PHP 7.0+ / 8.x
 */

class ProviderStorage
{
    /**
     * Путь к директории с JSON-файлами провайдеров.
     *
     * @var string
     */
    private $dir;

    /**
     * Конструктор.
     *
     * @param string|null $dir — путь к директории (по умолчанию client/parsers/api)
     */
    public function __construct($dir = null)
    {
        if ($dir === null) {
            $this->dir = __DIR__ . '/../client/parsers/api';
        } else {
            $this->dir = $dir;
        }

        // Создаём директорию, если не существует
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }
    }

    /**
     * Получить все провайдеры (массив объектов).
     * Читает все JSON-файлы из директории.
     *
     * @return array — массив ассоциативных массивов (провайдеров)
     */
    public function getAll()
    {
        $result = array();

        // Ищем все .json файлы в директории
        $pattern = $this->dir . '/*.json';
        $files   = glob($pattern);

        if ($files === false) {
            return $result;
        }

        foreach ($files as $filePath) {
            $content = file_get_contents($filePath);
            if ($content === false) {
                continue;
            }

            $data = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
                continue;
            }

            // Проверяем наличие обязательного поля id
            if (empty($data['id'])) {
                // Пытаемся восстановить id из имени файла (p_xxx.json → p_xxx)
                $basename = pathinfo($filePath, PATHINFO_FILENAME);
                $data['id'] = $basename;
            }

            $result[] = $data;
        }

        return $result;
    }

    /**
     * Получить одного провайдера по ID.
     *
     * @param string $id — идентификатор провайдера
     * @return array|null — данные провайдера или null,
