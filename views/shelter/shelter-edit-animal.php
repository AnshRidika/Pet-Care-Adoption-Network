<?php
$pageTitle = 'Edit Animal';
$roleCss = 'shelter.css';
$showBack = true;
$pageScripts = ['shelter-animals.js', 'breed-list.js'];
$initList = ($old['species'] ?? 'dog') === 'cat' ? 'catBreedList' : 'dogBreedList';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>
        <h1>Edit Animal — <?= e($animal['name']) ?></h1>

        <section>
            <form action="<?= e(url('shelter-edit-animal', ['id' => (int)$animal['id']])) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateAnimal()" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$animal['id'] ?>">
                <fieldset>
                    <legend>Animal Details</legend>

                    <label for="animalName">Animal Name:</label>
                    <input type="text" id="animalName" name="name" value="<?= old($old, 'name') ?>" required>
                    <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>

                    <label for="animalSpecies">Species:</label>
                    <select id="animalSpecies" name="species" data-breed-input="animalBreed">
                        <?php foreach (['dog' => 'Dog', 'cat' => 'Cat', 'other' => 'Other'] as $sv => $sl): ?>
                            <option value="<?= e($sv) ?>" <?= ($old['species'] ?? 'dog') === $sv ? 'selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="animalBreed">Breed:</label>
                    <input type="text" id="animalBreed" name="breed" list="<?= e($initList) ?>" value="<?= old($old, 'breed') ?>" required>
                    <datalist id="dogBreedList">
                        <?php foreach ($dogBreeds as $b): ?><option value="<?= e($b) ?>"></option><?php endforeach; ?>
                    </datalist>
                    <datalist id="catBreedList">
                        <?php foreach ($catBreeds as $b): ?><option value="<?= e($b) ?>"></option><?php endforeach; ?>
                    </datalist>

                    <label for="animalAge">Age (Years):</label>
                    <input type="number" id="animalAge" name="age" min="0" step="0.5" value="<?= old($old, 'age') ?>" required>

                    <label for="animalGender">Gender:</label>
                    <select id="animalGender" name="gender">
                        <option value="Male" <?= ($old['gender'] ?? 'Male') === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($old['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>

                    <label for="animalHealth">Health Status:</label>
                    <input type="text" id="animalHealth" name="health" value="<?= old($old, 'health') ?>" required>

                    <label for="animalStatus">Listing Status:</label>
                    <select id="animalStatus" name="status">
                        <?php foreach (['available', 'adopted', 'removed'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($old['status'] ?? 'available') === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="animalDesc">Description:</label>
                    <textarea id="animalDesc" name="description" rows="3"><?= old($old, 'description') ?></textarea>

                    <label for="animalPhoto">Replace Photo (Optional):</label>
                    <input type="file" id="animalPhoto" name="photo" accept=".jpg,.jpeg,.png,.webp">
                    <?php if (isset($errors['photo'])): ?><small class="field-error"><?= e($errors['photo']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Save Changes</button>
                <a href="<?= e(url('shelter-animals')) ?>" class="btn-link btn-secondary">Cancel</a>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
