<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

$root = dirname(__DIR__);
$php = 'D:\\xampp\\php\\php.exe';
if (!is_file($php)) {
    $php = PHP_BINARY;
}

exec(escapeshellarg($php) . ' ' . escapeshellarg($root . '/database/seed.php') . ' --reset', $sOut, $sRc);
if ($sRc !== 0) {
    exit("Failed to reset seed database.\n");
}

$port = 8100;
$base = "http://127.0.0.1:{$port}";
$logFile = sys_get_temp_dir() . '/petcare_e2e_' . bin2hex(random_bytes(3)) . '.log';
$proc = proc_open([
    $php, '-d', 'display_errors=1', '-d', 'error_reporting=32767',
    '-S', "127.0.0.1:{$port}", '-t', $root . '/public',
], [
    0 => ['pipe', 'r'],
    1 => ['file', $logFile, 'w'],
    2 => ['file', $logFile, 'a'],
], $pipes);
if (!is_resource($proc)) {
    exit("Failed to start PHP built-in server.\n");
}

$tmp = sys_get_temp_dir() . '/petcare_e2e_' . bin2hex(random_bytes(4));
mkdir($tmp, 0775, true);

register_shutdown_function(static function () use (&$proc, $tmp, $logFile): void {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    foreach (glob($tmp . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmp);
    @unlink($logFile);
});

$ready = false;
for ($i = 0; $i < 25; $i++) {
    $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.3);
    if ($fp) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(150000);
}
if (!$ready) {
    exit("Server failed to start.\n");
}

require_once $root . '/core/bootstrap.php';
$pdo = require APP_ROOT . '/config/database.php';

$pass = 0;
$fail = 0;

function ok(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "[FAIL] {$label}\n";
    }
}

function req(string $url, string $method = 'GET', array $data = [], string $cf = ''): array
{
    $ch = curl_init($url);
    $hdr = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$hdr): int {
            $t = trim($line);
            if ($t !== '' && str_contains($t, ':')) {
                [$k, $v] = explode(':', $t, 2);
                $hdr[strtolower(trim($k))][] = trim($v);
            }
            return strlen($line);
        },
    ]);
    if ($cf !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cf);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cf);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    }
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (preg_match('/\b(Fatal error|Warning|Notice|Deprecated|Parse error)\b\s*:/i', $body, $m)) {
        echo "[PHP-WARN] {$method} {$url} -> {$m[0]}\n";
        ok(false, "No PHP warning on {$method} {$url}");
    }
    return ['s' => $code, 'b' => $body, 'h' => $hdr];
}

function tok(string $url, string $cf): string
{
    $r = req($url, 'GET', [], $cf);
    return preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $r['b'], $m) ? $m[1] : '';
}

function login(string $base, string $email, string $pw, string $cf, bool $remember = false): array
{
    $t = tok("{$base}/index.php?page=login", $cf);
    $d = ['csrf_token' => $t, 'email' => $email, 'password' => $pw];
    if ($remember) {
        $d['remember'] = '1';
    }
    return req("{$base}/index.php?page=login", 'POST', $d, $cf);
}

$png = $tmp . '/ok.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

$cG = $tmp . '/guest.c';
$cO = $tmp . '/owner.c';
$cSa = $tmp . '/sadia.c';
$cV = $tmp . '/vet.c';
$cS = $tmp . '/shelter.c';
$cM = $tmp . '/manager.c';

echo "=== Running Extended E2E Flows (All Remaining Routes) ===\n";

// --- 1. Remember-me auto-login + token rotation ---
ok(login($base, 'owner@petcare.com', 'Pass@1234', $cO, true)['s'] === 302, 'Owner login with remember-me');
$jar = (string)file_get_contents($cO);
preg_match('/remember_me\t([^\r\n]+)/', $jar, $rm);
$oldTok = trim($rm[1] ?? '');
$stripped = preg_replace('/^.*PHPSESSID.*$/m', '', $jar) ?? $jar;
file_put_contents($cO, $stripped);
$auto = req("{$base}/index.php?page=owner-dashboard", 'GET', [], $cO);
ok($auto['s'] === 200 && str_contains($auto['b'], 'Welcome Back'), 'Remember-me auto-login restores session');
preg_match('/remember_me\t([^\r\n]+)/', (string)file_get_contents($cO), $rm2);
$newTok = trim($rm2[1] ?? '');
ok($oldTok !== '' && $newTok !== '' && $newTok !== $oldTok, 'Remember-me token rotated on auto-login');

