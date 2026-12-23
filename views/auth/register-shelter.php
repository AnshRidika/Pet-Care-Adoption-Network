<?php
$pageTitle = 'Shelter Registration';
$roleCss = 'auth.css';
$pageScripts = ['register-shelter.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Shelter / NGO Registration</h2>
        <p>Register your rescue organization for verification by our Platform Manager.</p>

        <form action="<?= e(url('register-shelter')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateShelter()" novalidate>
            <?= csrf_field() ?>
            <fieldset>
                <legend>Organization Credentials</legend>

                <label for="shelterName">Organization Name:</label><br>
                <input type="text" id="shelterName" name="org_name" value="<?= old($old, 'org_name') ?>" placeholder="e.g. Happy Paws Shelter" required>
                <?php if (isset($errors['org_name'])): ?><small class="field-error"><?= e($errors['org_name']) ?></small><?php endif; ?>

                <label for="shelterEmail">Email Address:</label><br>
                <input type="email" id="shelterEmail" name="email" value="<?= old($old, 'email') ?>" placeholder="info@shelter.org" required>
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>

                <label for="shelterPhone">Phone Number:</label><br>
                <input type="tel" id="shelterPhone" name="phone" value="<?= old($old, 'phone') ?>" placeholder="01XXXXXXXXX" required>
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= e($errors['phone']) ?></small><?php endif; ?>

                <label for="shelterPassword">Password:</label><br>
                <input type="password" id="shelterPassword" name="password" placeholder="8+ chars, upper, lower &amp; special" required>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>
            </fieldset>

            <fieldset>
                <legend>Location &amp; Verification Documents</legend>

                <label for="shelterAddress">Full Address:</label><br>
                <textarea id="shelterAddress" name="address" rows="3" required><?= old($old, 'address') ?></textarea>
                <?php if (isset($errors['address'])): ?><small class="field-error"><?= e($errors['address']) ?></small><?php endif; ?>

                <label for="shelterCity">City:</label><br>
                <select id="shelterCity" name="city" required>
                    <option value="">-- Select City --</option>
                    <?php foreach (['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'] as $c): ?>
                        <option value="<?= e($c) ?>" <?= ($old['city'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['city'])): ?><small class="field-error"><?= e($errors['city']) ?></small><?php endif; ?>

                <label for="shelterReg">NGO / Trade Registration Number:</label><br>
                <input type="text" id="shelterReg" name="reg_number" value="<?= old($old, 'reg_number') ?>" placeholder="e.g. NGO-DHK-2026-001" required>
                <?php if (isset($errors['reg_number'])): ?><small class="field-error"><?= e($errors['reg_number']) ?></small><?php endif; ?>

                <label for="shelterDoc">Upload NGO / Trade Certificate (PDF/JPG/PNG/WEBP, max 5 MB):</label><br>
                <input type="file" id="shelterDoc" name="certificate" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                <?php if (isset($errors['certificate'])): ?><small class="field-error"><?= e($errors['certificate']) ?></small><?php endif; ?>

                <label for="shelterBio">About Your Shelter (Optional):</label><br>
                <textarea id="shelterBio" name="bio" rows="3" placeholder="Tell adopters about your mission..."><?= old($old, 'bio') ?></textarea>
                <?php if (isset($errors['bio'])): ?><small class="field-error"><?= e($errors['bio']) ?></small><?php endif; ?>
            </fieldset>

            <button type="submit">Submit Shelter Registration</button>
            <input type="reset" value="Clear Form">
        </form>

        <hr>
        <p>Already have an account? <a href="<?= e(url('login')) ?>">Login here</a></p>
        <p>Want to register a different role? <a href="<?= e(url('register')) ?>">Go back</a></p>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
