<?php
$pageTitle = $shelter['org_name'];
$roleCss = 'public.css';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>

    <section>
        <h2><?= e($shelter['org_name']) ?></h2>
        <p><em>"<?= e($shelter['bio'] ?: 'Rescuing, healing, and finding loving homes.') ?>"</em></p>
        <p style="margin-bottom: 12px;">
            <?= e($shelter['address']) ?>, <?= e($shelter['city']) ?> &bull;
            Phone: <?= e($shelter['phone']) ?> &bull;
            <span class="star-rating">&#9733; <?= e($shelter['avg_rating']) ?></span> (<?= (int)$shelter['review_count'] ?> reviews)
        </p>
        <div style="text-align:center;">
            <a href="<?= e(url('donation', ['shelter_id' => (int)$shelter['id']])) ?>" class="btn-link">Donate to <?= e($shelter['org_name']) ?></a>
            <a href="<?= e(url('home')) ?>" class="btn-link btn-secondary">Back Home</a>
        </div>
    </section>

    <section>
        <h2>Animals Available for Adoption</h2>
        <div style="display: flex; gap: 20px; flex-wrap: wrap;">
            <?php if (!$animals): ?>
                <div class="empty-state" style="grid-column:1 / -1;"><p>No animals currently available.</p></div>
            <?php else: ?>
                <?php foreach ($animals as $pet): ?>
                    <article>
                        <img src="<?= e(upload_url($pet['photo'] ?? null, 'img/bruno.jpg')) ?>" alt="<?= e($pet['name']) ?>" width="150" height="150">
                        <h3><?= e($pet['name']) ?> (<?= e(ucfirst((string)$pet['species'])) ?>)</h3>
                        <p><strong>Breed:</strong> <?= e($pet['breed']) ?> | <strong>Age:</strong> <?= e($pet['age']) ?> yrs | <strong>Gender:</strong> <?= e($pet['gender']) ?></p>
                        <p><?= e($pet['health']) ?></p>
                        <a href="<?= e(url((!empty($authUser) && $authUser['role'] === 'owner') ? 'owner-adopt' : 'login', (!empty($authUser) && $authUser['role'] === 'owner') ? ['listing_id' => (int)$pet['id']] : [])) ?>">
                            <button type="button"><?= (!empty($authUser) && $authUser['role'] === 'owner') ? 'Apply to Adopt' : 'Login to Adopt' ?></button>
                        </a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section>
        <h2>Success Stories</h2>
        <div style="display: flex; gap: 20px; flex-wrap: wrap;">
            <?php if (!$stories): ?>
                <div class="empty-state" style="grid-column:1 / -1;"><p>No success stories published yet.</p></div>
            <?php else: ?>
                <?php foreach ($stories as $st): ?>
                    <article style="background:#fff; padding:20px; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.05);">
                        <img src="<?= e(upload_url($st['photo'] ?? null, 'img/success-story-1.jpg')) ?>" alt="<?= e($st['pet_name']) ?>" width="150" height="150">
                        <h3><?= e($st['pet_name']) ?></h3>
                        <p><em>"<?= e($st['quote']) ?>"</em> — <?= e($st['adopter_name']) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section>
        <h2>Reviews</h2>
        <?php if (!$reviews): ?>
            <div class="empty-state"><p>No reviews yet.</p></div>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <article style="margin-bottom:14px; text-align:left; background:#fff; padding:20px; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.05);">
                    <p><span class="star-rating"><?= str_repeat('&#9733;', (int)$rev['rating']) ?></span> — <strong><?= e($rev['reviewer_name']) ?></strong></p>
                    <p><?= e($rev['comment']) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
