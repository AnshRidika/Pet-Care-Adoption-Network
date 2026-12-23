<?php
declare(strict_types=1);

class ApiRouter
{
    private PDO $db;
    private array $routes;

    public function __construct(PDO $db, array $routes)
    {
        $this->db = $db;
        $this->routes = $routes;
    }

    public function dispatch(string $action): void
    {
        
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            Response::json(false, [], 'Method not allowed. This API is strictly GET-only and read-only.', [], 405);
        }

        
        $setting = new Setting($this->db);
        $maint = new MaintenanceWindow($this->db);
        $isMaint = $setting->isMaintenanceActive() || $maint->isActiveNow();
        if ($isMaint && Auth::role() !== 'manager') {
            Response::json(false, [], 'Service temporarily unavailable due to maintenance.', [], 503);
        }

        if ($action === '' || !isset($this->routes[$action])) {
            Response::json(false, [], 'Unknown API action.', [], 404);
        }

        [$controllerClass, $method, $expectedVerb, $allowedRoles] = $this->routes[$action];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $expectedVerb) {
            Response::json(false, [], 'Method not allowed.', [], 405);
        }

        if (!in_array('*', $allowedRoles, true)) {
            if (!Auth::check()) {
                Response::json(false, [], 'Authentication required.', [], 401);
            }
            $role = (string)Auth::role();
            if (!in_array('auth', $allowedRoles, true) && !in_array($role, $allowedRoles, true)) {
                Response::json(false, [], 'Forbidden for your role.', [], 403);
            }
        }

        $controller = new $controllerClass($this->db);
        $controller->{$method}();
    }
}
