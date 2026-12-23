<?php
declare(strict_types=1);


if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$host = 'localhost';
$dbname = 'pet_care_network';
$user = 'root';
$pass = '';

$pdo = new PDO(
    "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
    $user,
    $pass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$reset = in_array('--reset', $argv, true);
if ($reset) {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $tables = [
        'page_views', 'activity_logs', 'maintenance_windows', 'reports', 'alerts',
        'success_stories', 'shelter_expenses', 'donations', 'messages', 'reviews',
        'lost_pets', 'shelter_medical_logs', 'fosters', 'adoption_applications',
        'adoption_listings', 'medical_records', 'appointments', 'vet_leaves',
        'vet_schedules', 'services', 'pets', 'login_attempts', 'remember_tokens',
        'shelter_profiles', 'vet_profiles', 'users',
    ];
    foreach ($tables as $t) {
        $pdo->exec("TRUNCATE TABLE `{$t}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}


$stmtSetting = $pdo->prepare(
    'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
);
$stmtSetting->execute(['k' => 'maintenance_mode', 'v' => '0']);
$stmtSetting->execute([
    'k' => 'maintenance_message',
    'v' => 'Pet Care & Adoption Network is undergoing scheduled maintenance. Please check back shortly.',
]);


$root = dirname(__DIR__);
$licDir = $root . '/storage/private/licenses';
$certDir = $root . '/storage/private/certificates';
$rxDir = $root . '/storage/private/prescriptions';
foreach ([$licDir, $certDir, $rxDir] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0775, true);
    }
}
$minimalPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R >>endobj\n4 0 obj<< /Length 44 >>stream\nBT /F1 12 Tf 20 100 Td (Sample Document) Tj ET\nendstream\nendobj\nxref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000201 00000 n \ntrailer<< /Size 5 /Root 1 0 R >>\nstartxref\n295\n%%EOF\n";
foreach (['karim-license.pdf', 'salam-license.pdf'] as $f) {
    file_put_contents($licDir . '/' . $f, $minimalPdf);
}
foreach (['happypaws-cert.pdf', 'pawsrescue-cert.pdf'] as $f) {
    file_put_contents($certDir . '/' . $f, $minimalPdf);
}
file_put_contents($rxDir . '/bruno-rx-sample.pdf', $minimalPdf);


$imgSrc = $root . '/public/assets/img';
$copyImg = static function (string $srcName, string $destRel) use ($root, $imgSrc): ?string {
    $src = $imgSrc . '/' . $srcName;
    $dst = $root . '/public/uploads/' . $destRel;
    if (!is_dir(dirname($dst))) {
        mkdir(dirname($dst), 0775, true);
    }
    if (is_file($src)) {
        copy($src, $dst);
        return $destRel;
    }
    return null;
};

$upBruno = $copyImg('bruno.jpg', 'pets/demo-bruno.jpg');
$upMithi = $copyImg('mithi-cat.jpg', 'pets/demo-mithi.jpg');
$upListBruno = $copyImg('bruno.jpg', 'listings/demo-bruno.jpg');
$upListMithi = $copyImg('mithi-cat.jpg', 'listings/demo-mithi.jpg');
$upLostRocky = $copyImg('rocky.webp', 'lost/demo-rocky.webp');
$upLostMitu = $copyImg('mitu.jfif', 'lost/demo-mitu.jfif');
$upStory1 = $copyImg('success-story-1.jpg', 'stories/demo-story-1.jpg');
$upStory2 = $copyImg('success-story-2.jpg', 'stories/demo-story-2.jpg');


$existing = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE email = 'manager@petcare.com'")->fetchColumn();
if ($existing > 0 && !$reset) {
    echo "Demo data already seeded. Use --reset to recreate.\n";
    exit(0);
}

$hash = password_hash('Pass@1234', PASSWORD_DEFAULT);

$insertUser = $pdo->prepare(
    'INSERT INTO users (name, email, phone, password_hash, role, gender, address, city, status, last_login_at)
     VALUES (:name, :email, :phone, :hash, :role, :gender, :address, :city, :status, NOW())'
);

$users = [
    'manager' => ['Platform Manager', 'manager@petcare.com', '01700000001', 'manager', 'Male', 'AIUB Road, Kuril', 'Dhaka', 'active'],
    'rahim'   => ['Rahim Uddin', 'owner@petcare.com', '01711111111', 'owner', 'Male', 'House 12, Road 5, Dhanmondi', 'Dhaka', 'active'],
    'sadia'   => ['Sadia Islam', 'sadia@petcare.com', '01822222222', 'owner', 'Female', 'House 4, Sector 7, Uttara', 'Dhaka', 'active'],
    'karim'   => ['Dr. Karim', 'drkarim@petcare.com', '01733333333', 'vet', 'Male', 'Banani Road 11, Dhaka', 'Dhaka', 'active'],
    'salam'   => ['Dr. Salam', 'drsalam@petcare.com', '01944444444', 'vet', 'Male', 'Gulshan 2, Dhaka', 'Dhaka', 'pending'],
    'happy'   => ['Happy Paws Shelter', 'happypaws@petcare.com', '01655555555', 'shelter', null, 'Mirpur 10, Dhaka', 'Dhaka', 'active'],
    'paws'    => ['Paws Rescue NGO', 'pawsrescue@petcare.com', '01566666666', 'shelter', null, 'Agrabad, Chittagong', 'Chittagong', 'pending'],
];

$uid = [];
foreach ($users as $key => [$name, $email, $phone, $role, $gender, $addr, $city, $status]) {
    $insertUser->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'hash' => $hash,
        'role' => $role,
        'gender' => $gender,
        'address' => $addr,
        'city' => $city,
        'status' => $status,
    ]);
    $uid[$key] = (int)$pdo->lastInsertId();
}


