<?php
declare(strict_types=1);

abstract class Controller
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    protected function render(string $view, array $data = []): void
    {
        $file = VIEW_ROOT . '/' . ltrim($view, '/') . '.php';
        if (!is_file($file)) {
            $this->abort(500, 'errors/404');
        }

        
        $authUser = Auth::user();
        $unreadCount = 0;
        if ($authUser !== null) {
            $msgModel = new Message($this->db);
            $unreadCount = $msgModel->countUnread((int)$authUser['user_id']);
        }
        $alertModel = new Alert($this->db);
        $activeAlerts = $alertModel->getActive();

        extract($data, EXTR_SKIP);
        require $file;
    }

    protected function redirect(string $page, array $params = []): never
    {
        header('Location: ' . url($page, $params));
        exit;
    }

    protected function abort(int $code, string $view = ''): never
    {
        http_response_code($code);
        if ($view === '') {
            $view = match ($code) {
                403 => 'errors/403',
                503 => 'errors/maintenance',
                default => 'errors/404',
            };
        }
        $file = VIEW_ROOT . '/' . ltrim($view, '/') . '.php';
        $authUser = Auth::user();
        $unreadCount = 0;
        $activeAlerts = [];
        if (is_file($file)) {
            require $file;
        } else {
            echo '<h1>Error ' . (int)$code . '</h1>';
        }
        exit;
    }

    protected function currentUser(): ?array
    {
        return Auth::user();
    }

    protected function currentUserId(): int
    {
        return (int)(Auth::user()['user_id'] ?? 0);
    }

    protected function logActivity(string $action, string $details = '', ?int $userId = null): void
    {
        try {
            $log = new ActivityLog($this->db);
            $log->record($userId ?? ($this->currentUserId() ?: null), $action, $details, client_ip());
        } catch (Throwable) {
            
        }
    }
}
