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
    exit("Failed to reset DB before integration tests.\n");
}


$port = 8099;
$base = "http://127.0.0.1:{$port}";
$cmd = [
    $php, '-d', 'display_errors=1', '-d', 'error_reporting=32767',
    '-S', "127.0.0.1:{$port}", '-t', $root . '/public',
];
$logFile = sys_get_temp_dir() . '/petcare_srv_' . bin2hex(random_bytes(3)) . '.log';
$proc = proc_open($cmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $logFile, 'w'],
    2 => ['file', $logFile, 'a'],
], $pipes);
if (!is_resource($proc)) {
    exit("Failed to start PHP built-in server.\n");
}

$tmpDir = sys_get_temp_dir() . '/petcare_it_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0775, true);

register_shutdown_function(static function () use (&$proc, $tmpDir, $logFile): void {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    foreach (glob($tmpDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpDir);
    @unlink($logFile);
});

// Wait for server readiness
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
    exit("PHP built-in server did not start in time.\n");
}

$pass = 0;
$fail = 0;
$phpWarnings = [];

function check(bool $cond, string $label): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "[FAIL] {$label}\n";
    }
}

function httpReq(string $url, string $method = 'GET', array $postFields = [], string $cookieFile = '', bool $follow = false): array
{
    global $phpWarnings;
    $ch = curl_init($url);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$headers): int {
            $trim = trim($line);
            if ($trim !== '' && str_contains($trim, ':')) {
                [$k, $v] = explode(':', $trim, 2);
                $headers[strtolower(trim($k))][] = trim($v);
            }
            return strlen($line);
        },
    ]);
    if ($cookieFile !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    }
    $body = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    
    if (preg_match('/\b(Fatal error|Warning|Notice|Deprecated|Parse error)\b\s*:/i', $body, $m)) {
        $phpWarnings[] = "{$method} {$url} -> {$m[0]} " . substr(strip_tags($body), 0, 180);
    }

    return ['status' => $code, 'body' => $body, 'headers' => $headers];
}

