<?php
$pageTitle = 'Vet Dashboard';
$roleCss = 'vet.css';
$showBack = false;
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Welcome, <?= e($authUser['name'] ?? 'Doctor') ?>!</h1>
        <p><?= e($profile['clinic_name'] ?? 'Veterinary Clinic') ?> &bull; Status:
            <span class="status-pill <?= (int)($profile['accepting_patients'] ?? 1) === 1 ? 'active' : 'suspended' ?>">
                <?= (int)($profile['accepting_patients'] ?? 1) === 1 ? 'Accepting Patients' : 'Bookings Paused' ?>
            </span>
        </p>

        <section>
            <h2>Quick Overview</h2>
            <ul>
                <li><span>Appointments Today</span><strong><?= (int)$stats['today'] ?></strong></li>
                <li><span>Upcoming This Week</span><strong><?= (int)$stats['this_week'] ?></strong></li>
                <li><span>Completed Visits</span><strong><?= (int)$stats['completed'] ?></strong></li>
            </ul>
        </section>

        <section>
            <h2>Services &amp; Upfront Fees</h2>
            <ul>
                <?php if (!$services): ?>
                    <li>No services added yet. <a href="<?= e(url('vet-services')) ?>">Add Services</a></li>
                <?php else: ?>
                    <?php foreach ($services as $s): ?>
                        <li>
                            <span><?= e($s['name']) ?> (<?= (int)$s['duration_min'] ?> min)</span>
                            <strong>৳<?= e(number_format((float)$s['price'], 2)) ?></strong>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
            <a href="<?= e(url('vet-services')) ?>" class="btn-link btn-small">Manage Services</a>
        </section>

        <section>
            <h2>Upcoming Appointments (Next 30 Days)</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Pet</th>
                            <th>Owner</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$appointments): ?>
                            <tr><td colspan="7" style="text-align:center;">No upcoming appointments.</td></tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $a): ?>
                                <tr>
                                    <td><?= e($a['appt_date']) ?></td>
                                    <td><?= e(substr((string)$a['start_time'], 0, 5)) ?></td>
                                    <td><a href="<?= e(url('vet-patients', ['pet_id' => (int)$a['pet_id']])) ?>"><?= e($a['pet_name']) ?></a></td>
                                    <td><?= e($a['owner_name']) ?></td>
                                    <td><?= e($a['service_name'] ?? '—') ?></td>
                                    <td><span class="status-pill <?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
                                    <td>
                                        <?php if ($a['status'] === 'booked'): ?>
                                            <form method="POST" action="<?= e(url('vet-appointment-status')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn-success" style="padding:5px 10px;font-size:0.8rem;margin:0;">Complete</button>
                                            </form>
                                            <form method="POST" action="<?= e(url('vet-appointment-status')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                                <input type="hidden" name="status" value="no_show">
                                                <button type="submit" class="btn-secondary" style="padding:5px 10px;font-size:0.8rem;margin:0;">No-Show</button>
                                            </form>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
