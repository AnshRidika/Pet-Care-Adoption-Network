<?php
$pageTitle = 'Animals Adoption';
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
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Shelter Animals &amp; Stray Intake</h1>
        <p>Add rescued strays directly to the public adoption board or update existing listings.</p>

        <section>
            <h2>Current Shelter Animals</h2>
            <?php if (!$animals): ?>
                <div class="empty-state"><p>No animals added yet.</p></div>
            <?php else: ?>
                <?php foreach ($animals as $a): ?>
                    <article>
                        <img src="<?= e(upload_url($a['photo'] ?? null, 'img/bruno.jpg')) ?>" alt="<?= e($a['name']) ?>" width="160" height="160">
                        <h3><?= e($a['name']) ?> (<?= e(ucfirst((string)$a['species'])) ?>)</h3>
                        <p><?= e($a['breed']) ?> | <?= e($a['age']) ?> yrs | <?= e($a['gender']) ?> | <span class="status-pill <?= e($a['status']) ?>"><?= e($a['status']) ?></span></p>
                        <p><?= e($a['health']) ?></p>
                        <a href="<?= e(url('shelter-edit-animal', ['id' => (int)$a['id']])) ?>"><button type="button">Edit</button></a>
                        <form method="POST" action="<?= e(url('shelter-delete-animal')) ?>" class="inline-form" onsubmit="return confirm('Delete <?= e($a['name']) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button type="submit" value="reject">Delete</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section>
            <h2>Add New Rescued Animal</h2>
            <form action="<?= e(url('shelter-animals')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateAnimal()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Animal Intake Form</legend>

                    <label for="animalName">Animal Name:</label>
                    <input type="text" id="animalName" name="name" value="<?= old($old, 'name') ?>" required>
                    <?php if (isset($errors['name'])): ?><small class="field-error"><?= e($errors['name']) ?></small><?php endif; ?>

                    <label for="animalSpecies">Species:</label>
                    <select id="animalSpecies" name="species" data-breed-input="animalBreed" required>
                        <option value="dog" <?= ($old['species'] ?? 'dog') === 'dog' ? 'selected' : '' ?>>Dog</option>
                        <option value="cat" <?= ($old['species'] ?? '') === 'cat' ? 'selected' : '' ?>>Cat</option>
                        <option value="other" <?= ($old['species'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>

                    <label for="animalBreed">Breed:</label>
                    <input type="text" id="animalBreed" name="breed" list="<?= e($initList) ?>" value="<?= old($old, 'breed') ?>" required>
                    <?php if (isset($errors['breed'])): ?><small class="field-error"><?= e($errors['breed']) ?></small><?php endif; ?>

                    <datalist id="dogBreedList">
                        <?php foreach ($dogBreeds as $b): ?><option value="<?= e($b) ?>"></option><?php endforeach; ?>
                    </datalist>
                    <datalist id="catBreedList">
                        <?php foreach ($catBreeds as $b): ?><option value="<?= e($b) ?>"></option><?php endforeach; ?>
                    </datalist>

                    <label for="animalAge">Age (Years):</label>
                    <input type="number" id="animalAge" name="age" min="0" step="0.5" value="<?= old($old, 'age') ?>" required>
                    <?php if (isset($errors['age'])): ?><small class="field-error"><?= e($errors['age']) ?></small><?php endif; ?>

                    <label>Gender:</label>
                    <input type="radio" id="animalMale" name="gender" value="Male" <?= ($old['gender'] ?? 'Male') === 'Male' ? 'checked' : '' ?>>
                    <label for="animalMale">Male</label>
                    <input type="radio" id="animalFemale" name="gender" value="Female" <?= ($old['gender'] ?? '') === 'Female' ? 'checked' : '' ?>>
                    <label for="animalFemale">Female</label>
                    <?php if (isset($errors['gender'])): ?><small class="field-error"><?= e($errors['gender']) ?></small><?php endif; ?>

                    <label for="animalHealth">Health Status:</label>
                    <input type="text" id="animalHealth" name="health" value="<?= old($old, 'health', 'Healthy') ?>" required>
                    <?php if (isset($errors['health'])): ?><small class="field-error"><?= e($errors['health']) ?></small><?php endif; ?>

                    <label for="animalDesc">Short Bio / Description:</label>
                    <textarea id="animalDesc" name="description" rows="3"><?= old($old, 'description') ?></textarea>

                    <label for="animalPhoto">Upload Photo (JPG/PNG/WEBP, max 2 MB):</label>
                    <input type="file" id="animalPhoto" name="photo" accept=".jpg,.jpeg,.png,.webp" required>
                    <?php if (isset($errors['photo'])): ?><small class="field-error"><?= e($errors['photo']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Add Animal to Adoption Board</button>
            </form>
        </section>
    </main>
</div>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
