<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}


exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/database/seed.php') . ' --reset', $out, $rc);
if ($rc !== 0) {
    fwrite(STDERR, "Failed to reset seed database.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/core/bootstrap.php';
$pdo = require APP_ROOT . '/config/database.php';

$pass = 0;
$fail = 0;

function assertTrue(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "[FAIL] {$label}\n";
    }
}

function assertEq(mixed $expected, mixed $actual, string $label): void
{
    assertTrue($expected === $actual, "{$label} (expected " . json_encode($expected) . ", got " . json_encode($actual) . ")");
}

echo "=== Running Unit Tests ===\n";


$v = (new Validator($pdo))
    ->required('name', '   ', 'Name')
    ->email('email', 'not-an-email')
    ->phoneBd('phone', '12345')
    ->passwordStrong('pw', 'weak')
    ->date('d1', '2026-02-30', 'Date')
    ->timeRange('t1', '08:00', '09:00', '17:00', 'Start')
    ->minValue('amt', '5', 10.0, 'Amount')
    ->in('sp', 'dragon', ['dog', 'cat'], 'Species')
    ->unique('dup_email', 'users', 'email', 'owner@petcare.com', null, 'Email');

assertTrue(!$v->passes(), 'Validator catches invalid fields');
$errs = $v->errors();
foreach (['name', 'email', 'phone', 'pw', 'd1', 't1', 'amt', 'sp', 'dup_email'] as $k) {
    assertTrue(isset($errs[$k]), "Validator error present for {$k}");
}

$vOk = (new Validator($pdo))
    ->required('name', 'Rahim', 'Name')
    ->email('email', 'brandnew@example.com')
    ->phoneBd('phone', '01712345678')
    ->passwordStrong('pw', 'Str0ng@Pass')
    ->date('d1', '2026-10-15', 'Date')
    ->timeRange('t1', '10:30', '09:00', '17:00', 'Start')
    ->minValue('amt', '10', 10.0, 'Amount')
    ->in('sp', 'dog', ['dog', 'cat'], 'Species')
    ->unique('dup_email', 'users', 'email', 'brandnew@example.com', null, 'Email');
assertTrue($vOk->passes(), 'Validator accepts valid fields');


$_SESSION = [];
$tok = Csrf::token();
assertTrue(strlen($tok) === 64, 'Csrf token is 64 hex chars');
assertTrue(Csrf::verify($tok), 'Csrf verifies matching token');
assertTrue(!Csrf::verify('badtoken'), 'Csrf rejects mismatched token');
assertTrue(!Csrf::verify(null), 'Csrf rejects null token');


$tmpDir = sys_get_temp_dir();
$validPng = $tmpDir . '/petcare_test.png';
$pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
file_put_contents($validPng, $pngBytes);
assertTrue(Upload::validate([
    'error' => UPLOAD_ERR_OK, 'tmp_name' => $validPng, 'size' => strlen($pngBytes), 'name' => 'pet.png',
], false, MAX_IMAGE_BYTES) === null, 'Upload accepts real PNG');

$fakeJpg = $tmpDir . '/petcare_shell.jpg';
$phpBytes = "<?php echo 'hacked'; ?>";
file_put_contents($fakeJpg, $phpBytes);
assertTrue(Upload::validate([
    'error' => UPLOAD_ERR_OK, 'tmp_name' => $fakeJpg, 'size' => strlen($phpBytes), 'name' => 'shell.jpg',
], false, MAX_IMAGE_BYTES) !== null, 'Upload rejects PHP payload disguised as .jpg');

$bigFile = $tmpDir . '/petcare_big.png';
file_put_contents($bigFile, $pngBytes);
assertTrue(Upload::validate([
    'error' => UPLOAD_ERR_OK, 'tmp_name' => $bigFile, 'size' => MAX_IMAGE_BYTES + 10, 'name' => 'big.png',
], false, MAX_IMAGE_BYTES) !== null, 'Upload rejects oversized file');

@unlink($validPng);
@unlink($fakeJpg);
@unlink($bigFile);


$testCache = $tmpDir . '/petcare_breed_cache_' . bin2hex(random_bytes(4));
$mockDogFetcher = static fn(string $u): string => json_encode([
    'message' => ['bulldog' => ['boston', 'french'], 'labrador' => []],
    'status' => 'success',
]);
$mockCatFetcher = static fn(string $u): string => json_encode([
    ['name' => 'Abyssinian'],
    ['name' => str_repeat('VeryLongBreedName', 6)],
]);
$breedMock = new Breed($testCache, $mockDogFetcher);
$dogs = $breedMock->getDogBreeds();
assertTrue(in_array('French Bulldog', $dogs, true), 'Breed normalizes sub-breed to French Bulldog');
assertTrue(in_array('Labrador', $dogs, true), 'Breed capitalizes Labrador');
assertTrue(in_array('Local Mixed', $dogs, true), 'Breed always includes Local Mixed');
assertTrue(is_file($testCache . '/breeds-dog.json'), 'Breed writes dog cache file');

$breedCatMock = new Breed($testCache, $mockCatFetcher);
$cats = $breedCatMock->getCatBreeds();
assertTrue(in_array('Abyssinian', $cats, true), 'Breed extracts cat name');
foreach ($cats as $c) {
    assertTrue(mb_strlen($c) <= 60, 'Breed caps names at 60 chars');
}


$offlineCache = $tmpDir . '/petcare_breed_off_' . bin2hex(random_bytes(4));
$breedOffline = new Breed($offlineCache, static fn(string $u): ?string => null);
$offDogs = $breedOffline->getDogBreeds();
$offCats = $breedOffline->getCatBreeds();
assertTrue(in_array('Labrador', $offDogs, true) && in_array('Local Mixed', $offDogs, true), 'Breed dog offline fallback works');
assertTrue(in_array('Persian', $offCats, true) && in_array('Local Mixed', $offCats, true), 'Breed cat offline fallback works');

array_map('unlink', glob($testCache . '/*') ?: []);
@rmdir($testCache);
@rmdir($offlineCache);


$userModel = new User($pdo);
$owner = $userModel->findByEmail('owner@petcare.com');
$karim = $userModel->findByEmail('drkarim@petcare.com');
$happy = $userModel->findByEmail('happypaws@petcare.com');
$sadia = $userModel->findByEmail('sadia@petcare.com');

$rt = new RememberToken($pdo);
$sel = bin2hex(random_bytes(8));
$h1 = hash('sha256', 'v1');
$h2 = hash('sha256', 'v2');
$rt->create((int)$owner['id'], $sel, $h1, date('Y-m-d H:i:s', time() + 3600));
$row = $rt->findBySelector($sel);
assertEq($h1, $row['token_hash'] ?? '', 'RememberToken stores hash');
$rt->rotate((int)$row['id'], $h2, date('Y-m-d H:i:s', time() + 7200));
$row2 = $rt->findBySelector($sel);
assertEq($h2, $row2['token_hash'] ?? '', 'RememberToken rotates hash');
$rt->deleteBySelector($sel);
assertTrue($rt->findBySelector($sel) === null, 'RememberToken deletes by selector');


$la = new LoginAttempt($pdo);
$la->clear('lock@test.com', '1.2.3.4');
for ($i = 0; $i < 5; $i++) {
    $la->recordFailure('lock@test.com', '1.2.3.4');
}
assertTrue($la->isLocked('lock@test.com', '1.2.3.4'), 'LoginAttempt locks after 5 failures');
$la->clear('lock@test.com', '1.2.3.4');
assertTrue(!$la->isLocked('lock@test.com', '1.2.3.4'), 'LoginAttempt clears failures');


$apptModel = new Appointment($pdo);
$petModel = new Pet($pdo);
$srvModel = new Service($pdo);
$ownerPets = $petModel->forOwner((int)$owner['id']);
$karimSrvs = $srvModel->forVet((int)$karim['id']);


$testDate = date('Y-m-d', strtotime('+8 days'));
if ((int)date('N', strtotime($testDate)) === 5) {
    $testDate = date('Y-m-d', strtotime('+9 days'));
}
$grid = $apptModel->generateWeeklySlots((int)$karim['id'], $testDate);
assertEq(7, count($grid), 'Weekly slot grid has 7 days');

$bookedId = $apptModel->book(
    (int)$owner['id'], (int)$karim['id'], (int)$ownerPets[0]['id'],
    (int)$karimSrvs[0]['id'], $testDate, '14:00', '14:30', 'Unit test booking'
);
assertTrue($bookedId > 0, 'Appointment booking succeeds');

$doubleFailed = false;
try {
    $apptModel->book(
        (int)$sadia['id'], (int)$karim['id'], (int)$petModel->forOwner((int)$sadia['id'])[0]['id'],
        (int)$karimSrvs[0]['id'], $testDate, '14:00', '14:30', 'Double booking attempt'
    );
} catch (RuntimeException) {
    $doubleFailed = true;
}
assertTrue($doubleFailed, 'Double booking same slot is rejected');


$msgModel = new Message($pdo);
$unreadBefore = $msgModel->countUnread((int)$owner['id']);
$cancelledCount = (new VetLeave($pdo))->declareEmergency((int)$karim['id'], $testDate, 'Unit test closure', 'Dr. Karim');
assertEq(1, $cancelledCount, 'Emergency leave cancels 1 booked appointment');
$afterAppt = $apptModel->find($bookedId);
assertEq('cancelled', $afterAppt['status'] ?? '', 'Appointment status updated to cancelled');
assertTrue($msgModel->countUnread((int)$owner['id']) === $unreadBefore + 1, 'Emergency leave sends system message to owner');


$listModel = new AdoptionListing($pdo);
$appModel = new AdoptionApplication($pdo);
$newListId = $listModel->create([
    'posted_by' => (int)$happy['id'], 'source' => 'shelter', 'name' => 'UnitPup',
    'species' => 'dog', 'breed' => 'Beagle', 'age' => 1.5, 'gender' => 'Male',
    'health' => 'Healthy', 'description' => 'Test pup', 'status' => 'available',
]);
$app1 = $appModel->create(['listing_id' => $newListId, 'applicant_id' => (int)$owner['id'], 'full_name' => 'Rahim', 'phone' => '01711111111', 'address' => 'Dhaka', 'reason' => 'I love beagles very much!']);
$app2 = $appModel->create(['listing_id' => $newListId, 'applicant_id' => (int)$sadia['id'], 'full_name' => 'Sadia', 'phone' => '01822222222', 'address' => 'Dhaka', 'reason' => 'I have a big yard for UnitPup!']);
assertTrue($appModel->decide($app1, (int)$happy['id'], 'approve'), 'Shelter approves winning application');
assertEq('adopted', $listModel->find($newListId)['status'] ?? '', 'Listing marked adopted atomically');
$sadiaApps = $appModel->forApplicant((int)$sadia['id']);
$app2Status = '';
foreach ($sadiaApps as $sa) {
    if ((int)$sa['id'] === $app2) {
        $app2Status = $sa['status'];
    }
}
assertEq('rejected', $app2Status, 'Competing pending application auto-rejected');


$revModel = new Review($pdo);
assertTrue($revModel->canReview((int)$owner['id'], (int)$karim['id']), 'Owner with completed appt CAN review vet');
assertTrue(!$revModel->canReview((int)$sadia['id'], (int)$karim['id']), 'Owner without completed appt CANNOT review vet');
assertTrue($revModel->canReview((int)$owner['id'], (int)$happy['id']), 'Owner who donated CAN review shelter');


$sqli = "' OR '1'='1";
assertEq(0, count($listModel->search($sqli)), 'AdoptionListing::search immune to SQLi');
assertEq(0, count((new MedicalRecord($pdo))->searchForOwner((int)$owner['id'], 'Tommy')), 'MedicalRecord::searchForOwner isolates owners');
assertTrue(count((new MedicalRecord($pdo))->searchForOwner((int)$sadia['id'], 'Tommy')) === 1, 'Owner sees own pet medical record');


$donModel = new Donation($pdo);
$expModel = new ShelterExpense($pdo);
assertEq(18500.0, $donModel->totalForShelter((int)$happy['id']), 'Shelter donations sum matches seed');
assertEq(4500.0, $expModel->totalForShelter((int)$happy['id']), 'Shelter expenses sum matches seed');


$rt->create((int)$sadia['id'], 'bansel01', hash('sha256', 'tok'), date('Y-m-d H:i:s', time() + 3600));
$userModel->ban((int)$sadia['id']);
assertEq('suspended', $userModel->find((int)$sadia['id'])['status'] ?? '', 'User::ban suspends user');
assertTrue($rt->findBySelector('bansel01') === null, 'User::ban deletes remember tokens');

echo "Unit Tests Completed: {$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
