<hr>
<footer>
    <p>&copy; <?= date('Y') ?> Pet Care &amp; Adoption Network. All rights reserved.</p>
    <p>
        <a href="<?= e(url('home')) ?>">About Us</a> |
        <a href="<?= e(url('vets')) ?>">Find Vets</a> |
        <a href="<?= e(url('donation')) ?>">Donate</a>
    </p>
</footer>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $script): ?>
        <script src="<?= e(asset('js/' . $script)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