$insVet = $pdo->prepare(
    'INSERT INTO vet_profiles (user_id, clinic_name, reg_number, license_file, services_offered, accepting_patients, bio, verified_at)
     VALUES (:uid, :clinic, :reg, :lic, :srv, 1, :bio, :ver)'
);
$insVet->execute([
    'uid' => $uid['karim'],
    'clinic' => 'CarePlus Veterinary Clinic',
    'reg' => 'BVC-2020-1042',
    'lic' => 'licenses/karim-license.pdf',
    'srv' => 'Grooming, Vaccination, Surgery, Checkup',
    'bio' => 'Compassionate small-animal veterinarian with 10+ years of experience treating dogs and cats in Dhaka.',
    'ver' => date('Y-m-d H:i:s'),
]);
$insVet->execute([
    'uid' => $uid['salam'],
    'clinic' => 'Healthy Tails Animal Care',
    'reg' => 'BVC-2024-8821',
    'lic' => 'licenses/salam-license.pdf',
    'srv' => 'Vaccination, Checkup',
    'bio' => 'Feline specialist awaiting platform verification.',
    'ver' => null,
]);


$insShelter = $pdo->prepare(
    'INSERT INTO shelter_profiles (user_id, org_name, reg_number, certificate_file, bio, verified_at)
     VALUES (:uid, :org, :reg, :cert, :bio, :ver)'
);
$insShelter->execute([
    'uid' => $uid['happy'],
    'org' => 'Happy Paws Shelter',
    'reg' => 'NGO-DHK-2020-019',
    'cert' => 'certificates/happypaws-cert.pdf',
    'bio' => 'Rescuing, healing, and finding loving homes since 2020.',
    'ver' => date('Y-m-d H:i:s'),
]);
$insShelter->execute([
    'uid' => $uid['paws'],
    'org' => 'Paws Rescue NGO',
    'reg' => 'NGO-CTG-2024-087',
    'cert' => 'certificates/pawsrescue-cert.pdf',
    'bio' => 'Stray rescue initiative in Chittagong awaiting verification.',
    'ver' => null,
]);


$insSrv = $pdo->prepare('INSERT INTO services (vet_id, name, price, duration_min) VALUES (:vet, :name, :price, :dur)');
$services = [
    ['General Checkup', 500.00, 30],
    ['Vaccination', 800.00, 30],
    ['Deworming', 300.00, 30],
    ['Surgery (Minor)', 2500.00, 60],
];
$srvIds = [];
foreach ($services as [$sName, $sPrice, $sDur]) {
    $insSrv->execute(['vet' => $uid['karim'], 'name' => $sName, 'price' => $sPrice, 'dur' => $sDur]);
    $srvIds[] = (int)$pdo->lastInsertId();
}


