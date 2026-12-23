<?php
$pageTitle = 'Foster Homes';
$roleCss = 'shelter.css';
$showBack = true;
$pageScripts = ['shelter-foster.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Foster Home Placements</h1>

        <section>
            <h2>Active &amp; Past Placements</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead><tr><th>Animal</th><th>Foster Family</th><th>Location</th><th>Start Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (!$fosters): ?>
                            <tr><td colspan="5" style="text-align:center;">No foster placements recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($fosters as $f): ?>
                                <tr>
                                    <td><?= e($f['animal_name']) ?> (<?= e($f['breed']) ?>)</td>
                                    <td><?= e($f['foster_name']) ?></td>
                                    <td><?= e($f['location']) ?></td>
                                    <td><?= e($f['start_date']) ?></td>
                                    <td><span class="status-pill <?= e($f['status']) ?>"><?= e($f['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2>Assign New Foster Home</h2>
            <form action="<?= e(url('shelter-foster')) ?>" method="POST" onsubmit="return validateFoster()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Foster Assignment</legend>
                    <label for="selectAnimal">Animal:</label>
                    <select id="selectAnimal" name="listing_id" required>
                        <option value="">-- Choose Animal --</option>
                        <?php foreach ($animals as $a): ?>
                            <option value="<?= (int)$a['id'] ?>" <?= (string)($old['listing_id'] ?? '') === (string)$a['id'] ? 'selected' : '' ?>>
                                <?= e($a['name']) ?> (<?= e($a['breed']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['listing_id'])): ?><small class="field-error"><?= e($errors['listing_id']) ?></small><?php endif; ?>

                    <label for="fosterName">Foster Family / Caregiver Name:</label>
                    <input type="text" id="fosterName" name="foster_name" value="<?= old($old, 'foster_name') ?>" required>
                    <?php if (isset($errors['foster_name'])): ?><small class="field-error"><?= e($errors['foster_name']) ?></small><?php endif; ?>

                    <label for="fosterLocation">Location:</label>
                    <input type="text" id="fosterLocation" name="location" value="<?= old($old, 'location') ?>" required>
                    <?php if (isset($errors['location'])): ?><small class="field-error"><?= e($errors['location']) ?></small><?php endif; ?>

                    <label for="startDate">Start Date:</label>
                    <input type="date" id="startDate" name="start_date" value="<?= old($old, 'start_date', date('Y-m-d')) ?>">
                </fieldset>
                <button type="submit">Assign Foster</button>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
