<?php

declare(strict_types=1);

namespace App\Services\Core\Pattern;

/**
 * Kontrak standar response untuk seluruh Business Class pada 3-Tier Services Pipeline.
 */
class ResponseContract
{
    public static function success_ok(string $message = 'Berhasil.', mixed $data = null, int $httpStatus = 200): array
    {
        return [
            'success' => true,
            'http_status' => $httpStatus,
            'message' => $message,
            'data' => $data,
            'error_code' => null,
        ];
    }

    public static function created(string $message = 'Data berhasil dibuat.', mixed $data = null): array
    {
        return self::success_ok($message, $data, 201);
    }

    public static function bad_request(string $message = 'Permintaan tidak valid.', ?string $errorCode = 'BAD_REQUEST', mixed $data = null): array
    {
        return [
            'success' => false,
            'http_status' => 400,
            'message' => $message,
            'data' => $data,
            'error_code' => $errorCode,
        ];
    }

    public static function not_found(string $message = 'Data tidak ditemukan.', ?string $errorCode = 'NOT_FOUND'): array
    {
        return [
            'success' => false,
            'http_status' => 404,
            'message' => $message,
            'data' => null,
            'error_code' => $errorCode,
        ];
    }

    public static function unauthorized(string $message = 'Autentikasi gagal.', ?string $errorCode = 'UNAUTHORIZED'): array
    {
        return [
            'success' => false,
            'http_status' => 401,
            'message' => $message,
            'data' => null,
            'error_code' => $errorCode,
        ];
    }

    public static function too_many_requests(string $message = 'Terlalu banyak percobaan.', ?string $errorCode = 'TOO_MANY_ATTEMPTS'): array
    {
        return [
            'success' => false,
            'http_status' => 429,
            'message' => $message,
            'data' => null,
            'error_code' => $errorCode,
        ];
    }

    public static function server_error(string $message = 'Terjadi kesalahan sistem.', ?string $errorCode = 'SERVER_ERROR', mixed $data = null): array
    {
        return [
            'success' => false,
            'http_status' => 500,
            'message' => $message,
            'data' => $data,
            'error_code' => $errorCode,
        ];
    }
}