$insSch = $pdo->prepare(
    'INSERT INTO vet_schedules (vet_id, day_of_week, start_time, end_time, slot_minutes, effective_from, effective_to)
     VALUES (:vet, :dow, :st, :et, 30, :ef, :et_date)'
);
$today = date('Y-m-d');
$in45 = date('Y-m-d', strtotime('+45 days'));
foreach ([0, 1, 2, 3, 4, 6] as $dow) {
    $insSch->execute([
        'vet' => $uid['karim'],
        'dow' => $dow,
        'st' => '09:00:00',
        'et' => '17:00:00',
        'ef' => $today,
        'et_date' => $in45,
    ]);
}


$insPet = $pdo->prepare(
    'INSERT INTO pets (owner_id, name, species, breed, age, weight, gender, photo)
     VALUES (:owner, :name, :species, :breed, :age, :weight, :gender, :photo)'
);
$insPet->execute([
    'owner' => $uid['rahim'], 'name' => 'Bruno', 'species' => 'dog', 'breed' => 'Labrador',
    'age' => 3.0, 'weight' => 28.00, 'gender' => 'Male', 'photo' => $upBruno,
]);
$petBruno = (int)$pdo->lastInsertId();

$insPet->execute([
    'owner' => $uid['rahim'], 'name' => 'Mitu', 'species' => 'cat', 'breed' => 'Persian',
    'age' => 1.0, 'weight' => 4.00, 'gender' => 'Female', 'photo' => $upMithi,
]);
$petMitu = (int)$pdo->lastInsertId();


$insPet->execute([
    'owner' => $uid['sadia'], 'name' => 'Tommy', 'species' => 'dog', 'breed' => 'German Shepherd',
    'age' => 2.5, 'weight' => 32.00, 'gender' => 'Male', 'photo' => $upBruno,
]);
$petTommy = (int)$pdo->lastInsertId();


$pastDate = date('Y-m-d', strtotime('-7 days'));
$futureDate = date('Y-m-d', strtotime('+3 days'));
if ((int)date('N', strtotime($futureDate)) === 5) { // Avoid Friday off-day
    $futureDate = date('Y-m-d', strtotime('+4 days'));
}

$insAppt = $pdo->prepare(
    'INSERT INTO appointments (owner_id, vet_id, pet_id, service_id, appt_date, start_time, end_time, reason, status)
     VALUES (:owner, :vet, :pet, :srv, :adate, :st, :et, :reason, :status)'
);
$insAppt->execute([
    'owner' => $uid['rahim'], 'vet' => $uid['karim'], 'pet' => $petBruno, 'srv' => $srvIds[0],
    'adate' => $pastDate, 'st' => '10:00:00', 'et' => '10:30:00', 'reason' => 'Annual checkup and rabies booster', 'status' => 'completed',
]);
$apptCompleted = (int)$pdo->lastInsertId();

$insAppt->execute([
    'owner' => $uid['rahim'], 'vet' => $uid['karim'], 'pet' => $petMitu, 'srv' => $srvIds[1],
    'adate' => $futureDate, 'st' => '11:00:00', 'et' => '11:30:00', 'reason' => 'Routine cat vaccination', 'status' => 'booked',
]);


$insMed = $pdo->prepare(
    'INSERT INTO medical_records (pet_id, vet_id, appointment_id, record_type, title, dosage, notes, file, visit_date)
     VALUES (:pet, :vet, :appt, :rtype, :title, :dosage, :notes, :file, :vdate)'
);
$insMed->execute([
    'pet' => $petBruno, 'vet' => $uid['karim'], 'appt' => $apptCompleted,
    'rtype' => 'vaccination', 'title' => 'Rabies Booster', 'dosage' => '1ml SC',
    'notes' => 'Tolerated vaccine well. Next booster due in 12 months.',
    'file' => 'prescriptions/bruno-rx-sample.pdf', 'vdate' => $pastDate,
]);
$insMed->execute([
    'pet' => $petMitu, 'vet' => $uid['karim'], 'appt' => null,
    'rtype' => 'checkup', 'title' => 'General Wellness Exam', 'dosage' => 'Vitamin drops 0.5ml daily',
    'notes' => 'Healthy weight and coat. Keep indoors.',
    'file' => null, 'vdate' => date('Y-m-d', strtotime('-20 days')),
]);
$insMed->execute([
    'pet' => $petTommy, 'vet' => $uid['karim'], 'appt' => null,
    'rtype' => 'treatment', 'title' => 'Deworming Dose', 'dosage' => '1 tablet orally',
    'notes' => 'Private record for Sadia pet Tommy.',
    'file' => null, 'vdate' => date('Y-m-d', strtotime('-14 days')),
]);


