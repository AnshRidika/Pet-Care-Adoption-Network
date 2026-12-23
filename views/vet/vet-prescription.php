<?php
$pageTitle = 'Add Prescription';
$roleCss = 'vet.css';
$showBack = true;
$pageScripts = ['vet-prescription.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Write Prescription / Medical Record</h1>
        <p>Records saved here are immediately visible to the pet owner and stored securely.</p>

        <section>
            <form action="<?= e(url('vet-prescription')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validatePrescription()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Clinical Record</legend>

                    <label for="selectPatient">Patient:</label>
                    <select id="selectPatient" name="pet_id" required>
                        <option value="">-- Select Patient --</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?= (int)$p['pet_id'] ?>" <?= (string)($old['pet_id'] ?? '') === (string)$p['pet_id'] ? 'selected' : '' ?>>
                                <?= e($p['pet_name']) ?> (<?= e($p['breed']) ?> — Owner: <?= e($p['owner_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['pet_id'])): ?><small class="field-error"><?= e($errors['pet_id']) ?></small><?php endif; ?>

                    <label for="visitDate">Date of Visit:</label>
                    <input type="date" id="visitDate" name="visit_date" value="<?= old($old, 'visit_date', date('Y-m-d')) ?>" required>
                    <?php if (isset($errors['visit_date'])): ?><small class="field-error"><?= e($errors['visit_date']) ?></small><?php endif; ?>

                    <label for="recordType">Record Type:</label>
                    <select id="recordType" name="record_type" required>
                        <?php foreach (['prescription', 'vaccination', 'treatment', 'checkup', 'surgery'] as $rt): ?>
                            <option value="<?= e($rt) ?>" <?= ($old['record_type'] ?? 'prescription') === $rt ? 'selected' : '' ?>><?= e(ucfirst($rt)) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="treatmentType">Treatment / Vaccine Name:</label>
                    <input type="text" id="treatmentType" name="title" value="<?= old($old, 'title') ?>" placeholder="e.g. Rabies Booster" required>
                    <?php if (isset($errors['title'])): ?><small class="field-error"><?= e($errors['title']) ?></small><?php endif; ?>

                    <label for="dosage">Dosage / Medicine Details:</label>
                    <input type="text" id="dosage" name="dosage" value="<?= old($old, 'dosage') ?>" placeholder="e.g. 1 tab twice daily for 5 days" required>
                    <?php if (isset($errors['dosage'])): ?><small class="field-error"><?= e($errors['dosage']) ?></small><?php endif; ?>

                    <label for="treatmentNotes">Clinical Notes / Diagnosis:</label>
                    <textarea id="treatmentNotes" name="notes" rows="4" required><?= old($old, 'notes') ?></textarea>
                    <?php if (isset($errors['notes'])): ?><small class="field-error"><?= e($errors['notes']) ?></small><?php endif; ?>

                    <label for="prescriptionFile">Scanned Prescription (Optional — PDF/JPG/PNG/WEBP, max 5 MB):</label>
                    <input type="file" id="prescriptionFile" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <?php if (isset($errors['file'])): ?><small class="field-error"><?= e($errors['file']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Save Medical Record</button>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
