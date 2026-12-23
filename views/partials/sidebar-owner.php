<nav style="width: 200px;">
    <h3>Menu</h3>
    <ul>
        <li><a href="<?= e(url('owner-dashboard')) ?>">Dashboard</a></li>
        <li><a href="<?= e(url('owner-pets')) ?>">My Pets</a></li>
        <li><a href="<?= e(url('owner-medical')) ?>">Medical Records</a></li>
        <li><a href="<?= e(url('owner-book')) ?>">Book Appointment</a></li>
        <li><a href="<?= e(url('owner-lost')) ?>">Lost Pet Alert</a></li>
        <li><a href="<?= e(url('owner-adopt')) ?>">Adopt a Pet</a></li>
        <li><a href="<?= e(url('owner-rehome')) ?>">Rehome a Pet</a></li>
        <li><a href="<?= e(url('owner-messages')) ?>">Messages &amp; Review</a></li>
        <li><a href="<?= e(url('donation')) ?>">Donation</a></li>
        <?php if (!empty($showBack)): ?>
            <li><a href="javascript:history.back()">&larr; Go Back</a></li>
        <?php endif; ?>
    </ul>
</nav>
<div style="border-left: 1px solid #ccc;"></div>
