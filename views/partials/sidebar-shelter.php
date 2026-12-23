<nav style="width: 220px;">
    <h3>Menu</h3>
    <ul>
        <li><a href="<?= e(url('shelter-dashboard')) ?>">Dashboard</a></li>
        <li><a href="<?= e(url('shelter-animals')) ?>">Animals Adoption</a></li>
        <li><a href="<?= e(url('shelter-apps')) ?>">Adoption Applications</a></li>
        <li><a href="<?= e(url('shelter-foster')) ?>">Foster Homes</a></li>
        <li><a href="<?= e(url('shelter-medical')) ?>">Medical Logs</a></li>
        <li><a href="<?= e(url('shelter-donations')) ?>">Donations Summary</a></li>
        <li><a href="<?= e(url('shelter-success')) ?>">Public Profile &amp; Messages</a></li>
        <?php if (!empty($showBack)): ?>
            <li><a href="javascript:history.back()">&larr; Go Back</a></li>
        <?php endif; ?>
    </ul>
</nav>
<div style="border-left: 1px solid #ccc;"></div>