// --- 2. Guest Donation ---
$dt = tok("{$base}/index.php?page=donation", $cG);
$dLow = req("{$base}/index.php?page=donation", 'POST', ['csrf_token' => $dt, 'shelter_id' => 6, 'donor_name' => 'Guest', 'donor_email' => 'g@example.com', 'amount' => '5'], $cG);
ok($dLow['s'] === 200 && str_contains($dLow['b'], 'at least 10'), 'Donation < 10 BDT rejected');
$dOk = req("{$base}/index.php?page=donation", 'POST', ['csrf_token' => $dt, 'shelter_id' => 6, 'donor_name' => 'Guest', 'donor_email' => 'g@example.com', 'amount' => '250'], $cG);
ok($dOk['s'] === 302, 'Donation 250 BDT accepted');

// --- 3. Owner: Add / Edit / Delete Pet ---
$t = tok("{$base}/index.php?page=owner-add-pet", $cO);
ok(req("{$base}/index.php?page=owner-add-pet", 'POST', [
    'csrf_token' => $t, 'name' => 'Buddy', 'species' => 'dog', 'breed' => 'Labrador',
    'gender' => 'Male', 'age' => '2', 'weight' => '18', 'photo' => new CURLFile($png, 'image/png', 'ok.png'),
], $cO)['s'] === 302, 'Owner add pet succeeds');
$buddyId = (int)$pdo->query("SELECT id FROM pets WHERE name = 'Buddy' ORDER BY id DESC LIMIT 1")->fetchColumn();
ok($buddyId > 0, 'Buddy pet row exists in DB');

$t = tok("{$base}/index.php?page=owner-edit-pet&id={$buddyId}", $cO);
ok(req("{$base}/index.php?page=owner-edit-pet&id={$buddyId}", 'POST', [
    'csrf_token' => $t, 'id' => $buddyId, 'age' => '2.5', 'weight' => '19.2',
], $cO)['s'] === 302, 'Owner edit pet succeeds');
$edited = $pdo->query("SELECT age, weight FROM pets WHERE id = {$buddyId}")->fetch();
ok((float)$edited['weight'] === 19.2, 'Owner edit pet persisted in DB');

// --- 4. Owner: Book Appointment (valid + conflict) + Cancel ---
$apptDate = date('Y-m-d', strtotime('+6 days'));
if ((int)date('N', strtotime($apptDate)) === 5) {
    $apptDate = date('Y-m-d', strtotime('+7 days'));
}
$t = tok("{$base}/index.php?page=owner-book-confirm&vet_id=4&date={$apptDate}&time=15:00", $cO);
$bk1 = req("{$base}/index.php?page=owner-book-confirm&vet_id=4&date={$apptDate}&time=15:00", 'POST', [
    'csrf_token' => $t, 'vet_id' => 4, 'appt_date' => $apptDate, 'start_time' => '15:00',
    'pet_id' => $buddyId, 'service_id' => 1, 'reason' => 'Annual wellness checkup',
], $cO);
ok($bk1['s'] === 302, 'Owner book appointment succeeds');
$bookedApptId = (int)$pdo->query("SELECT id FROM appointments WHERE appt_date = '{$apptDate}' AND start_time = '15:00:00' LIMIT 1")->fetchColumn();

// Double-booking conflict
$bk2 = req("{$base}/index.php?page=owner-book-confirm&vet_id=4&date={$apptDate}&time=15:00", 'POST', [
    'csrf_token' => $t, 'vet_id' => 4, 'appt_date' => $apptDate, 'start_time' => '15:00',
    'pet_id' => $buddyId, 'service_id' => 1, 'reason' => 'Duplicate slot test',
], $cO);
ok($bk2['s'] === 200 && str_contains($bk2['b'], 'already been booked'), 'Double booking rejected with message');

// Cancel appointment
$t = tok("{$base}/index.php?page=owner-dashboard", $cO);
ok(req("{$base}/index.php?page=owner-cancel-appointment", 'POST', [
    'csrf_token' => $t, 'id' => $bookedApptId,
], $cO)['s'] === 302, 'Owner cancel appointment succeeds');
ok((string)$pdo->query("SELECT status FROM appointments WHERE id = {$bookedApptId}")->fetchColumn() === 'cancelled', 'Appointment cancelled in DB');

