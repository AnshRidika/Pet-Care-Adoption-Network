<?php
$pageTitle = 'Donate';
$roleCss = 'donation.css';
$pageScripts = ['donation.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Support Animal Rescue</h2>
        <p>Every donation directly helps verified shelters feed, vaccinate, and heal stray animals. <em>(Simulated gateway for academic demo — SSLCommerz sandbox ready.)</em></p>

        <form action="<?= e(url('donation')) ?>" method="POST" onsubmit="return validateDonation()" novalidate>
            <?= csrf_field() ?>
            <fieldset>
                <legend>Donation Details</legend>

                <label for="shelterId">Select Verified Shelter:</label>
                <select id="shelterId" name="shelter_id" required>
                    <option value="">-- Choose a Shelter --</option>
                    <?php foreach ($shelters as $sh): ?>
                        <option value="<?= (int)$sh['id'] ?>" <?= (string)($old['shelter_id'] ?? '') === (string)$sh['id'] ? 'selected' : '' ?>>
                            <?= e($sh['org_name']) ?> (<?= e($sh['city']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['shelter_id'])): ?><small class="field-error"><?= e($errors['shelter_id']) ?></small><?php endif; ?>

                <label for="donorName">Your Name:</label>
                <input type="text" id="donorName" name="donor_name" value="<?= old($old, 'donor_name') ?>" placeholder="Enter your name">
                <?php if (isset($errors['donor_name'])): ?><small class="field-error"><?= e($errors['donor_name']) ?></small><?php endif; ?>

                <label for="donorEmail">Email Address (for receipt):</label>
                <input type="email" id="donorEmail" name="donor_email" value="<?= old($old, 'donor_email') ?>" placeholder="you@example.com" required>
                <?php if (isset($errors['donor_email'])): ?><small class="field-error"><?= e($errors['donor_email']) ?></small><?php endif; ?>

                <div class="form-checkbox-wrapper">
                    <input type="checkbox" id="isAnonymous" name="is_anonymous" value="1" <?= !empty($old['is_anonymous']) ? 'checked' : '' ?>>
                    <label for="isAnonymous">Make my donation anonymous on the shelter's donor list</label>
                </div>

                <label for="donationAmount">Amount (BDT — minimum ৳10):</label>
                <input type="number" id="donationAmount" name="amount" min="10" step="1" value="<?= old($old, 'amount') ?>" placeholder="e.g. 500" required>
                <?php if (isset($errors['amount'])): ?><small class="field-error"><?= e($errors['amount']) ?></small><?php endif; ?>
            </fieldset>

            <button type="submit">Complete Donation (Simulated)</button>
        </form>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
