<?php
$pageTitle = 'Donations Summary';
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

        <h1>Donations &amp; Expense Summary</h1>

        <section>
            <h2>Financial Overview</h2>
            <p><strong>Total Raised:</strong> ৳<?= e(number_format((float)$raised, 2)) ?></p>
            <p><strong>Medical &amp; Care Expenses:</strong> ৳<?= e(number_format((float)$spent, 2)) ?></p>
            <p><strong>Available Balance:</strong> ৳<?= e(number_format((float)$balance, 2)) ?></p>
        </section>

        <section>
            <h2>Recent Donations</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead><tr><th>Date</th><th>Donor</th><th>Ref</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (!$donations): ?>
                            <tr><td colspan="5" style="text-align:center;">No donations received yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($donations as $d): ?>
                                <tr>
                                    <td><?= e(substr((string)$d['created_at'], 0, 10)) ?></td>
                                    <td><?= e((int)$d['is_anonymous'] === 1 ? 'Anonymous' : $d['donor_name']) ?></td>
                                    <td><code><?= e($d['transaction_ref']) ?></code></td>
                                    <td>৳<?= e(number_format((float)$d['amount'], 2)) ?></td>
                                    <td><span class="status-pill <?= e($d['status']) ?>"><?= e($d['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2>Record Care / Medical Expense</h2>
            <form action="<?= e(url('shelter-donations')) ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Add Expense</legend>
                    <label for="expTitle">Expense Title:</label>
                    <input type="text" id="expTitle" name="title" value="<?= old($old, 'title') ?>" placeholder="e.g. Rabies vaccines for 10 puppies" required>
                    <?php if (isset($errors['title'])): ?><small class="field-error"><?= e($errors['title']) ?></small><?php endif; ?>

                    <label for="expAmount">Amount (BDT):</label>
                    <input type="number" id="expAmount" name="amount" min="1" step="0.01" value="<?= old($old, 'amount') ?>" required>
                    <?php if (isset($errors['amount'])): ?><small class="field-error"><?= e($errors['amount']) ?></small><?php endif; ?>

                    <label for="expDate">Date Spent:</label>
                    <input type="date" id="expDate" name="spent_on" value="<?= old($old, 'spent_on', date('Y-m-d')) ?>" required>
                </fieldset>
                <button type="submit">Record Expense</button>
            </form>

            <?php if ($expenses): ?>
                <h3>Recorded Expenses</h3>
                <div class="table-scroll">
                    <table border="1">
                        <thead><tr><th>Date</th><th>Title</th><th>Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($expenses as $ex): ?>
                                <tr>
                                    <td><?= e($ex['spent_on']) ?></td>
                                    <td><?= e($ex['title']) ?></td>
                                    <td>৳<?= e(number_format((float)$ex['amount'], 2)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
