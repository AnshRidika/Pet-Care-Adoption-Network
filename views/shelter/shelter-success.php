<?php
$pageTitle = 'Public Profile & Messages';
$roleCss = 'shelter.css';
$showBack = true;
$pageScripts = ['shelter-success.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; align-items: flex-start; gap: 20px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-shelter.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Public Profile, Success Stories &amp; Messages</h1>

        <section>
            <h2>Update Public Shelter Bio</h2>
            <form action="<?= e(url('shelter-success')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="bio">
                <fieldset>
                    <legend>Shelter Mission / Bio</legend>
                    <label for="shelterBio">About Your Shelter:</label>
                    <textarea id="shelterBio" name="bio" rows="3" required><?= e($profile['bio'] ?? '') ?></textarea>
                    <?php if (isset($errors['bio'])): ?><small class="field-error"><?= e($errors['bio']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Save Bio</button>
            </form>
        </section>

        <section>
            <h2>Publish a Success Story</h2>
            <form action="<?= e(url('shelter-success')) ?>" method="POST" enctype="multipart/form-data" onsubmit="return validateStory()" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="story">
                <fieldset>
                    <legend>Happy Adoption Story</legend>
                    <label for="storyPetName">Pet Name:</label>
                    <input type="text" id="storyPetName" name="pet_name" required>
                    <label for="storyBreed">Breed:</label>
                    <input type="text" id="storyBreed" name="breed" required>
                    <label for="storyAdopter">Adopter Name:</label>
                    <input type="text" id="storyAdopter" name="adopter_name" required>
                    <label for="adoptedOn">Adopted Date:</label>
                    <input type="date" id="adoptedOn" name="adopted_on" value="<?= date('Y-m-d') ?>" required>
                    <label for="storyQuote">Adopter Quote:</label>
                    <textarea id="storyQuote" name="quote" rows="3" required></textarea>
                    <label for="storyPhoto">Photo (JPG/PNG/WEBP, max 2 MB):</label>
                    <input type="file" id="storyPhoto" name="photo" accept=".jpg,.jpeg,.png,.webp" required>
                    <?php if (isset($errors['photo'])): ?><small class="field-error"><?= e($errors['photo']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Publish Story</button>
            </form>
        </section>

        <section>
            <h2>Send Message to Owner / Vet</h2>
            <form action="<?= e(url('shelter-success')) ?>" method="POST" onsubmit="return validateMessage()" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="message">
                <fieldset>
                    <legend>Direct Message</legend>
                    <label for="messageTo">Recipient:</label>
                    <select id="messageTo" name="receiver_id" required>
                        <option value="">-- Select Contact --</option>
                        <?php foreach ($contacts as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e(ucfirst((string)$c['role'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <label for="messageSubject">Subject:</label>
                    <input type="text" id="messageSubject" name="subject" value="Update from <?= e($profile['org_name'] ?? 'Shelter') ?>">
                    <label for="messageBody">Message:</label>
                    <textarea id="messageBody" name="body" rows="3" required></textarea>
                </fieldset>
                <button type="submit">Send Message</button>
            </form>

            <h3>Inbox</h3>
            <div class="table-scroll">
                <table border="1">
                    <thead><tr><th>From</th><th>Subject</th><th>Message</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php if (!$inbox): ?>
                            <tr><td colspan="4" style="text-align:center;">No messages yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($inbox as $m): ?>
                                <tr>
                                    <td><strong><?= e($m['sender_name']) ?></strong></td>
                                    <td><?= e($m['subject'] ?? '—') ?></td>
                                    <td><?= e($m['body']) ?></td>
                                    <td><?= e(substr((string)$m['created_at'], 0, 16)) ?></td>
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
