<?php
$pageTitle = 'Register';
$roleCss = 'auth.css';
require VIEW_ROOT . '/partials/head.php';
require VIEW_ROOT . '/partials/header-public.php';
?>
<main>
    <?php require VIEW_ROOT . '/partials/alert-banner.php'; ?>
    <?php require VIEW_ROOT . '/partials/flash.php'; ?>
    <section>
        <h2>Create an Account</h2>
        <p>Choose your role to get started with Pet Care &amp; Adoption Network.</p>

        <article>
            <h3>Pet Owner</h3>
            <p>Manage your pets, browse vet fees beforehand, book appointments, report lost pets, adopt, or rehome.</p>
            <a href="<?= e(url('register-owner')) ?>"><button type="button">Register as Pet Owner</button></a>
        </article>

        <article>
            <h3>Vet / Groomer</h3>
            <p>Publish services &amp; upfront fees, set working hours, manage appointments, and issue prescriptions. Requires license verification.</p>
            <a href="<?= e(url('register-vet')) ?>"><button type="button">Register as Vet / Groomer</button></a>
        </article>

        <article>
            <h3>Shelter / Rescue NGO</h3>
            <p>List rescued animals for adoption, manage foster homes, review applications, and receive donations. Requires certificate verification.</p>
            <a href="<?= e(url('register-shelter')) ?>"><button type="button">Register as Shelter / NGO</button></a>
        </article>

        <hr>
        <p>Already have an account? <a href="<?= e(url('login')) ?>">Login here</a></p>
    </section>
</main>
<?php require VIEW_ROOT . '/partials/footer.php'; ?>
