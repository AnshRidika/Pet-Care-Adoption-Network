<?php
$pageTitle = '403 Forbidden';
$roleCss = 'auth.css';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <div class="error-card">
        <h1>403 — Access Denied</h1>
        <p><?= e($errorMessage ?? 'You do not have permission to access this page or perform this action.') ?></p>
        <a href="<?= e(url(!empty($authUser) ? dashboard_route_for_role((string)$authUser['role']) : 'home')) ?>" class="btn-link">Return Safely</a>
    </div>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
