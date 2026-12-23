<header>
    <div>
        <a href="<?= e(url('home')) ?>" class="header-logo-link">
            <img src="<?= e(asset('img/paw-logo.png')) ?>" alt="Pet Care Logo" width="50">
            <h1>Pet Care &amp; Adoption Network</h1>
        </a>
    </div>
    <nav>
        <a href="<?= e(url('home')) ?>">Home</a> |
        <a href="<?= e(url('vets')) ?>">Find Vets</a> |
        <a href="<?= e(url('donation')) ?>">Donate</a> |
        <?php if (!empty($authUser)): ?>
            <a href="<?= e(url(dashboard_route_for_role((string)$authUser['role']))) ?>">Dashboard</a> |
            <form method="POST" action="<?= e(url('logout')) ?>" class="nav-logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="nav-logout-btn">Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('login')) ?>">Login</a> |
            <a href="<?= e(url('register')) ?>">Register</a>
        <?php endif; ?>
    </nav>
</header>
<hr>