$insList = $pdo->prepare(
    'INSERT INTO adoption_listings (posted_by, source, name, species, breed, age, gender, health, description, rehome_reason, photo, status)
     VALUES (:by, :src, :name, :species, :breed, :age, :gender, :health, :desc, :reason, :photo, :status)'
);
$insList->execute([
    'by' => $uid['happy'], 'src' => 'shelter', 'name' => 'Bruno', 'species' => 'dog', 'breed' => 'Local Mixed',
    'age' => 4.0, 'gender' => 'Male', 'health' => 'Vaccinated & Healthy',
    'desc' => 'Friendly and energetic. Loves playing fetch and is great with kids.',
    'reason' => null, 'photo' => $upListBruno, 'status' => 'available',
]);
$listBruno = (int)$pdo->lastInsertId();

$insList->execute([
    'by' => $uid['happy'], 'src' => 'shelter', 'name' => 'Mithi', 'species' => 'cat', 'breed' => 'Persian',
    'age' => 1.0, 'gender' => 'Male', 'health' => 'Vaccinated & Litter Trained',
    'desc' => 'Calm and affectionate. Litter trained and very gentle.',
    'reason' => null, 'photo' => $upListMithi, 'status' => 'available',
]);
$listMithi = (int)$pdo->lastInsertId();

$insList->execute([
    'by' => $uid['sadia'], 'src' => 'rehome', 'name' => 'Snowy', 'species' => 'cat', 'breed' => 'Siamese',
    'age' => 2.0, 'gender' => 'Female', 'health' => 'Spayed & Healthy',
    'desc' => 'Playful indoor Siamese cat looking for a caring family.',
    'reason' => 'Relocating abroad for higher studies and cannot take Snowy along.',
    'photo' => $upListMithi, 'status' => 'pending',
]);


$pdo->prepare(
    'INSERT INTO adoption_applications (listing_id, applicant_id, full_name, phone, address, reason, status)
     VALUES (:lid, :aid, :fn, :ph, :addr, :reason, :st)'
)->execute([
    'lid' => $listBruno, 'aid' => $uid['sadia'], 'fn' => 'Sadia Islam',
    'ph' => '01822222222', 'addr' => 'House 4, Sector 7, Uttara, Dhaka',
    'reason' => 'We have a fenced garden and experience raising friendly dogs.', 'st' => 'pending',
]);


$pdo->prepare(
    'INSERT INTO fosters (listing_id, shelter_id, foster_name, location, start_date, status)
     VALUES (:lid, :sid, :fn, :loc, :sd, :st)'
)->execute([
    'lid' => $listMithi, 'sid' => $uid['happy'], 'fn' => 'Karim Family',
    'loc' => 'Uttara Sector 4, Dhaka', 'sd' => date('Y-m-d', strtotime('-10 days')), 'st' => 'active',
]);


$insSML = $pdo->prepare(
    'INSERT INTO shelter_medical_logs (listing_id, shelter_id, treatment, vet_name, log_date, notes)
     VALUES (:lid, :sid, :tr, :vn, :ld, :notes)'
);
$insSML->execute([
    'lid' => $listBruno, 'sid' => $uid['happy'], 'tr' => 'DHPP & Rabies Vaccination',
    'vn' => 'Dr. Karim', 'ld' => date('Y-m-d', strtotime('-12 days')), 'notes' => 'Healthy and active after vaccination.',
]);
$insSML->execute([
    'lid' => $listMithi, 'sid' => $uid['happy'], 'tr' => 'Deworming & Ear Cleaning',
    'vn' => 'Dr. Karim', 'ld' => date('Y-m-d', strtotime('-5 days')), 'notes' => 'Ready for adoption.',
]);


$insLost = $pdo->prepare(
    'INSERT INTO lost_pets (reporter_id, pet_name, species, breed, description, last_seen_location, lost_date, contact_phone, photo, status)
     VALUES (:rep, :name, :sp, :breed, :desc, :loc, :ldate, :ph, :photo, :st)'
);
$insLost->execute([
    'rep' => $uid['rahim'], 'name' => 'Rocky', 'sp' => 'dog', 'breed' => 'Labrador',
    'desc' => 'Black Labrador puppy wearing a red collar.', 'loc' => 'Dhanmondi 27',
    'ldate' => date('Y-m-d', strtotime('-3 days')), 'ph' => '01711111111', 'photo' => $upLostRocky, 'st' => 'lost',
]);
$insLost->execute([
    'rep' => $uid['sadia'], 'name' => 'Mitu', 'sp' => 'cat', 'breed' => 'Local Mixed',
    'desc' => 'White and brown kitten, very shy around strangers.', 'loc' => 'Mirpur 10',
    'ldate' => date('Y-m-d', strtotime('-2 days')), 'ph' => '01822222222', 'photo' => $upLostMitu, 'st' => 'lost',
]);


