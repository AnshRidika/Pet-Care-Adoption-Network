<?php
$pageTitle = '404 Not Found';
$roleCss = 'auth.css';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <div class="error-card">
        <h1>404 — Page Not Found</h1>
        <p>The page or record you requested could not be found.</p>
        <a href="<?= e(url(!empty($authUser) ? dashboard_route_for_role((string)$authUser['role']) : 'home')) ?>" class="btn-link">Go Home</a>
    </div>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
