<?php
$pageTitle = 'Services & Pricing';
$roleCss = 'vet.css';
$showBack = true;
$pageScripts = ['vet-services.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Services &amp; Upfront Pricing</h1>
        <p>Pet owners see these exact fees beforehand when browsing vets and booking appointments.</p>

        <section>
            <h2>Current Services</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead>
                        <tr><th>Service Name</th><th>Duration</th><th>Price (BDT)</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$services): ?>
                            <tr><td colspan="4" style="text-align:center;">No services listed yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($services as $s): ?>
                                <tr>
                                    <td><?= e($s['name']) ?></td>
                                    <td><?= (int)$s['duration_min'] ?> min</td>
                                    <td><strong>৳<?= e(number_format((float)$s['price'], 2)) ?></strong></td>
                                    <td>
                                        <a href="<?= e(url('vet-editprice', ['id' => (int)$s['id']])) ?>"><button type="button" style="background:var(--primary-color);color:#fff;">Edit Price</button></a>
                                        <form method="POST" action="<?= e(url('vet-delete-service')) ?>" class="inline-form" onsubmit="return confirm('Delete this service?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                            <button type="submit" class="btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2>Add New Service</h2>
            <form action="<?= e(url('vet-services')) ?>" method="POST" onsubmit="return validateService()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Service Details</legend>

                    <label for="serviceName">Service Name:</label>
                    <input type="text" id="serviceName" name="name" value="<?= old($old, 'name') ?>" placeholder="e.g. Dental Scaling" required>
                    <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>

                    <label for="servicePrice">Price (BDT):</label>
                    <input type="number" id="servicePrice" name="price" min="0" step="1" value="<?= old($old, 'price') ?>" placeholder="e.g. 1200" required>
                    <?php if (isset($errors['price'])): ?><small class="field-error"><?= e($errors['price']) ?></small><?php endif; ?>

                    <label for="durationMin">Duration (Minutes):</label>
                    <select id="durationMin" name="duration_min">
                        <?php foreach (['15', '30', '45', '60'] as $d): ?>
                            <option value="<?= e($d) ?>" <?= ($old['duration_min'] ?? '30') === $d ? 'selected' : '' ?>><?= e($d) ?> min</option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
                <button type="submit">+ Add Service</button>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
