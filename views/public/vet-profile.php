<?php
$pageTitle = $vet['name'] . ' — Vet Profile';
$roleCss = 'public.css';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>

    <section>
        <h2><?= e($vet['name']) ?></h2>
        <p><strong><?= e($vet['clinic_name']) ?></strong> &bull; <?= e($vet['address']) ?>, <?= e($vet['city']) ?></p>
        <p style="margin-bottom: 12px;">
            <span class="star-rating">&#9733; <?= e($vet['avg_rating']) ?></span>
            (<?= (int)$vet['review_count'] ?> review<?= (int)$vet['review_count'] === 1 ? '' : 's' ?>) &bull;
            Phone: <?= e($vet['phone']) ?> &bull;
            <span class="status-pill <?= (int)$vet['accepting_patients'] === 1 ? 'active' : 'suspended' ?>">
                <?= (int)$vet['accepting_patients'] === 1 ? 'Accepting New Patients' : 'Not Accepting Patients' ?>
            </span>
        </p>
        <?php if (!empty($vet['bio'])): ?>
            <p><?= e($vet['bio']) ?></p>
        <?php endif; ?>
        <div style="text-align:center;">
            <a href="<?= e(url((!empty($authUser) && $authUser['role'] === 'owner') ? 'owner-book' : 'login', (!empty($authUser) && $authUser['role'] === 'owner') ? ['vet_id' => (int)$vet['id']] : [])) ?>" class="btn-link">
                <?= (!empty($authUser) && $authUser['role'] === 'owner') ? 'Book Appointment' : 'Login to Book Appointment' ?>
            </a>
            <a href="<?= e(url('vets')) ?>" class="btn-link btn-secondary">Back to Vet Directory</a>
        </div>
    </section>

    <section>
        <h2>Services &amp; Upfront Fees</h2>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th>Service</th><th>Duration</th><th>Fee (BDT)</th></tr>
                </thead>
                <tbody>
                    <?php if (!$services): ?>
                        <tr><td colspan="3">No services listed yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td><?= e($s['name']) ?></td>
                                <td><?= (int)$s['duration_min'] ?> min</td>
                                <td><strong>৳<?= e(number_format((float)$s['price'], 2)) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Upcoming 7-Day Availability Preview</h2>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($days as $day): ?>
                            <th style="text-align:center;"><?= e($day['label']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($days as $day): ?>
                            <td style="vertical-align:top; text-align:center;">
                                <?php if (!empty($day['off_reason'])): ?>
                                    <span class="status-pill suspended"><?= e($day['off_reason']) ?></span>
                                <?php else: ?>
                                    <?php
                                    $availCount = count(array_filter($day['slots'], static fn(array $sl): bool => $sl['status'] === 'available'));
                                    ?>
                                    <p><strong><?= $availCount ?></strong> open slot<?= $availCount === 1 ? '' : 's' ?></p>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2>Patient Reviews</h2>
        <?php if (!$reviews): ?>
            <div class="empty-state"><p>No reviews yet.</p></div>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <article style="margin-bottom: 14px; text-align:left; background:#fff; padding:20px; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.05);">
                    <p><span class="star-rating"><?= str_repeat('&#9733;', (int)$rev['rating']) ?></span> — <strong><?= e($rev['reviewer_name']) ?></strong> (<?= e(substr((string)$rev['created_at'], 0, 10)) ?>)</p>
                    <p><?= e($rev['comment']) ?></p>
                    <?php if (!empty($authUser)): ?>
                        <form method="POST" action="<?= e(url('report')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="target_type" value="review">
                            <input type="hidden" name="target_id" value="<?= (int)$rev['id'] ?>">
                            <input type="hidden" name="reason" value="Flagged inappropriate review">
                            <input type="hidden" name="return_to" value="vet-profile">
                            <input type="hidden" name="return_id" value="<?= (int)$vet['id'] ?>">
                            <button type="submit" class="btn-secondary" style="padding:5px 12px;font-size:0.8rem;">Report Review</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
