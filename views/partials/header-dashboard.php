<?php
$roleLabel = match ($authUser['role'] ?? '') {
    'manager' => ' (Admin)',
    'vet'     => ' (Vet)',
    'shelter' => ' (Shelter)',
    default   => '',
};
$dashRoute = dashboard_route_for_role((string)($authUser['role'] ?? 'owner'));
$msgRoute = match ($authUser['role'] ?? '') {
    'owner'   => 'owner-messages',
    'vet'     => 'vet-messages',
    'shelter' => 'shelter-success',
    default   => 'manager-dashboard',
};
?>
<header>
    <div>
        <a href="<?= e(url($dashRoute)) ?>" class="header-logo-link">
            <img src="<?= e(asset('img/paw-logo.png')) ?>" alt="Pet Care Logo" width="40">
            <strong>Pet Care &amp; Adoption Network<?= e($roleLabel) ?></strong>
        </a>
    </div>
    <nav>
        <span>Welcome, <?= e($authUser['name'] ?? 'User') ?> |</span>
        <a href="<?= e(url($dashRoute)) ?>">Dashboard</a> |
        <?php if (($authUser['role'] ?? '') !== 'manager'): ?>
            <a href="<?= e(url($msgRoute)) ?>">Inbox<?php if (!empty($unreadCount)): ?><span class="badge-unread"><?= (int)$unreadCount ?></span><?php endif; ?></a> |
        <?php endif; ?>
        <a href="<?= e(url('home')) ?>">Public Site</a> |
        <form method="POST" action="<?= e(url('logout')) ?>" class="nav-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="nav-logout-btn">Logout</button>
        </form>
    </nav>
</header>
<hr>
