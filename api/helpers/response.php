<?php
declare(strict_types=1);

function respond(int $status, string $message, mixed $data = null): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode([
        'success' => $status >= 200 && $status < 300,
        'status' => $status,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

// Ném lỗi để giao dịch đang mở được rollback trước khi trả JSON.
final class ApiException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message, public readonly mixed $details = null)
    {
        parent::__construct($message);
    }
}

function fail(int $status, string $message, mixed $details = null): never
{
    throw new ApiException($status, $message, $details);
}
