<?php
$pageTitle = 'Calendar & Schedule';
$roleCss = 'vet.css';
$showBack = true;
$pageScripts = ['vet-calendar.js'];
$dayMap = ['sun' => '0', 'mon' => '1', 'tue' => '2', 'wed' => '3', 'thu' => '4', 'fri' => '5', 'sat' => '6'];
$dayLabels = ['0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday'];
$selectedDays = is_array($old['days'] ?? null) ? $old['days'] : [];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Calendar &amp; Availability Schedule</h1>
        <p>Set your working hours (09:00–17:00), pause bookings, or declare an emergency leave.</p>

        <section>
            <h2>Booking Status</h2>
            <form action="<?= e(url('vet-accepting')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="checkbox" id="acceptingPatients" name="accepting_patients" value="1" <?= (int)($profile['accepting_patients'] ?? 1) === 1 ? 'checked' : '' ?>>
                <label for="acceptingPatients">Accepting new patient appointments</label>
                <br>
                <button type="submit">Save Status</button>
            </form>
        </section>

        <section>
            <h2>Set Recurring Weekly Schedule</h2>
            <form action="<?= e(url('vet-calendar')) ?>" method="POST" onsubmit="return validateSchedule()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Weekly Working Hours (Max 7-Day Span, 09:00–17:00)</legend>

                    <label for="scheduleStartDate">Effective From (Tomorrow onwards):</label>
                    <input type="date" id="scheduleStartDate" name="effective_from" value="<?= old($old, 'effective_from') ?>" required>
                    <?php if (isset($errors['effective_from'])): ?><small class="field-error"><?= e($errors['effective_from']) ?></small><?php endif; ?>

                    <label for="scheduleEndDate">Effective To (Max end of next month):</label>
                    <input type="date" id="scheduleEndDate" name="effective_to" value="<?= old($old, 'effective_to') ?>" required>
                    <?php if (isset($errors['effective_to'])): ?><small class="field-error"><?= e($errors['effective_to']) ?></small><?php endif; ?>

                    <label for="startTime">Start Time (09:00–17:00):</label>
                    <input type="time" id="startTime" name="start_time" value="<?= old($old, 'start_time', '09:00') ?>" required>
                    <?php if (isset($errors['start_time'])): ?><small class="field-error"><?= e($errors['start_time']) ?></small><?php endif; ?>

                    <label for="endTime">End Time (09:00–17:00):</label>
                    <input type="time" id="endTime" name="end_time" value="<?= old($old, 'end_time', '17:00') ?>" required>
                    <?php if (isset($errors['end_time'])): ?><small class="field-error"><?= e($errors['end_time']) ?></small><?php endif; ?>

                    <label for="slotMinutes">Slot Duration:</label>
                    <select id="slotMinutes" name="slot_minutes">
                        <?php foreach (['15', '30', '45', '60'] as $sm): ?>
                            <option value="<?= e($sm) ?>" <?= ($old['slot_minutes'] ?? '30') === $sm ? 'selected' : '' ?>><?= e($sm) ?> minutes</option>
                        <?php endforeach; ?>
                    </select>

                    <label>Available Days:</label>
                    <?php foreach ($dayMap as $htmlId => $dow): ?>
                        <input type="checkbox" id="<?= e($htmlId) ?>" name="days[]" value="<?= e($dow) ?>" <?= in_array($dow, $selectedDays, true) ? 'checked' : '' ?>>
                        <label for="<?= e($htmlId) ?>"><?= e(ucfirst($htmlId)) ?></label>
                    <?php endforeach; ?>
                    <?php if (isset($errors['days'])): ?><small class="field-error"><?= e($errors['days']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Save Weekly Schedule</button>
            </form>
        </section>

        <section>
            <h2>Declare Emergency Leave</h2>
            <p>Declaring an emergency leave automatically cancels all booked appointments on that date and sends system notifications to affected owners.</p>
            <form action="<?= e(url('vet-emergency')) ?>" method="POST" onsubmit="return confirm('Cancel all booked appointments on the selected date?');">
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Emergency Closure</legend>
                    <label for="emergencyDate">Date:</label>
                    <input type="date" id="emergencyDate" name="leave_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>

                    <label for="emergencyReason">Reason:</label>
                    <input type="text" id="emergencyReason" name="reason" placeholder="e.g. Urgent family medical emergency" required>
                </fieldset>
                <button type="submit" class="btn-danger">Declare Emergency Leave</button>
            </form>
        </section>

        <section>
            <h2>Active Schedules &amp; Leaves</h2>
            <div class="table-scroll">
                <table border="1">
                    <thead><tr><th>Day</th><th>Hours</th><th>Slot</th><th>Effective Range</th></tr></thead>
                    <tbody>
                        <?php if (!$schedules): ?>
                            <tr><td colspan="4">No schedules configured.</td></tr>
                        <?php else: ?>
                            <?php foreach ($schedules as $sc): ?>
                                <tr>
                                    <td><?= e($dayLabels[(string)$sc['day_of_week']] ?? $sc['day_of_week']) ?></td>
                                    <td><?= e(substr((string)$sc['start_time'], 0, 5)) ?> – <?= e(substr((string)$sc['end_time'], 0, 5)) ?></td>
                                    <td><?= (int)$sc['slot_minutes'] ?> min</td>
                                    <td><?= e($sc['effective_from']) ?> to <?= e($sc['effective_to']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($leaves): ?>
                <h3>Recorded Leaves</h3>
                <div class="table-scroll">
                    <table border="1">
                        <thead><tr><th>Date</th><th>Reason</th><th>Emergency?</th></tr></thead>
                        <tbody>
                            <?php foreach ($leaves as $lv): ?>
                                <tr>
                                    <td><?= e($lv['leave_date']) ?></td>
                                    <td><?= e($lv['reason'] ?? '—') ?></td>
                                    <td><?= (int)$lv['is_emergency'] === 1 ? 'Yes' : 'No' ?></td>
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
