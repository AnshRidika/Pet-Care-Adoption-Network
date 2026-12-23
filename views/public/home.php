<?php
$pageTitle = 'Adopt a Pet';
$roleCss = 'public.css';
$pageScripts = ['filter-home.js'];
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>

    <section>
        <h2>Find Your New Best Friend</h2>
        <p>Browse rescued dogs and cats looking for a loving home, or check trusted vets and upfront fees.</p>

        <form id="homeFilterForm" action="<?= e(url('home')) ?>" method="GET">
            <input type="hidden" name="page" value="home">

            <label for="searchQuery">Search by name or breed:</label>
            <input type="text" id="searchQuery" name="q" value="<?= e($q) ?>" placeholder="e.g. Bruno, Persian">

            <select id="filterSpecies" name="species" aria-label="Filter by species">
                <option value="all" <?= $species === 'all' ? 'selected' : '' ?>>All Species</option>
                <option value="dog" <?= $species === 'dog' ? 'selected' : '' ?>>Dogs</option>
                <option value="cat" <?= $species === 'cat' ? 'selected' : '' ?>>Cats</option>
                <option value="other" <?= $species === 'other' ? 'selected' : '' ?>>Other</option>
            </select>

            <select id="filterSource" name="source" aria-label="Filter by source">
                <option value="all" <?= $source === 'all' ? 'selected' : '' ?>>All Sources</option>
                <option value="shelter" <?= $source === 'shelter' ? 'selected' : '' ?>>Shelter Rescue</option>
                <option value="rehome" <?= $source === 'rehome' ? 'selected' : '' ?>>Owner Rehome</option>
            </select>

            <button type="submit">Search</button>
        </form>

        <p id="filterSummary" style="margin-top: 20px; margin-bottom: 0;">
            <strong>Showing Results for:</strong>
            <?= $q !== '' ? e($q) . ' / ' : '' ?><?= e(ucfirst($species)) ?> (<?= e(ucfirst($source)) ?>) — <?= count($listings) ?> pet(s)
        </p>
    </section>

    <hr>

    <section>
        <h2>Available for Adoption</h2>
        <div id="adoptionGrid" style="display: flex; gap: 20px; flex-wrap: wrap;">
            <?php if (!$listings): ?>
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <h3>No matching pets available right now</h3>
                    <p>Try clearing your filters or check back soon.</p>
                </div>
            <?php else: ?>
                <?php foreach ($listings as $pet): ?>
                    <article>
                        <img src="<?= e(upload_url($pet['photo'] ?? null, $pet['species'] === 'cat' ? 'img/mithi-cat.jpg' : 'img/bruno.jpg')) ?>" alt="<?= e($pet['name']) ?>" width="150" height="150">
                        <h3><?= e($pet['name']) ?> (<?= e(ucfirst((string)$pet['species'])) ?>)</h3>
                        <p>
                            <strong>Breed:</strong> <?= e($pet['breed']) ?> |
                            <strong>Age:</strong> <?= e($pet['age']) ?> Years |
                            <strong>Gender:</strong> <?= e($pet['gender']) ?>
                        </p>
                        <p><strong>Source:</strong> <?= e(ucfirst((string)$pet['source'])) ?> — <?= e($pet['poster_name']) ?></p>
                        <p><?= e($pet['description'] ?: $pet['health']) ?></p>
                        <a href="<?= e(url(!empty($authUser) && $authUser['role'] === 'owner' ? 'owner-adopt' : 'login', (!empty($authUser) && $authUser['role'] === 'owner') ? ['listing_id' => (int)$pet['id']] : [])) ?>">
                            <button type="button"><?= (!empty($authUser) && $authUser['role'] === 'owner') ? 'Apply to Adopt' : 'Login to Adopt' ?></button>
                        </a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <hr>

    <section>
        <h2>Lost Pet Board</h2>
        <p>Help reunite these pets with their families. If you see them, please call immediately.</p>
        <div class="table-scroll">
            <table border="1">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Pet Name</th>
                        <th>Breed / Species</th>
                        <th>Last Seen Location</th>
                        <th>Lost Date</th>
                        <th>Contact Number</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$lostPets): ?>
                        <tr><td colspan="6" style="text-align:center;">No active lost pet alerts.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lostPets as $lp): ?>
                            <tr>
                                <td><img src="<?= e(upload_url($lp['photo'] ?? null, 'img/rocky.webp')) ?>" alt="<?= e($lp['pet_name']) ?>" width="60" height="60"></td>
                                <td><?= e($lp['pet_name']) ?></td>
                                <td><?= e($lp['breed']) ?> (<?= e(ucfirst((string)$lp['species'])) ?>)</td>
                                <td><?= e($lp['last_seen_location']) ?></td>
                                <td><?= e($lp['lost_date']) ?></td>
                                <td><?= e($lp['contact_phone']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <hr>

    <section>
        <h2>Partner Shelters</h2>
        <p>Support verified shelters rescuing stray animals across Bangladesh.</p>
        <?php foreach ($shelters as $sh): ?>
            <article>
                <h3><?= e($sh['org_name']) ?></h3>
                <p><em>"<?= e($sh['bio'] ?: 'Rescuing, healing, and finding loving homes.') ?>"</em></p>
                <p>
                    <span class="star-rating">&#9733; <?= e($sh['avg_rating']) ?></span>
                    (<?= (int)$sh['review_count'] ?> review<?= (int)$sh['review_count'] === 1 ? '' : 's' ?>) |
                    <?= e($sh['city']) ?>
                </p>
                <a href="<?= e(url('shelter-profile', ['id' => (int)$sh['id']])) ?>"><button type="button">View Shelter</button></a>
                <a href="<?= e(url('donation', ['shelter_id' => (int)$sh['id']])) ?>"><button type="button">Donate to <?= e($sh['org_name']) ?></button></a>
            </article>
        <?php endforeach; ?>
    </section>

    <hr>

    <section>
        <h2>Success Stories</h2>
        <p>See the happy endings made possible by our shelters and adopters.</p>
        <div style="display: flex; gap: 20px; flex-wrap: wrap;">
            <?php foreach ($stories as $st): ?>
                <article>
                    <img src="<?= e(upload_url($st['photo'] ?? null, 'img/success-story-1.jpg')) ?>" alt="<?= e($st['pet_name']) ?> adopted" width="150" height="150">
                    <h3><?= e($st['pet_name']) ?> found a forever home!</h3>
                    <p><strong>Breed:</strong> <?= e($st['breed']) ?> | <strong>Adopted on:</strong> <?= e($st['adopted_on']) ?></p>
                    <p><em>"<?= e($st['quote']) ?>"</em> — <?= e($st['adopter_name']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
