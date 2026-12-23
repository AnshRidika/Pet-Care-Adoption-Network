<?php
$pageTitle = 'Vet Registration';
$roleCss = 'auth.css';
$pageScripts = ['register-vet.js'];
$selectedServices = is_array($old['services'] ?? null) ? $old['services'] : [];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Vet / Groomer Registration</h2>
        <p>Submit your clinic details and medical license for Platform Manager verification.</p>

        <form action="<?= e(url('register-vet')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateVet()" novalidate>
            <?= csrf_field() ?>
            <fieldset>
                <legend>Account Credentials</legend>

                <label for="vetName">Full Name:</label><br>
                <input type="text" id="vetName" name="name" value="<?= old($old, 'name') ?>" placeholder="e.g. Dr. Karim" required>
                <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>

                <label for="vetEmail">Email Address:</label><br>
                <input type="email" id="vetEmail" name="email" value="<?= old($old, 'email') ?>" placeholder="vet@clinic.com" required>
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>

                <label for="vetPhone">Phone Number:</label><br>
                <input type="tel" id="vetPhone" name="phone" value="<?= old($old, 'phone') ?>" placeholder="01XXXXXXXXX" required>
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= e($errors['phone']) ?></small><?php endif; ?>

                <label for="vetPassword">Password:</label><br>
                <input type="password" id="vetPassword" name="password" placeholder="8+ chars, upper, lower &amp; special" required>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>

                <label>Gender:</label><br>
                <input type="radio" id="vetMale" name="gender" value="Male" <?= ($old['gender'] ?? '') === 'Male' ? 'checked' : '' ?>>
                <label for="vetMale">Male</label>
                <input type="radio" id="vetFemale" name="gender" value="Female" <?= ($old['gender'] ?? '') === 'Female' ? 'checked' : '' ?>>
                <label for="vetFemale">Female</label>
                <?php if (isset($errors['gender'])): ?><small class="field-error"><?= e($errors['gender']) ?></small><?php endif; ?>
            </fieldset>

            <fieldset>
                <legend>Clinic &amp; License Verification</legend>

                <label for="clinicName">Clinic Name:</label><br>
                <input type="text" id="clinicName" name="clinic_name" value="<?= old($old, 'clinic_name') ?>" placeholder="Enter clinic name" required>
                <?php if (isset($errors['clinic_name'])): ?><small class="field-error"><?= e($errors['clinic_name']) ?></small><?php endif; ?>

                <label for="vetAddress">Clinic Address:</label><br>
                <textarea id="vetAddress" name="address" rows="3" required><?= old($old, 'address') ?></textarea>
                <?php if (isset($errors['address'])): ?><small class="field-error"><?= e($errors['address']) ?></small><?php endif; ?>

                <label for="vetCity">City:</label><br>
                <select id="vetCity" name="city" required>
                    <?php foreach (['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'] as $c): ?>
                        <option value="<?= e($c) ?>" <?= ($old['city'] ?? 'Dhaka') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['city'])): ?><small class="field-error"><?= e($errors['city']) ?></small><?php endif; ?>

                <label>Services Offered:</label><br>
                <?php foreach (['Grooming', 'Vaccination', 'Surgery', 'Checkup'] as $srv): ?>
                    <input type="checkbox" id="srv_<?= e($srv) ?>" name="services[]" value="<?= e($srv) ?>" <?= in_array($srv, $selectedServices, true) ? 'checked' : '' ?>>
                    <label for="srv_<?= e($srv) ?>"><?= e($srv) ?></label>
                <?php endforeach; ?>

                <label for="regNumber">Medical License / Registration Number:</label><br>
                <input type="text" id="regNumber" name="reg_number" value="<?= old($old, 'reg_number') ?>" placeholder="e.g. BVC-2026-1001" required>
                <?php if (isset($errors['reg_number'])): ?><small class="field-error"><?= e($errors['reg_number']) ?></small><?php endif; ?>

                <label for="vetLicense">Upload Medical License (PDF/JPG/PNG/WEBP, max 5 MB):</label><br>
                <input type="file" id="vetLicense" name="license" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                <?php if (isset($errors['license'])): ?><small class="field-error"><?= e($errors['license']) ?></small><?php endif; ?>
            </fieldset>

            <button type="submit">Submit Vet Registration</button>
            <input type="reset" value="Clear Form">
        </form>

        <hr>
        <p>Already have an account? <a href="<?= e(url('login')) ?>">Login here</a></p>
        <p>Want to register a different role? <a href="<?= e(url('register')) ?>">Go back</a></p>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