// Delete Buddy pet now that booking tests are done
$t = tok("{$base}/index.php?page=owner-pets", $cO);
ok(req("{$base}/index.php?page=owner-delete-pet", 'POST', [
    'csrf_token' => $t, 'id' => $buddyId,
], $cO)['s'] === 302, 'Owner delete pet succeeds');
ok((int)$pdo->query("SELECT COUNT(*) FROM pets WHERE id = {$buddyId}")->fetchColumn() === 0, 'Buddy deleted from DB');

// --- 5. Owner: Lost Pet + Mark Found ---
$t = tok("{$base}/index.php?page=owner-lost", $cO);
ok(req("{$base}/index.php?page=owner-lost", 'POST', [
    'csrf_token' => $t, 'pet_name' => 'Choco', 'species' => 'dog', 'breed' => 'Pug',
    'description' => 'Small brown pug wearing blue collar', 'last_seen_location' => 'Gulshan 1',
    'lost_date' => date('Y-m-d'), 'contact_phone' => '01711223344',
], $cO)['s'] === 302, 'Owner lost pet post succeeds');
$lostId = (int)$pdo->query("SELECT id FROM lost_pets WHERE pet_name = 'Choco' LIMIT 1")->fetchColumn();
$t = tok("{$base}/index.php?page=owner-lost", $cO);
ok(req("{$base}/index.php?page=owner-lost-found", 'POST', ['csrf_token' => $t, 'id' => $lostId], $cO)['s'] === 302, 'Owner mark lost pet found succeeds');
ok((string)$pdo->query("SELECT status FROM lost_pets WHERE id = {$lostId}")->fetchColumn() === 'found', 'Choco marked found in DB');

// --- 6. Owner: Rehome + Review (eligible vet + duplicate blocked) + Report ---
$t = tok("{$base}/index.php?page=owner-rehome", $cO);
ok(req("{$base}/index.php?page=owner-rehome", 'POST', [
    'csrf_token' => $t, 'name' => 'Coco', 'species' => 'cat', 'breed' => 'Persian', 'age' => '1',
    'gender' => 'Female', 'health' => 'Healthy and vaccinated',
    'rehome_reason' => 'Moving to another city where pets are not allowed in our apartment.',
    'photo' => new CURLFile($png, 'image/png', 'ok.png'),
], $cO)['s'] === 302, 'Owner rehome submitted (pending)');

