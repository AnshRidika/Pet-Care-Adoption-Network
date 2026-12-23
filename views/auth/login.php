<?php
$pageTitle = 'Login';
$roleCss = 'auth.css';
$pageScripts = ['login.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Login to Your Account</h2>
        <p>Please enter your credentials to access your dashboard.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="flash flash-error"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form action="<?= e(url('login')) ?>" method="POST" onsubmit="return validateLogin()" novalidate>
            <?= csrf_field() ?>
            <fieldset>
                <legend>Account Credentials</legend>

                <label for="userEmail">Email Address:</label><br>
                <input type="email" id="userEmail" name="email" value="<?= old($old, 'email') ?>" placeholder="Enter your email" required>
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
                <br><br>

                <label for="userPassword">Password:</label><br>
                <input type="password" id="userPassword" name="password" placeholder="Enter your password" required>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>
                <br><br>

                <label for="userRole">Login As (Optional):</label><br>
                <select id="userRole" name="role">
                    <option value="">-- Auto-detect Role --</option>
                    <?php foreach (['owner' => 'Pet Owner', 'vet' => 'Vet / Groomer', 'shelter' => 'Shelter / NGO', 'manager' => 'Platform Manager'] as $rv => $rl): ?>
                        <option value="<?= e($rv) ?>" <?= ($old['role'] ?? '') === $rv ? 'selected' : '' ?>><?= e($rl) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['role'])): ?><small class="field-error"><?= e($errors['role']) ?></small><?php endif; ?>
                <br><br>

                <input type="checkbox" id="rememberMe" name="remember" value="1">
                <label for="rememberMe">Remember me for 30 days</label>
            </fieldset>

            <button type="submit">Login</button>
            <input type="reset" value="Clear Form">
        </form>

        <hr>
        <p>Don't have an account? <a href="<?= e(url('register')) ?>">Register here</a></p>
        <p>Want to browse pets first? <a href="<?= e(url('home')) ?>">Visit Public Page</a></p>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
