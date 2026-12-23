<?php
declare(strict_types=1);

class Router
{
    private PDO $db;
    private array $routes;

    public function __construct(PDO $db, array $routes)
    {
        $this->db = $db;
        $this->routes = $routes;
    }

    public function dispatch(string $page): void
    {
        $page = $page === '' ? 'home' : $page;

    
        $setting = new Setting($this->db);
        $maint = new MaintenanceWindow($this->db);
        $isMaint = $setting->isMaintenanceActive() || $maint->isActiveNow();
        $isManager = Auth::role() === 'manager';

        if ($isMaint && !$isManager && !in_array($page, ['login', 'logout'], true)) {
            http_response_code(503);
            $maintenanceMessage = $maint->activeMessage() ?? $setting->get('maintenance_message', 'The site is undergoing scheduled maintenance.');
            $authUser = Auth::user();
            $unreadCount = 0;
            $activeAlerts = [];
            require VIEW_ROOT . '/errors/maintenance.php';
            exit;
        }

        
        if (!isset($this->routes[$page])) {
            http_response_code(404);
            $authUser = Auth::user();
            $unreadCount = 0;
            $activeAlerts = [];
            require VIEW_ROOT . '/errors/404.php';
            exit;
        }

        [$controllerClass, $method, $allowedRoles] = $this->routes[$page];

        
        $isLoggedIn = Auth::check();
        $role = Auth::role();

        if (in_array('guest', $allowedRoles, true)) {
            if ($isLoggedIn) {
                header('Location: ' . url(dashboard_route_for_role((string)$role)));
                exit;
            }
        } elseif (!in_array('*', $allowedRoles, true)) {
            if (!$isLoggedIn) {
                Session::setFlash('info', 'Please log in to continue.');
                header('Location: ' . url('login'));
                exit;
            }
            if (!in_array('auth', $allowedRoles, true) && !in_array((string)$role, $allowedRoles, true)) {
                http_response_code(403);
                $authUser = Auth::user();
                $unreadCount = 0;
                $activeAlerts = [];
                require VIEW_ROOT . '/errors/403.php';
                exit;
            }
        }

        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? null;
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                http_response_code(403);
                $authUser = Auth::user();
                $unreadCount = 0;
                $activeAlerts = [];
                $errorMessage = 'Invalid or missing CSRF security token. Please refresh the form and try again.';
                require VIEW_ROOT . '/errors/403.php';
                exit;
            }
        }

       
        if (!in_array($page, ['file', 'logout'], true)) {
            try {
                $pv = new PageView($this->db);
                $pv->record($page, $isLoggedIn ? (int)$_SESSION['user_id'] : null, client_ip());
            } catch (Throwable) {
              
            }
        }

        $controller = new $controllerClass($this->db);
        $controller->{$method}();
    }
}
