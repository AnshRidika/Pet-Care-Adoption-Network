<?php
declare(strict_types=1);


function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    $prefix = BASE_URL === '' ? '' : BASE_URL;
    return $prefix . '/index.php?' . http_build_query($query);
}

function asset(string $path): string
{
    $prefix = BASE_URL === '' ? '' : BASE_URL;
    return $prefix . '/assets/' . ltrim($path, '/');
}

function upload_url(?string $path, string $fallback = 'img/bruno.jpg'): string
{
    $clean = trim((string)($path ?? ''));
    if ($clean === '' || str_contains($clean, '..')) {
        return asset($fallback);
    }
    $full = PUBLIC_ROOT . '/uploads/' . ltrim($clean, '/');
    if (!is_file($full)) {
        return asset($fallback);
    }
    $prefix = BASE_URL === '' ? '' : BASE_URL;
    return $prefix . '/uploads/' . ltrim($clean, '/');
}

function old(array $old, string $key, string $default = ''): string
{
    return e($old[$key] ?? $default);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function flash_set(string $type, string $message): void
{
    Session::setFlash($type, $message);
}

function flash_get(): ?array
{
    return Session::getFlash();
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

function escape_like(string $term): string
{
    return addcslashes($term, '\\%_');
}

function dashboard_route_for_role(string $role): string
{
    return match ($role) {
        'owner'   => 'owner-dashboard',
        'vet'     => 'vet-dashboard',
        'shelter' => 'shelter-dashboard',
        'manager' => 'manager-dashboard',
        default   => 'home',
    };
}