$t = tok("{$base}/index.php?page=owner-messages", $cO);
ok(req("{$base}/index.php?page=owner-review", 'POST', [
    'csrf_token' => $t, 'target_id' => 4, 'rating' => '5', 'comment' => 'Dr. Karim was very gentle and transparent with fees!',
], $cO)['s'] === 302, 'Owner eligible review of Dr. Karim succeeds');
ok((int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE reviewer_id = 2 AND target_id = 4")->fetchColumn() === 1, 'Vet review saved in DB');

// Duplicate review rejected (no second row created)
req("{$base}/index.php?page=owner-review", 'POST', [
    'csrf_token' => $t, 'target_id' => 4, 'rating' => '4', 'comment' => 'Trying to submit duplicate review text here.',
], $cO);
ok((int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE reviewer_id = 2 AND target_id = 4")->fetchColumn() === 1, 'Duplicate review blocked');

// Submit report on Sadia (user #3) for Manager ban test later
$t = tok("{$base}/index.php?page=owner-dashboard", $cO);
ok(req("{$base}/index.php?page=report", 'POST', [
    'csrf_token' => $t, 'target_type' => 'user', 'target_id' => 3,
    'reason' => 'Test abuse report for ban verification', 'return_to' => 'owner-dashboard',
], $cO)['s'] === 302, 'Owner submits abuse report');
$abuseReportId = (int)$pdo->query("SELECT id FROM reports WHERE target_type = 'user' AND target_id = 3 ORDER BY id DESC LIMIT 1")->fetchColumn();

// --- 7. Owner Adopt (apply for Mithi #2) ---
$t = tok("{$base}/index.php?page=owner-adopt&listing_id=2", $cO);
ok(req("{$base}/index.php?page=owner-adopt&listing_id=2", 'POST', [
    'csrf_token' => $t, 'listing_id' => 2, 'full_name' => 'Rahim Uddin',
    'phone' => '01711111111', 'address' => 'Dhanmondi 5, Dhaka',
    'reason' => 'We have a quiet indoor home and love calm cats like Mithi!',
], $cO)['s'] === 302, 'Owner submits adoption application for Mithi');
$mithiAppId = (int)$pdo->query("SELECT id FROM adoption_applications WHERE listing_id = 2 AND applicant_id = 2 LIMIT 1")->fetchColumn();

// --- 8. Vet: Services (add/edit/delete), Schedule, Accepting Toggle, Emergency, Status, Prescription ---
ok(login($base, 'drkarim@petcare.com', 'Pass@1234', $cV)['s'] === 302, 'Vet login');
$t = tok("{$base}/index.php?page=vet-services", $cV);
ok(req("{$base}/index.php?page=vet-services", 'POST', [
    'csrf_token' => $t, 'name' => 'Dental Scaling', 'price' => '1500', 'duration_min' => '30',
], $cV)['s'] === 302, 'Vet add service succeeds');
$srvId = (int)$pdo->query("SELECT id FROM services WHERE name = 'Dental Scaling' LIMIT 1")->fetchColumn();

$t = tok("{$base}/index.php?page=vet-editprice&id={$srvId}", $cV);
ok(req("{$base}/index.php?page=vet-editprice&id={$srvId}", 'POST', [
    'csrf_token' => $t, 'id' => $srvId, 'price' => '1650',
], $cV)['s'] === 302, 'Vet edit service price succeeds');
ok((float)$pdo->query("SELECT price FROM services WHERE id = {$srvId}")->fetchColumn() === 1650.0, 'Service price updated to 1650');

$t = tok("{$base}/index.php?page=vet-services", $cV);
ok(req("{$base}/index.php?page=vet-delete-service", 'POST', ['csrf_token' => $t, 'id' => $srvId], $cV)['s'] === 302, 'Vet delete service succeeds');

$t = tok("{$base}/index.php?page=vet-calendar", $cV);
ok(req("{$base}/index.php?page=vet-calendar", 'POST', [
    'csrf_token' => $t, 'effective_from' => date('Y-m-d', strtotime('+10 days')),
    'effective_to' => date('Y-m-d', strtotime('+14 days')),
    'start_time' => '10:00', 'end_time' => '16:00', 'slot_minutes' => '30',
    'days[0]' => '0', 'days[1]' => '1', 'days[2]' => '2',
], $cV)['s'] === 302, 'Vet weekly schedule saved');

ok(req("{$base}/index.php?page=vet-accepting", 'POST', ['csrf_token' => $t], $cV)['s'] === 302, 'Vet pauses accepting patients');
ok((int)$pdo->query("SELECT accepting_patients FROM vet_profiles WHERE user_id = 4")->fetchColumn() === 0, 'accepting_patients set to 0');
ok(req("{$base}/index.php?page=vet-accepting", 'POST', ['csrf_token' => $t, 'accepting_patients' => '1'], $cV)['s'] === 302, 'Vet resumes accepting patients');

// Appointment status update on seeded upcoming appt (#2)
$t = tok("{$base}/index.php?page=vet-dashboard", $cV);
ok(req("{$base}/index.php?page=vet-appointment-status", 'POST', [
    'csrf_token' => $t, 'id' => 2, 'status' => 'completed',
], $cV)['s'] === 302, 'Vet updates appointment status to completed');

// Vet emergency leave
$emgDate = date('Y-m-d', strtotime('+12 days'));
$t = tok("{$base}/index.php?page=vet-calendar", $cV);
ok(req("{$base}/index.php?page=vet-emergency", 'POST', [
    'csrf_token' => $t, 'leave_date' => $emgDate, 'reason' => 'Urgent conference travel',
], $cV)['s'] === 302, 'Vet declares emergency leave');
ok((int)$pdo->query("SELECT COUNT(*) FROM vet_leaves WHERE vet_id = 4 AND leave_date = '{$emgDate}'")->fetchColumn() === 1, 'Emergency leave saved in DB');

// Vet prescription (optional file omitted)
$t = tok("{$base}/index.php?page=vet-prescription", $cV);
ok(req("{$base}/index.php?page=vet-prescription", 'POST', [
    'csrf_token' => $t, 'pet_id' => 1, 'visit_date' => date('Y-m-d'),
    'record_type' => 'prescription', 'title' => 'Allergy Relief',
    'dosage' => 'Half tablet daily', 'notes' => 'Follow up in 7 days.',
], $cV)['s'] === 302, 'Vet prescription saved without optional file');

// --- 9. Shelter: Add / Edit / Delete Animal, Approve App, Foster, Medical, Expense, Bio, Story, Message ---
ok(login($base, 'happypaws@petcare.com', 'Pass@1234', $cS)['s'] === 302, 'Shelter login');
$t = tok("{$base}/index.php?page=shelter-animals", $cS);
ok(req("{$base}/index.php?page=shelter-animals", 'POST', [
    'csrf_token' => $t, 'name' => 'Luna', 'species' => 'cat', 'breed' => 'Siamese',
    'age' => '1', 'gender' => 'Female', 'health' => 'Healthy', 'description' => 'Sweet kitten',
    'photo' => new CURLFile($png, 'image/png', 'ok.png'),
], $cS)['s'] === 302, 'Shelter add animal succeeds');
$lunaId = (int)$pdo->query("SELECT id FROM adoption_listings WHERE name = 'Luna' LIMIT 1")->fetchColumn();

$t = tok("{$base}/index.php?page=shelter-edit-animal&id={$lunaId}", $cS);
ok(req("{$base}/index.php?page=shelter-edit-animal&id={$lunaId}", 'POST', [
    'csrf_token' => $t, 'id' => $lunaId, 'name' => 'Luna Star', 'species' => 'cat', 'breed' => 'Siamese',
    'age' => '1.5', 'gender' => 'Female', 'health' => 'Vaccinated', 'status' => 'available', 'description' => 'Updated bio',
], $cS)['s'] === 302, 'Shelter edit animal succeeds');

$t = tok("{$base}/index.php?page=shelter-animals", $cS);
ok(req("{$base}/index.php?page=shelter-delete-animal", 'POST', ['csrf_token' => $t, 'id' => $lunaId], $cS)['s'] === 302, 'Shelter delete animal succeeds');

$t = tok("{$base}/index.php?page=shelter-apps", $cS);
ok(req("{$base}/index.php?page=shelter-app-decide", 'POST', [
    'csrf_token' => $t, 'id' => $mithiAppId, 'decision' => 'approve',
], $cS)['s'] === 302, 'Shelter approves Mithi adoption application');
ok((string)$pdo->query("SELECT status FROM adoption_listings WHERE id = 2")->fetchColumn() === 'adopted', 'Mithi marked adopted');

$t = tok("{$base}/index.php?page=shelter-foster", $cS);
ok(req("{$base}/index.php?page=shelter-foster", 'POST', [
    'csrf_token' => $t, 'listing_id' => 1, 'foster_name' => 'Hasan Family',
    'location' => 'Banani, Dhaka', 'start_date' => date('Y-m-d'),
], $cS)['s'] === 302, 'Shelter assign foster succeeds');

$t = tok("{$base}/index.php?page=shelter-medical", $cS);
ok(req("{$base}/index.php?page=shelter-medical", 'POST', [
    'csrf_token' => $t, 'listing_id' => 1, 'treatment' => 'Checkup',
    'vet_name' => 'Dr. Karim', 'log_date' => date('Y-m-d'), 'notes' => 'Healthy',
], $cS)['s'] === 302, 'Shelter medical log added');

$t = tok("{$base}/index.php?page=shelter-donations", $cS);
ok(req("{$base}/index.php?page=shelter-donations", 'POST', [
    'csrf_token' => $t, 'title' => 'Cat Food', 'amount' => '1200', 'spent_on' => date('Y-m-d'),
], $cS)['s'] === 302, 'Shelter add expense succeeds');

$t = tok("{$base}/index.php?page=shelter-success", $cS);
ok(req("{$base}/index.php?page=shelter-success", 'POST', ['csrf_token' => $t, 'form_type' => 'bio', 'bio' => 'Updated mission statement.'], $cS)['s'] === 302, 'Shelter bio updated');
ok(req("{$base}/index.php?page=shelter-success", 'POST', [
    'csrf_token' => $t, 'form_type' => 'story', 'pet_name' => 'Hero', 'breed' => 'Local Mixed',
    'adopter_name' => 'Ali Family', 'adopted_on' => date('Y-m-d'), 'quote' => 'Best decision ever!',
    'photo' => new CURLFile($png, 'image/png', 'ok.png'),
], $cS)['s'] === 302, 'Shelter success story published');
ok(req("{$base}/index.php?page=shelter-success", 'POST', [
    'csrf_token' => $t, 'form_type' => 'message', 'receiver_id' => 2,
    'subject' => 'Pickup Details', 'body' => 'Please visit our shelter tomorrow at 11 AM for Mithi!',
], $cS)['s'] === 302, 'Shelter direct message sent');

// --- 10. Manager: User CRUD (incl self-delete blocked), Approve Rehome, Broadcast + Deactivate, Ban Active User ---
ok(login($base, 'sadia@petcare.com', 'Pass@1234', $cSa, true)['s'] === 302, 'Sadia login before ban');
ok(login($base, 'manager@petcare.com', 'Pass@1234', $cM)['s'] === 302, 'Manager login');

$t = tok("{$base}/index.php?page=manager-user-form", $cM);
ok(req("{$base}/index.php?page=manager-user-form", 'POST', [
    'csrf_token' => $t, 'name' => 'Temp User', 'email' => 'tempuser@test.com', 'phone' => '01799999999',
    'password' => 'Test@1234', 'role' => 'owner', 'status' => 'active', 'city' => 'Dhaka', 'address' => 'Test Addr',
], $cM)['s'] === 302, 'Manager create user succeeds');
$tempUserId = (int)$pdo->query("SELECT id FROM users WHERE email = 'tempuser@test.com' LIMIT 1")->fetchColumn();

$t = tok("{$base}/index.php?page=manager-users", $cM);
req("{$base}/index.php?page=manager-user-delete", 'POST', ['csrf_token' => $t, 'id' => 1], $cM);
ok((int)$pdo->query("SELECT COUNT(*) FROM users WHERE id = 1")->fetchColumn() === 1, 'Manager cannot delete self');
ok(req("{$base}/index.php?page=manager-user-delete", 'POST', ['csrf_token' => $t, 'id' => $tempUserId], $cM)['s'] === 302, 'Manager delete temp user succeeds');
ok((int)$pdo->query("SELECT COUNT(*) FROM users WHERE id = {$tempUserId}")->fetchColumn() === 0, 'Temp user deleted from DB');

// Approve Snowy (#3) via correct POST route manager-moderate
$t = tok("{$base}/index.php?page=manager-modify", $cM);
ok(req("{$base}/index.php?page=manager-moderate", 'POST', [
    'csrf_token' => $t, 'target_type' => 'listing', 'target_id' => 3, 'action' => 'approve_listing',
], $cM)['s'] === 302, 'Manager approves pending rehome listing (Snowy)');
ok(str_contains(req("{$base}/index.php?page=home")['b'], 'Snowy'), 'Approved rehome listing Snowy visible on public home');

// Broadcast alert + verify banner + deactivate
$t = tok("{$base}/index.php?page=manager-broadcast", $cM);
ok(req("{$base}/index.php?page=manager-broadcast", 'POST', [
    'csrf_token' => $t, 'sub_action' => 'create', 'type' => 'disease', 'urgency' => 'high',
    'message' => 'Free rabies vaccination camp this Friday in Dhaka!',
], $cM)['s'] === 302, 'Manager broadcasts emergency alert');
ok(str_contains(req("{$base}/index.php?page=home")['b'], 'Free rabies vaccination camp'), 'Alert banner renders on home');
$alertId = (int)$pdo->query("SELECT id FROM alerts ORDER BY id DESC LIMIT 1")->fetchColumn();
ok(req("{$base}/index.php?page=manager-broadcast", 'POST', [
    'csrf_token' => $t, 'sub_action' => 'deactivate', 'id' => $alertId,
], $cM)['s'] === 302, 'Manager deactivates alert');
ok(!str_contains(req("{$base}/index.php?page=home")['b'], 'Free rabies vaccination camp'), 'Deactivated alert banner removed from home');

// Ban Sadia via manager-report-action & verify immediate forced logout on next request
$t = tok("{$base}/index.php?page=manager-reports", $cM);
ok(req("{$base}/index.php?page=manager-report-action", 'POST', [
    'csrf_token' => $t, 'report_id' => $abuseReportId, 'action' => 'ban',
], $cM)['s'] === 302, 'Manager bans reported user Sadia');
ok((string)$pdo->query("SELECT status FROM users WHERE id = 3")->fetchColumn() === 'suspended', 'Sadia status is suspended');
ok((int)$pdo->query("SELECT COUNT(*) FROM remember_tokens WHERE user_id = 3")->fetchColumn() === 0, 'Sadia remember tokens deleted');
$sadiaNext = req("{$base}/index.php?page=owner-dashboard", 'GET', [], $cSa);
ok($sadiaNext['s'] === 302 && str_contains($sadiaNext['h']['location'][0] ?? '', 'login'), 'Banned user immediately forced out to login');

echo "Extended E2E Tests Completed: {$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
