<?php
declare(strict_types=1);

class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'user_id' => (int)$_SESSION['user_id'],
            'role'    => (string)($_SESSION['role'] ?? ''),
            'name'    => (string)($_SESSION['name'] ?? ''),
        ];
    }

    public static function role(): ?string
    {
        return self::check() ? (string)($_SESSION['role'] ?? '') : null;
    }

    public static function login(PDO $db, array $user, bool $remember = false): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = (string)$user['role'];
        $_SESSION['name'] = (string)$user['name'];
        $_SESSION['last_activity'] = time();

        $userModel = new User($db);
        $userModel->touchLastLogin((int)$user['id']);

        if ($remember) {
            self::issueRememberCookie($db, (int)$user['id']);
        }
    }

    public static function issueRememberCookie(PDO $db, int $userId): void
    {
        $selector = bin2hex(random_bytes(8));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $validator);
        $expiresAt = date('Y-m-d H:i:s', time() + (REMEMBER_DAYS * 86400));

        $rt = new RememberToken($db);
        $rt->create($userId, $selector, $tokenHash, $expiresAt);

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, [
            'expires'  => time() + (REMEMBER_DAYS * 86400),
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function clearRememberCookie(): void
    {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function attemptRememberLogin(PDO $db): bool
    {
        if (self::check()) {
            return true;
        }
        $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
        if (!is_string($cookie) || !str_contains($cookie, ':')) {
            return false;
        }
        [$selector, $validator] = explode(':', $cookie, 2);
        if ($selector === '' || $validator === '') {
            self::clearRememberCookie();
            return false;
        }

        $rt = new RememberToken($db);
        $row = $rt->findBySelector($selector);
        if ($row === null || strtotime((string)$row['expires_at']) < time()) {
            if ($row !== null) {
                $rt->deleteBySelector($selector);
            }
            self::clearRememberCookie();
            return false;
        }

        $incomingHash = hash('sha256', $validator);
        if (!hash_equals((string)$row['token_hash'], $incomingHash)) {
            $rt->deleteBySelector($selector);
            self::clearRememberCookie();
            return false;
        }

        $userModel = new User($db);
        $user = $userModel->find((int)$row['user_id']);
        if ($user === null || $user['status'] !== 'active') {
            $rt->deleteAllForUser((int)$row['user_id']);
            self::clearRememberCookie();
            return false;
        }

        
        $newValidator = bin2hex(random_bytes(32));
        $newHash = hash('sha256', $newValidator);
        $newExpires = date('Y-m-d H:i:s', time() + (REMEMBER_DAYS * 86400));
        $rt->rotate((int)$row['id'], $newHash, $newExpires);

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie(REMEMBER_COOKIE, $selector . ':' . $newValidator, [
            'expires'  => time() + (REMEMBER_DAYS * 86400),
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        Session::regenerate();
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = (string)$user['role'];
        $_SESSION['name'] = (string)$user['name'];
        $_SESSION['last_activity'] = time();
        $userModel->touchLastLogin((int)$user['id']);
        return true;
    }

    
    public static function refreshActiveUser(PDO $db): void
    {
        if (!self::check()) {
            return;
        }
        $userModel = new User($db);
        $user = $userModel->find((int)$_SESSION['user_id']);
        if ($user === null || $user['status'] !== 'active') {
            self::logout($db);
            Session::start();
            Session::setFlash('error', 'Your account is no longer active.');
            return;
        }
        $_SESSION['role'] = (string)$user['role'];
        $_SESSION['name'] = (string)$user['name'];
    }

    public static function logout(PDO $db): void
    {
        $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
        if (is_string($cookie) && str_contains($cookie, ':')) {
            [$selector] = explode(':', $cookie, 2);
            if ($selector !== '') {
                $rt = new RememberToken($db);
                $rt->deleteBySelector($selector);
            }
        }
        self::clearRememberCookie();
        Session::destroy();
    }
}
