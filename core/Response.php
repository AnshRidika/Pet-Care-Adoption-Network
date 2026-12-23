<?php
declare(strict_types=1);

class Response
{
    public static function json(
        bool $success,
        mixed $data = [],
        string $message = '',
        array $errors = [],
        int $status = 200
    ): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'data'    => $data,
            'message' => $message,
            'errors'  => (object)$errors,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
