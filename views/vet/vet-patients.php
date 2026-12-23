<?php
$pageTitle = 'Patient Records';
$roleCss = 'vet.css';
$showBack = true;
$pageScripts = ['filter-vet-patients.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Patient Records</h1>
        <p>Search patients assigned to your clinic and review their medical history.</p>

        <section>
            <form id="vetPatientFilterForm" action="<?= e(url('vet-patients')) ?>" method="GET" class="filter-inline-form">
                <input type="hidden" name="page" value="vet-patients">
                <div class="filter-field">
                    <label for="searchPatient">Search by Pet Name or Owner Name:</label>
                    <input type="text" id="searchPatient" name="q" value="<?= e($q) ?>" placeholder="e.g. Bruno, Rahim">
                </div>
                <div class="filter-field">
                    <label for="filterSpecies">Species:</label>
                    <select id="filterSpecies" name="species">
                        <option value="all" <?= $species === 'all' ? 'selected' : '' ?>>All Species</option>
                        <option value="dog" <?= $species === 'dog' ? 'selected' : '' ?>>Dog</option>
                        <option value="cat" <?= $species === 'cat' ? 'selected' : '' ?>>Cat</option>
                        <option value="other" <?= $species === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <button type="submit">Search</button>
            </form>
        </section>

        <section>
            <h2>Recent Patients</h2>
            <div class="table-scroll">
                <table id="recentPatientsTable" border="1">
                    <thead>
                        <tr><th>Pet Name</th><th>Species / Breed</th><th>Owner</th><th>Last Visit</th><th>Actions</th></tr>
                    </thead>
                    <tbody id="recentPatientsBody">
                        <?php if (!$patients): ?>
                            <tr><td colspan="5" style="text-align:center;">No patients found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($patients as $p): ?>
                                <tr>
                                    <td><?= e($p['pet_name']) ?></td>
                                    <td><?= e(ucfirst((string)$p['species'])) ?> (<?= e($p['breed']) ?>)</td>
                                    <td><?= e($p['owner_name']) ?> (<?= e($p['owner_phone']) ?>)</td>
                                    <td><?= e($p['last_visit'] ?? '—') ?></td>
                                    <td>
                                        <a href="<?= e(url('vet-patients', ['pet_id' => (int)$p['pet_id']])) ?>">View History</a> |
                                        <a href="<?= e(url('vet-prescription', ['pet_id' => (int)$p['pet_id']])) ?>">Add Rx</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($selectedPet !== null): ?>
            <section>
                <h2>Medical History — <?= e($selectedPet['name']) ?> (Owner: <?= e($selectedPet['owner_name']) ?>)</h2>
                <div class="table-scroll">
                    <table border="1">
                        <thead><tr><th>Date</th><th>Type</th><th>Title</th><th>Dosage</th><th>Notes</th><th>File</th></tr></thead>
                        <tbody>
                            <?php if (!$history): ?>
                                <tr><td colspan="6">No records yet for <?= e($selectedPet['name']) ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td><?= e($h['visit_date']) ?></td>
                                        <td><?= e($h['record_type']) ?></td>
                                        <td><?= e($h['title']) ?></td>
                                        <td><?= e($h['dosage'] ?? '—') ?></td>
                                        <td><?= e($h['notes'] ?? '—') ?></td>
                                        <td>
                                            <?php if (!empty($h['file']) && (int)($h['vet_id'] ?? 0) === (int)($authUser['user_id'] ?? 0)): ?>
                                                <a href="<?= e(url('file', ['type' => 'prescription', 'id' => (int)$h['id']])) ?>">Download</a>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <a href="<?= e(url('vet-prescription', ['pet_id' => (int)$selectedPet['id']])) ?>" class="btn-link btn-small">+ Write Prescription</a>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
