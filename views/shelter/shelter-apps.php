<?php
$pageTitle = 'Adoption Applications';
$roleCss = 'shelter.css';
$showBack = true;
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Adoption Applications</h1>
        <p>Approving an application automatically marks the animal as Adopted, rejects competing pending applications, and notifies all applicants.</p>

        <section>
            <h2>Applications List</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead>
                        <tr><th>Applicant</th><th>Pet</th><th>Phone</th><th>Status</th><th>Review</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$apps): ?>
                            <tr><td colspan="5" style="text-align:center;">No adoption applications received yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($apps as $a): ?>
                                <tr>
                                    <td><?= e($a['full_name']) ?></td>
                                    <td><?= e($a['pet_name']) ?> (<?= e($a['breed']) ?>)</td>
                                    <td><?= e($a['phone']) ?></td>
                                    <td><span class="status-pill <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
                                    <td><a href="<?= e(url('shelter-apps', ['id' => (int)$a['id']])) ?>">Review Details</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($selected !== null): ?>
            <section>
                <h2>Review Application — <?= e($selected['full_name']) ?> for <?= e($selected['pet_name']) ?></h2>
                <fieldset>
                    <legend>Applicant Details</legend>
                    <label>Applicant Name:</label>
                    <input type="text" value="<?= e($selected['full_name']) ?>" readonly>
                    <label>Email:</label>
                    <input type="text" value="<?= e($selected['applicant_email']) ?>" readonly>
                    <label>Phone:</label>
                    <input type="text" value="<?= e($selected['phone']) ?>" readonly>
                    <label>Address:</label>
                    <textarea rows="2" readonly><?= e($selected['address']) ?></textarea>
                    <label>Reason for Adoption:</label>
                    <textarea rows="3" readonly><?= e($selected['reason']) ?></textarea>
                </fieldset>

                <?php if ($selected['status'] === 'pending'): ?>
                    <form method="POST" action="<?= e(url('shelter-app-decide')) ?>" class="inline-form" onsubmit="return confirm('Approve this application? Competing pending applications will be rejected.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
                        <button type="submit" name="decision" value="approve">Approve Adoption</button>
                    </form>
                    <form method="POST" action="<?= e(url('shelter-app-decide')) ?>" class="inline-form" onsubmit="return confirm('Reject this application?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
                        <button type="submit" name="decision" value="reject">Reject Application</button>
                    </form>
                <?php else: ?>
                    <p>Decision already recorded: <span class="status-pill <?= e($selected['status']) ?>"><?= e($selected['status']) ?></span></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
