<?php
$pageTitle = 'Messages';
$roleCss = 'vet.css';
$showBack = true;
$pageScripts = ['vet-messages.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-dashboard.php';
?>
<div style="display: flex; gap: 30px; margin-top: 20px;">
    <?php require VIEW_ROOT . '/partials/sidebar-vet.php'; ?>
    <main style="flex: 1;">
        <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
        <?php require VIEW_ROOT . '/partials/flash.php'; ?>

        <h1>Messages</h1>
        <p>Communicate with pet owners and partner shelters.</p>

        <section>
            <h2>Send a Message</h2>
            <form action="<?= e(url('vet-messages')) ?>" method="POST" onsubmit="return validateMessage()" novalidate>
                <?= csrf_field() ?>
                <fieldset>
                    <legend>Compose Message</legend>
                    <label for="messageTo">Recipient:</label>
                    <select id="messageTo" name="receiver_id" required>
                        <option value="">-- Select Contact --</option>
                        <?php foreach ($contacts as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= (string)($old['receiver_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?> (<?= e(ucfirst((string)$c['role'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['receiver_id'])): ?><small class="field-error"><?= e($errors['receiver_id']) ?></small><?php endif; ?>

                    <label for="subject">Subject:</label>
                    <input type="text" id="subject" name="subject" value="<?= old($old, 'subject') ?>" required>
                    <?php if (isset($errors['subject'])): ?><small class="field-error"><?= e($errors['subject']) ?></small><?php endif; ?>

                    <label for="messageBody">Message:</label>
                    <textarea id="messageBody" name="body" rows="4" required><?= old($old, 'body') ?></textarea>
                    <?php if (isset($errors['body'])): ?><small class="field-error"><?= e($errors['body']) ?></small><?php endif; ?>
                </fieldset>
                <button type="submit">Send Message</button>
            </form>
        </section>

        <section>
            <h2>Inbox</h2>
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
