<?php
$pageTitle = 'Shelter Medical Logs';
$roleCss = 'shelter.css';
$showBack = true;
$pageScripts = ['filter-shelter-medical.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Shelter Medical Logs</h1>

        <section>
            <form id="shelterMedicalFilterForm" action="<?= e(url('shelter-medical')) ?>" method="GET">
                <input type="hidden" name="page" value="shelter-medical">
                <label for="searchAnimal">Search by Animal Name, ID, Treatment, or Vet:</label>
                <input type="text" id="searchAnimal" name="q" value="<?= e($q) ?>" placeholder="e.g. Bruno, Rabies, 1">
                <button type="submit">Search</button>
            </form>
        </section>

        <section>
            <h2>Medical History Table</h2>
            <div class="table-scroll">
                <table id="medicalTable" border="1">
                    <thead><tr><th>Date</th><th>Animal (#ID)</th><th>Treatment</th><th>Vet Name</th><th>Notes</th></tr></thead>
                    <tbody id="shelterMedicalBody">
                        <?php if (!$logs): ?>
                            <tr><td colspan="5" style="text-align:center;">No medical logs found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $lg): ?>
                                <tr>
                                    <td><?= e($lg['log_date']) ?></td>
                                    <td><?= e($lg['animal_name']) ?> (#<?= (int)$lg['listing_id'] ?>)</td>
                                    <td><?= e($lg['treatment']) ?></td>
                                    <td><?= e($lg['vet_name']) ?></td>
                                    <td><?= e($lg['notes'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2>Add Medical Log Entry</h2>
            <form action="<?= e(url('shelter-medical')) ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>New Log Entry</legend>
                    <label for="logAnimal">Animal:</label>
                    <select id="logAnimal" name="listing_id" required>
                        <option value="">-- Choose Animal --</option>
                        <?php foreach ($animals as $a): ?>
                            <option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?> (#<?= (int)$a['id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['listing_id'])): ?><small class="field-error"><?= e($errors['listing_id']) ?></small><?php endif; ?>

                    <label for="logTreatment">Treatment / Vaccine:</label>
                    <input type="text" id="logTreatment" name="treatment" value="<?= old($old, 'treatment') ?>" required>
                    <?php if (isset($errors['treatment'])): ?><small class="field-error"><?= e($errors['treatment']) ?></small><?php endif; ?>

                    <label for="logVet">Veterinarian Name:</label>
                    <input type="text" id="logVet" name="vet_name" value="<?= old($old, 'vet_name') ?>" required>
                    <?php if (isset($errors['vet_name'])): ?><small class="field-error"><?= e($errors['vet_name']) ?></small><?php endif; ?>

                    <label for="logDate">Date:</label>
                    <input type="date" id="logDate" name="log_date" value="<?= old($old, 'log_date', date('Y-m-d')) ?>" required>

                    <label for="logNotes">Notes:</label>
                    <textarea id="logNotes" name="notes" rows="2"><?= old($old, 'notes') ?></textarea>
                </fieldset>
                <button type="submit">Add Medical Log</button>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
