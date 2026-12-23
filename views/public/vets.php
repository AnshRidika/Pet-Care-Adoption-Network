<?php
$pageTitle = 'Find Vets & Fees';
$roleCss = 'public.css';
$pageScripts = ['filter-vets.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>

    <section>
        <h2>Find a Veterinarian &amp; View Upfront Fees</h2>
        <p>Compare verified clinics, services, upfront pricing, and ratings before booking an appointment.</p>

        <form id="vetFilterForm" action="<?= e(url('vets')) ?>" method="GET">
            <input type="hidden" name="page" value="vets">

            <label for="vetSearchQuery">Search by doctor name, clinic, or city:</label>
            <input type="text" id="vetSearchQuery" name="q" value="<?= e($q) ?>" placeholder="e.g. Karim, Banani, Dhaka">

            <select id="vetServiceFilter" name="service" aria-label="Filter by service">
                <option value="all" <?= $service === 'all' ? 'selected' : '' ?>>All Services</option>
                <?php foreach ($serviceNames as $sn): ?>
                    <option value="<?= e($sn) ?>" <?= $service === $sn ? 'selected' : '' ?>><?= e($sn) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Search</button>
        </form>
    </section>

    <section>
        <h2>Verified Veterinarians</h2>
        <div id="vetDirectoryGrid" style="display: flex; gap: 20px; flex-wrap: wrap;">
            <?php if (!$vets): ?>
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <h3>No veterinarians matched your search.</h3>
                </div>
            <?php else: ?>
                <?php foreach ($vets as $v): ?>
                    <article>
                        <h3><?= e($v['name']) ?></h3>
                        <p><strong>Clinic:</strong> <?= e($v['clinic_name']) ?> (<?= e($v['city']) ?>)</p>
                        <p>
                            <span class="star-rating">&#9733; <?= e($v['avg_rating']) ?></span>
                            (<?= (int)$v['review_count'] ?> reviews) |
                            <span class="status-pill <?= (int)$v['accepting_patients'] === 1 ? 'active' : 'suspended' ?>">
                                <?= (int)$v['accepting_patients'] === 1 ? 'Accepting Patients' : 'Paused' ?>
                            </span>
                        </p>
                        <?php if (!empty($v['services'])): ?>
                            <p><strong>Upfront Fees:</strong>
                                <?php
                                $parts = [];
                                foreach ($v['services'] as $s) {
                                    $parts[] = e($s['name']) . ' (৳' . e(number_format((float)$s['price'], 0)) . ')';
                                }
                                echo implode(', ', $parts);
                                ?>
                            </p>
                        <?php endif; ?>
                        <a href="<?= e(url('vet-profile', ['id' => (int)$v['id']])) ?>"><button type="button">View Profile &amp; Fees</button></a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
