<?php
declare(strict_types=1);

final class Response
{
    public static function success(
        array $data,
        int $status = 200
    ): never {
        self::send([
            'success' => true,
            'data' => $data,
            'error' => null
        ], $status);
    }

    public static function error(
        string $code,
        string $message,
        int $status = 400
    ): never {
        self::send([
            'success' => false,
            'data' => null,
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ], $status);
    }

    private static function send(
        array $payload,
        int $status
    ): never {
        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
        );

        exit;
    }
}