$insDon = $pdo->prepare(
    'INSERT INTO donations (shelter_id, donor_id, donor_name, donor_email, is_anonymous, amount, transaction_ref, status)
     VALUES (:sid, :did, :dn, :de, :anon, :amt, :ref, :st)'
);
$insDon->execute([
    'sid' => $uid['happy'], 'did' => $uid['rahim'], 'dn' => 'Rahim Uddin', 'de' => 'owner@petcare.com',
    'anon' => 0, 'amt' => 5000.00, 'ref' => 'TXN-DEMO-100001', 'st' => 'success',
]);
$insDon->execute([
    'sid' => $uid['happy'], 'did' => null, 'dn' => 'Anonymous', 'de' => 'kind@example.com',
    'anon' => 1, 'amt' => 13500.00, 'ref' => 'TXN-DEMO-100002', 'st' => 'success',
]);

$pdo->prepare(
    'INSERT INTO shelter_expenses (shelter_id, title, amount, spent_on)
     VALUES (:sid, :title, :amt, :dt)'
)->execute([
    'sid' => $uid['happy'], 'title' => 'Vaccinations & Food Supply', 'amt' => 4500.00,
    'dt' => date('Y-m-d', strtotime('-6 days')),
]);


$insStory = $pdo->prepare(
    'INSERT INTO success_stories (shelter_id, pet_name, breed, adopter_name, adopted_on, quote, photo)
     VALUES (:sid, :pn, :br, :an, :dt, :q, :ph)'
);
$insStory->execute([
    'sid' => $uid['happy'], 'pn' => 'Munchin', 'br' => 'Local Mixed', 'an' => 'The Tanban Family',
    'dt' => date('Y-m-d', strtotime('-15 days')),
    'q' => 'Munchin has brought so much joy into our lives. Thank you, Happy Paws!', 'ph' => $upStory1,
]);
$insStory->execute([
    'sid' => $uid['happy'], 'pn' => 'Mithi', 'br' => 'Local Mixed', 'an' => 'Tariq Family',
    'dt' => date('Y-m-d', strtotime('-25 days')),
    'q' => 'He is the sweetest cat I have ever met. The adoption process was so smooth.', 'ph' => $upStory2,
]);


$pdo->prepare(
    'INSERT INTO reviews (reviewer_id, target_id, rating, comment, status)
     VALUES (:rev, :tgt, 5, :cmt, :st)'
)->execute([
    'rev' => $uid['rahim'], 'tgt' => $uid['happy'],
    'cmt' => 'Wonderful rescue team taking great care of stray dogs and cats.', 'st' => 'visible',
]);


$pdo->prepare(
    'INSERT INTO messages (sender_id, receiver_id, subject, body, is_read)
     VALUES (NULL, :rcv, :subj, :body, 0)'
)->execute([
    'rcv' => $uid['rahim'],
    'subj' => 'Welcome to Pet Care & Adoption Network',
    'body' => 'Your account is active. You can now manage pets, browse vet fees, and book appointments.',
]);


$pdo->prepare(
    'INSERT INTO reports (reporter_id, target_type, target_id, reason, status)
     VALUES (:rep, :tt, :tid, :rsn, :st)'
)->execute([
    'rep' => $uid['rahim'], 'tt' => 'review', 'tid' => 1,
    'rsn' => 'Sample flagged review for moderation demo.', 'st' => 'open',
]);


$pdo->prepare(
    'INSERT INTO activity_logs (user_id, action, details, ip)
     VALUES (:uid, :act, :det, :ip)'
)->execute([
    'uid' => $uid['manager'], 'act' => 'seed', 'det' => 'Initial demo data seeded.', 'ip' => '127.0.0.1',
]);

echo "Seed complete!\n";
echo "Demo accounts (password for ALL: Pass@1234):\n";
foreach ($users as $key => [$name, $email, $phone, $role, $g, $a, $c, $status]) {
    echo "  - [{$role} / {$status}] {$email} ({$name})\n";
}
