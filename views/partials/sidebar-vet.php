<nav style="width: 200px;">
    <h3>Menu</h3>
    <ul>
        <li><a href="<?= e(url('vet-dashboard')) ?>">Dashboard</a></li>
        <li><a href="<?= e(url('vet-services')) ?>">Services &amp; Pricing</a></li>
        <li><a href="<?= e(url('vet-calendar')) ?>">Calendar &amp; Schedule</a></li>
        <li><a href="<?= e(url('vet-patients')) ?>">Patient Records</a></li>
        <li><a href="<?= e(url('vet-prescription')) ?>">Prescriptions</a></li>
        <li><a href="<?= e(url('vet-messages')) ?>">Messages</a></li>
        <?php if (!empty($showBack)): ?>
            <li><a href="javascript:history.back()">&larr; Go Back</a></li>
        <?php endif; ?>
    </ul>
</nav>
<div style="border-left: 1px solid #ccc;"></div>
