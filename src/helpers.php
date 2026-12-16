<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        json_response(['success' => false, 'message' => 'Please log in first.'], 401);
    }
}

function require_student(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'Student') {
        json_response(['success' => false, 'message' => 'Student access only.'], 403);
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        json_response(['success' => false, 'message' => 'Admin access only.'], 403);
    }
}

function redirect_to(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}