function extractCsrf(string $html): string
{
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function loginAs(string $base, string $email, string $password, string $cookieFile, bool $remember = false): array
{
    $get = httpReq("{$base}/index.php?page=login", 'GET', [], $cookieFile);
    $csrf = extractCsrf($get['body']);
    $fields = ['csrf_token' => $csrf, 'email' => $email, 'password' => $password];
    if ($remember) {
        $fields['remember'] = '1';
    }
    return httpReq("{$base}/index.php?page=login", 'POST', $fields, $cookieFile, false);
}

function getPageCsrf(string $url, string $cookieFile): string
{
    $res = httpReq($url, 'GET', [], $cookieFile);
    return extractCsrf($res['body']);
}

echo "=== Running Integration & Security Tests ===\n";


$home = httpReq("{$base}/index.php?page=home");
check($home['status'] === 200, 'Guest home returns 200');
check(str_contains($home['body'], 'window.APP_BASE = ""') && !str_contains($home['body'], '\\\\'), 'window.APP_BASE is clean with no Windows backslash');
check(str_contains($home['body'], 'href="/assets/css/style.css"'), 'CSS asset URL starts cleanly with /assets/');
check(($home['headers']['x-frame-options'][0] ?? '') === 'DENY', 'Header X-Frame-Options: DENY present');
check(($home['headers']['x-content-type-options'][0] ?? '') === 'nosniff', 'Header X-Content-Type-Options: nosniff present');
check(isset($home['headers']['referrer-policy']), 'Header Referrer-Policy present');

foreach (['config', 'core', 'controllers', 'models', 'views', 'database', 'storage', 'tests'] as $dir) {
    $ht = $root . '/' . $dir . '/.htaccess';
    check(is_file($ht) && str_contains((string)file_get_contents($ht), 'Require all denied'), ".htaccess denies {$dir}/");
}
check(is_file($root . '/public/uploads/.htaccess'), 'public/uploads/.htaccess exists');


check(httpReq("{$base}/index.php?page=vets")['status'] === 200, 'Guest vets returns 200');
check(httpReq("{$base}/index.php?page=vet-profile&id=4")['status'] === 200, 'Guest vet-profile returns 200');
check(httpReq("{$base}/index.php?page=shelter-profile&id=6")['status'] === 200, 'Guest shelter-profile returns 200');
check(httpReq("{$base}/index.php?page=donation")['status'] === 200, 'Guest donation returns 200');
check(httpReq("{$base}/index.php?page=register")['status'] === 200, 'Guest register returns 200');
check(httpReq("{$base}/index.php?page=register-owner")['status'] === 200, 'Guest register-owner returns 200');
check(httpReq("{$base}/index.php?page=register-vet")['status'] === 200, 'Guest register-vet returns 200');
check(httpReq("{$base}/index.php?page=register-shelter")['status'] === 200, 'Guest register-shelter returns 200');
check(httpReq("{$base}/index.php?page=nonexistent-page")['status'] === 404, 'Unknown route returns 404');


$guestOwner = httpReq("{$base}/index.php?page=owner-dashboard");
check($guestOwner['status'] === 302 && str_contains($guestOwner['headers']['location'][0] ?? '', 'login'), 'Guest blocked from owner-dashboard -> login');

// --- 3. Auth Cookie Flags + Role Logins ---
$cOwner   = $tmpDir . '/owner.cookie';
$cSadia   = $tmpDir . '/sadia.cookie';
$cVet     = $tmpDir . '/vet.cookie';
$cShelter = $tmpDir . '/shelter.cookie';
$cManager = $tmpDir . '/manager.cookie';

$lo = loginAs($base, 'owner@petcare.com', 'Pass@1234', $cOwner, true);
check($lo['status'] === 302 && str_contains($lo['headers']['location'][0] ?? '', 'owner-dashboard'), 'Owner login redirects to owner-dashboard');
$setCookies = implode(' | ', $lo['headers']['set-cookie'] ?? []);
check(str_contains($setCookies, 'remember_me='), 'Remember-me cookie issued');
check(stripos($setCookies, 'HttpOnly') !== false, 'Cookies carry HttpOnly flag');
check(stripos($setCookies, 'SameSite=Lax') !== false, 'Cookies carry SameSite=Lax flag');

check(loginAs($base, 'sadia@petcare.com', 'Pass@1234', $cSadia)['status'] === 302, 'Sadia login succeeds');
check(loginAs($base, 'drkarim@petcare.com', 'Pass@1234', $cVet)['status'] === 302, 'Vet (Dr. Karim) login succeeds');
check(loginAs($base, 'happypaws@petcare.com', 'Pass@1234', $cShelter)['status'] === 302, 'Shelter login succeeds');
check(loginAs($base, 'manager@petcare.com', 'Pass@1234', $cManager)['status'] === 302, 'Manager login succeeds');


$cPending = $tmpDir . '/pending.cookie';
$pendRes = loginAs($base, 'drsalam@petcare.com', 'Pass@1234', $cPending);
check($pendRes['status'] === 200 && str_contains($pendRes['body'], 'pending Platform Manager verification'), 'Pending vet blocked from logging in');


foreach (['owner-dashboard', 'owner-pets', 'owner-add-pet', 'owner-medical', 'owner-book', 'owner-lost', 'owner-adopt', 'owner-rehome', 'owner-messages'] as $pg) {
    $pRes = httpReq("{$base}/index.php?page={$pg}", 'GET', [], $cOwner);
    check($pRes['status'] === 200, "Owner GET {$pg} = 200");
    if ($pg === 'owner-add-pet') {
        check(str_contains($pRes['body'], '<datalist id="dogBreedList">') && str_contains($pRes['body'], 'Local Mixed'), 'owner-add-pet renders Breed API datalist with Local Mixed');
    }
}
foreach (['vet-dashboard', 'vet-services', 'vet-calendar', 'vet-patients', 'vet-prescription', 'vet-messages'] as $pg) {
    check(httpReq("{$base}/index.php?page={$pg}", 'GET', [], $cVet)['status'] === 200, "Vet GET {$pg} = 200");
}
foreach (['shelter-dashboard', 'shelter-animals', 'shelter-apps', 'shelter-foster', 'shelter-medical', 'shelter-donations', 'shelter-success'] as $pg) {
    check(httpReq("{$base}/index.php?page={$pg}", 'GET', [], $cShelter)['status'] === 200, "Shelter GET {$pg} = 200");
}
foreach (['manager-dashboard', 'manager-users', 'manager-user-form', 'manager-verify', 'manager-reports', 'manager-modify', 'manager-broadcast', 'manager-health'] as $pg) {
    check(httpReq("{$base}/index.php?page={$pg}", 'GET', [], $cManager)['status'] === 200, "Manager GET {$pg} = 200");
}


check(httpReq("{$base}/index.php?page=manager-dashboard", 'GET', [], $cOwner)['status'] === 403, 'Owner blocked from manager-dashboard (403)');
check(httpReq("{$base}/index.php?page=vet-services", 'GET', [], $cOwner)['status'] === 403, 'Owner blocked from vet-services (403)');
check(httpReq("{$base}/index.php?page=shelter-apps", 'GET', [], $cVet)['status'] === 403, 'Vet blocked from shelter-apps (403)');
check(httpReq("{$base}/index.php?page=owner-pets", 'GET', [], $cShelter)['status'] === 403, 'Shelter blocked from owner-pets (403)');


check(httpReq("{$base}/index.php?page=owner-edit-pet&id=3", 'GET', [], $cOwner)['status'] === 404, 'IDOR: Owner cannot edit another owner pet (404)');

check(httpReq("{$base}/index.php?page=file&type=license&id=4", 'GET', [], $cOwner)['status'] === 403, 'IDOR: Owner cannot view vet license (403)');
check(httpReq("{$base}/index.php?page=file&type=certificate&id=6", 'GET', [], $cOwner)['status'] === 403, 'IDOR: Owner cannot view shelter cert (403)');

$licRes = httpReq("{$base}/index.php?page=file&type=license&id=5", 'GET', [], $cManager);
check($licRes['status'] === 200 && str_contains($licRes['body'], '%PDF'), 'Manager can download pending vet license PDF');

$rxOk = httpReq("{$base}/index.php?page=file&type=prescription&id=1", 'GET', [], $cOwner);
check($rxOk['status'] === 200 && str_contains($rxOk['body'], '%PDF'), 'Owner can download own pet prescription');
check(httpReq("{$base}/index.php?page=file&type=prescription&id=1", 'GET', [], $cSadia)['status'] === 403, 'Other owner blocked from prescription (403)');


$noCsrf = httpReq("{$base}/index.php?page=owner-delete-pet", 'POST', ['id' => 1], $cOwner);
check($noCsrf['status'] === 403, 'POST without CSRF token returns 403');
$badCsrf = httpReq("{$base}/index.php?page=owner-delete-pet", 'POST', ['id' => 1, 'csrf_token' => str_repeat('a', 64)], $cOwner);
check($badCsrf['status'] === 403, 'POST with wrong CSRF token returns 403');



$apiPost = httpReq("{$base}/api.php?action=pets.search", 'POST', ['q' => 'Bruno']);
check($apiPost['status'] === 405, 'API rejects POST with 405');


check(httpReq("{$base}/api.php?action=does.notexist")['status'] === 404, 'API unknown action returns 404');


$pApi = httpReq("{$base}/api.php?action=pets.search&q=Bruno&species=dog");
$pJson = json_decode($pApi['body'], true);
check($pApi['status'] === 200 && ($pJson['success'] ?? false) === true && ($pJson['data']['count'] ?? 0) === 1, 'API pets.search returns Bruno');

$badSpecies = httpReq("{$base}/api.php?action=pets.search&species=dragon");
check($badSpecies['status'] === 422, 'API pets.search rejects invalid species with 422');


$vApi = json_decode(httpReq("{$base}/api.php?action=vets.search&q=Karim")['body'], true);
check(($vApi['success'] ?? false) === true && ($vApi['data']['count'] ?? 0) >= 1, 'API vets.search finds Dr. Karim');


check(httpReq("{$base}/api.php?action=medical.search")['status'] === 401, 'API medical.search returns 401 for guest');
check(httpReq("{$base}/api.php?action=medical.search", 'GET', [], $cVet)['status'] === 403, 'API medical.search returns 403 for vet');
$mOwner = json_decode(httpReq("{$base}/api.php?action=medical.search&q=Tommy", 'GET', [], $cOwner)['body'], true);
check(($mOwner['success'] ?? false) === true && ($mOwner['data']['count'] ?? -1) === 0, 'API medical.search enforces owner isolation');


$patApi = json_decode(httpReq("{$base}/api.php?action=patients.search&q=Bruno&species=dog", 'GET', [], $cVet)['body'], true);
check(($patApi['success'] ?? false) === true && ($patApi['data']['count'] ?? 0) === 1, 'API patients.search returns Bruno for Dr. Karim');


$smApi = json_decode(httpReq("{$base}/api.php?action=shelter-medical.search&q=Bruno", 'GET', [], $cShelter)['body'], true);
check(($smApi['success'] ?? false) === true && ($smApi['data']['count'] ?? 0) >= 1, 'API shelter-medical.search finds Bruno log');


check(httpReq("{$base}/api.php?action=users.search", 'GET', [], $cOwner)['status'] === 403, 'API users.search returns 403 for owner');
$uApi = json_decode(httpReq("{$base}/api.php?action=users.search&role=vet", 'GET', [], $cManager)['body'], true);
check(($uApi['success'] ?? false) === true && ($uApi['data']['count'] ?? 0) === 2, 'API users.search returns 2 vets for manager');


$sqliApi = json_decode(httpReq("{$base}/api.php?action=pets.search&q=" . urlencode("' OR '1'='1"))['body'], true);
check(($sqliApi['success'] ?? false) === true && ($sqliApi['data']['count'] ?? -1) === 0, 'API pets.search immune to SQLi');


$xss = "<script>alert('xss')</script>";
$reflected = httpReq("{$base}/index.php?page=home&q=" . urlencode($xss));
check(!str_contains($reflected['body'], $xss), 'Reflected XSS escaped on home');

$csrfMsg = getPageCsrf("{$base}/index.php?page=owner-messages", $cOwner);
httpReq("{$base}/index.php?page=owner-messages", 'POST', [
    'csrf_token' => $csrfMsg, 'receiver_id' => 4, 'subject' => 'XSS Test', 'body' => 'Hello doctor ' . $xss,
], $cOwner);
$vetInbox = httpReq("{$base}/index.php?page=vet-messages", 'GET', [], $cVet);
check(!str_contains($vetInbox['body'], $xss) && str_contains($vetInbox['body'], '&lt;script&gt;'), 'Stored XSS escaped in vet inbox');


$fakeImg = $tmpDir . '/shell.jpg';
file_put_contents($fakeImg, "<?php echo 'evil'; ?>");
$csrfAddPet = getPageCsrf("{$base}/index.php?page=owner-add-pet", $cOwner);
$uploadRes = httpReq("{$base}/index.php?page=owner-add-pet", 'POST', [
    'csrf_token' => $csrfAddPet, 'name' => 'HackPet', 'species' => 'dog', 'breed' => 'Labrador',
    'gender' => 'Male', 'age' => '2', 'weight' => '10',
    'photo' => new CURLFile($fakeImg, 'image/jpeg', 'shell.jpg'),
], $cOwner);
check($uploadRes['status'] === 200 && str_contains($uploadRes['body'], 'Only JPG, PNG, or WEBP'), 'Fake PHP-as-JPG upload rejected by finfo');


$csrfVer = getPageCsrf("{$base}/index.php?page=manager-verify", $cManager);
$verRes = httpReq("{$base}/index.php?page=manager-verify-decide", 'POST', [
    'csrf_token' => $csrfVer, 'user_id' => 5, 'decision' => 'approve',
], $cManager);
check($verRes['status'] === 302, 'Manager approves pending vet');
$salamNow = loginAs($base, 'drsalam@petcare.com', 'Pass@1234', $tmpDir . '/salam_ok.cookie');
check($salamNow['status'] === 302 && str_contains($salamNow['headers']['location'][0] ?? '', 'vet-dashboard'), 'Approved vet can now log in');


$csrfHealth = getPageCsrf("{$base}/index.php?page=manager-health", $cManager);
httpReq("{$base}/index.php?page=manager-health", 'POST', [
    'csrf_token' => $csrfHealth, 'sub_action' => 'toggle', 'enabled' => '1', 'message' => 'Scheduled test maintenance',
], $cManager);
check(httpReq("{$base}/index.php?page=home")['status'] === 503, 'Maintenance returns 503 for guest');
check(httpReq("{$base}/index.php?page=owner-dashboard", 'GET', [], $cOwner)['status'] === 503, 'Maintenance returns 503 for owner');
check(httpReq("{$base}/api.php?action=pets.search")['status'] === 503, 'Maintenance returns 503 JSON on API');
check(httpReq("{$base}/index.php?page=manager-health", 'GET', [], $cManager)['status'] === 200, 'Manager bypasses maintenance mode (200)');


$csrfHealth2 = getPageCsrf("{$base}/index.php?page=manager-health", $cManager);
httpReq("{$base}/index.php?page=manager-health", 'POST', [
    'csrf_token' => $csrfHealth2, 'sub_action' => 'toggle', 'message' => 'Back online',
], $cManager);
check(httpReq("{$base}/index.php?page=home")['status'] === 200, 'Site returns 200 after maintenance disabled');


$csrfOut = getPageCsrf("{$base}/index.php?page=owner-dashboard", $cOwner);
$logoutRes = httpReq("{$base}/index.php?page=logout", 'POST', ['csrf_token' => $csrfOut], $cOwner);
check($logoutRes['status'] === 302, 'Logout redirects cleanly');
check(httpReq("{$base}/index.php?page=owner-dashboard", 'GET', [], $cOwner)['status'] === 302, 'After logout protected page redirects to login');

$cBrute = $tmpDir . '/brute.cookie';
for ($i = 0; $i < 5; $i++) {
    loginAs($base, 'owner@petcare.com', 'WrongPass@9', $cBrute);
}
$lockedRes = loginAs($base, 'owner@petcare.com', 'Pass@1234', $cBrute);
check(str_contains($lockedRes['body'], 'Too many failed login attempts'), '6th login attempt locked out for 15 min');


check(count($phpWarnings) === 0, 'Zero PHP warnings/notices/deprecations in responses');
if ($phpWarnings) {
    foreach ($phpWarnings as $w) {
        echo "  [WARN] {$w}\n";
    }
}

echo "Integration & Security Tests Completed: {$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
