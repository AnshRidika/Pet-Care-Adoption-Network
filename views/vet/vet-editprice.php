<?php
$pageTitle = 'Edit Service Price';
$roleCss = 'vet.css';
$pageScripts = ['vet-editprice.js'];
require VIEW_ROOT . '/partials/head.php';
?>
<div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; width: 420px; margin: 90px auto; padding: 25px; border: 1px solid #ccc; border-radius: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ddd; padding-bottom: 10px; margin-bottom: 15px;">
            <h2 style="margin: 0;">Edit Price</h2>
            <a href="<?= e(url('vet-services')) ?>" style="text-decoration: none; font-size: 24px; color: #333;">&times;</a>
        </div>

        <form action="<?= e(url('vet-editprice', ['id' => (int)$service['id']])) ?>" method="POST" onsubmit="return validatePrice()" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$service['id'] ?>">

            <label for="editServiceName">Service Name:</label>
            <input type="text" id="editServiceName" value="<?= e($service['name']) ?>" readonly>

            <label for="editServicePrice">New Price (BDT — current: ৳<?= e(number_format((float)$service['price'], 2)) ?>):</label>
            <input type="number" id="editServicePrice" name="price" min="0" step="1" value="<?= old($old, 'price') ?>" required>
            <?php if (isset($errors['price'])): ?><small class="field-error"><?= e($errors['price']) ?></small><?php endif; ?>

            <div style="text-align: right; border-top: 1px solid #ddd; padding-top: 15px; margin-top: 12px;">
                <a href="<?= e(url('vet-services')) ?>"><button type="button" class="btn-secondary">Cancel</button></a>
                <button type="submit">Update Price</button>
            </div>
        </form>
    </div>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
