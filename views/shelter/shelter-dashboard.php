<?php
$pageTitle = 'Shelter Dashboard';
$roleCss = 'shelter.css';
$showBack = false;
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Shelter Dashboard — <?= e($profile['org_name'] ?? $authUser['name']) ?></h1>
        <p>Manage rescued animals, adoption applications, foster homes, and donations.</p>

        <section id="animals">
            <h2>Animals for Adoption</h2>
            <?php if (!$animals): ?>
                <div class="empty-state"><p>No animals currently listed as available.</p></div>
            <?php else: ?>
                <?php foreach ($animals as $a): ?>
                    <article>
                        <img src="<?= e(upload_url($a['photo'] ?? null, 'img/bruno.jpg')) ?>" alt="<?= e($a['name']) ?>" width="180" height="180">
                        <h3><?= e($a['name']) ?> (<?= e(ucfirst((string)$a['species'])) ?>)</h3>
                        <p><?= e($a['age']) ?> Years | <?= e($a['gender']) ?> | <?= e($a['health']) ?></p>
                        <a href="<?= e(url('shelter-edit-animal', ['id' => (int)$a['id']])) ?>" class="btn-link btn-small">Edit</a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <hr>

        <section id="intake">
            <h2>Intake &amp; Outcome Summary</h2>
            <table border="1">
                <thead>
                    <tr><th>Status</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <tr><td>Rescued (Intake)</td><td><?= (int)$outcomes['rescued'] ?></td></tr>
                    <tr><td>Adopted (Outcome)</td><td><?= (int)$outcomes['adopted'] ?></td></tr>
                    <tr><td>Currently in Shelter</td><td><?= (int)$outcomes['in_shelter'] ?></td></tr>
                </tbody>
            </table>
            <p>
                <a href="<?= e(url('file', ['type' => 'certificate', 'id' => (int)($authUser['user_id'] ?? 0)])) ?>" class="btn-link btn-small btn-secondary">View Our NGO Certificate</a>
                <a href="<?= e(url('shelter-profile', ['id' => (int)($authUser['user_id'] ?? 0)])) ?>" class="btn-link btn-small">View Public Shelter Profile</a>
            </p>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
