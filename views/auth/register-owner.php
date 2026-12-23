<?php
$pageTitle = 'Owner Registration';
$roleCss = 'auth.css';
$pageScripts = ['register-owner.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Pet Owner Registration</h2>
        <p>Create your account to manage your pets and book appointments.</p>

        <form action="<?= e(url('register-owner')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateOwner()" novalidate>
            <?= csrf_field() ?>
            <fieldset>
                <legend>Account Credentials</legend>

                <label for="ownerName">Full Name:</label><br>
                <input type="text" id="ownerName" name="name" value="<?= old($old, 'name') ?>" placeholder="Enter your full name" required>
                <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>

                <label for="ownerEmail">Email Address:</label><br>
                <input type="email" id="ownerEmail" name="email" value="<?= old($old, 'email') ?>" placeholder="example@mail.com" required>
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>

                <label for="ownerPhone">Phone Number:</label><br>
                <input type="tel" id="ownerPhone" name="phone" value="<?= old($old, 'phone') ?>" placeholder="01XXXXXXXXX" required>
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= e($errors['phone']) ?></small><?php endif; ?>

                <label for="ownerPassword">Password:</label><br>
                <input type="password" id="ownerPassword" name="password" placeholder="8+ chars, upper, lower &amp; special" required>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>

                <label>Gender:</label><br>
                <input type="radio" id="genderMale" name="gender" value="Male" <?= ($old['gender'] ?? '') === 'Male' ? 'checked' : '' ?>>
                <label for="genderMale">Male</label>
                <input type="radio" id="genderFemale" name="gender" value="Female" <?= ($old['gender'] ?? '') === 'Female' ? 'checked' : '' ?>>
                <label for="genderFemale">Female</label>
                <?php if (isset($errors['gender'])): ?><small class="field-error"><?= e($errors['gender']) ?></small><?php endif; ?>
            </fieldset>

            <fieldset>
                <legend>Location Details</legend>

                <label for="ownerAddress">Full Address:</label><br>
                <textarea id="ownerAddress" name="address" rows="3" placeholder="Enter your full address" required><?= old($old, 'address') ?></textarea>
                <?php if (isset($errors['address'])): ?><small class="field-error"><?= e($errors['address']) ?></small><?php endif; ?>

                <label for="ownerCity">City:</label><br>
                <select id="ownerCity" name="city" required>
                    <option value="">-- Select City --</option>
                    <?php foreach (['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'] as $c): ?>
                        <option value="<?= e($c) ?>" <?= ($old['city'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['city'])): ?><small class="field-error"><?= e($errors['city']) ?></small><?php endif; ?>
            </fieldset>

            <fieldset>
                <legend>Profile Picture (Optional)</legend>
                <label for="ownerPhoto">Upload Profile Photo (JPG/PNG/WEBP, max 2 MB):</label><br>
                <input type="file" id="ownerPhoto" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <?php if (isset($errors['photo'])): ?><small class="field-error"><?= e($errors['photo']) ?></small><?php endif; ?>
            </fieldset>

            <button type="submit">Create Account</button>
            <input type="reset" value="Clear Form">
        </form>

        <hr>
        <p>Already have an account? <a href="<?= e(url('login')) ?>">Login here</a></p>
        <p>Want to register a different role? <a href="<?= e(url('register')) ?>">Go back</a></p>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
