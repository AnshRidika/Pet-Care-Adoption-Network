<?php
declare(strict_types=1);

class AuthController extends Controller
{
    public function login(): void
    {
        $errors = [];
        $old = ['email' => '', 'role' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['email'] = trim((string)($_POST['email'] ?? ''));
            $old['role'] = trim((string)($_POST['role'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $remember = !empty($_POST['remember']);

            $v = (new Validator())
                ->required('email', $old['email'], 'Email')
                ->email('email', $old['email'], 'Email')
                ->required('password', $password, 'Password');

            if ($old['role'] !== '') {
                $v->in('role', $old['role'], ['owner', 'vet', 'shelter', 'manager'], 'Role');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $ip = client_ip();
                $attempts = new LoginAttempt($this->db);

                if ($attempts->isLocked($old['email'], $ip)) {
                    $errors['general'] = 'Too many failed login attempts. Please wait 15 minutes and try again.';
                } else {
                    $userModel = new User($this->db);
                    $user = $userModel->findByEmail($old['email']);

                    if ($user === null || !password_verify($password, (string)$user['password_hash'])) {
                        $attempts->recordFailure($old['email'], $ip);
                        $errors['general'] = 'Invalid email or password.';
                    } elseif ($old['role'] !== '' && $user['role'] !== $old['role']) {
                        $attempts->recordFailure($old['email'], $ip);
                        $errors['general'] = 'Invalid email, password, or selected role.';
                    } elseif ($user['status'] === 'pending') {
                        $errors['general'] = 'Your account is pending Platform Manager verification. You can log in once approved.';
                    } elseif (in_array($user['status'], ['rejected', 'suspended'], true)) {
                        $errors['general'] = 'This account has been suspended or rejected. Please contact the administrator.';
                    } else {
                        $attempts->clear($old['email'], $ip);
                        Auth::login($this->db, $user, $remember);
                        $this->logActivity('login', "Logged in as {$user['role']}", (int)$user['id']);
                        flash_set('success', 'Welcome back, ' . $user['name'] . '!');
                        $this->redirect(dashboard_route_for_role((string)$user['role']));
                    }
                }
            }
        }

        $this->render('auth/login', ['errors' => $errors, 'old' => $old]);
    }

    public function registerChoice(): void
    {
        $this->render('auth/register');
    }

    public function registerOwner(): void
    {
        $errors = [];
        $old = ['name' => '', 'email' => '', 'phone' => '', 'gender' => '', 'address' => '', 'city' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'    => trim((string)($_POST['name'] ?? '')),
                'email'   => trim((string)($_POST['email'] ?? '')),
                'phone'   => trim((string)($_POST['phone'] ?? '')),
                'gender'  => trim((string)($_POST['gender'] ?? '')),
                'address' => trim((string)($_POST['address'] ?? '')),
                'city'    => trim((string)($_POST['city'] ?? '')),
            ];
            $password = (string)($_POST['password'] ?? '');

            $v = (new Validator($this->db))
                ->required('name', $old['name'], 'Full Name')
                ->minLen('name', $old['name'], 2, 'Full Name')
                ->maxLen('name', $old['name'], 100, 'Full Name')
                ->required('email', $old['email'], 'Email')
                ->email('email', $old['email'], 'Email')
                ->unique('email', 'users', 'email', $old['email'], null, 'Email')
                ->required('phone', $old['phone'], 'Phone Number')
                ->phoneBd('phone', $old['phone'], 'Phone Number')
                ->required('password', $password, 'Password')
                ->passwordStrong('password', $password, 'Password')
                ->required('gender', $old['gender'], 'Gender')
                ->in('gender', $old['gender'], ['Male', 'Female'], 'Gender')
                ->required('address', $old['address'], 'Address')
                ->maxLen('address', $old['address'], 300, 'Address')
                ->required('city', $old['city'], 'City')
                ->in('city', $old['city'], ['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'], 'City')
                ->file('photo', $_FILES, false, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $photoPath = Upload::hasFile($_FILES, 'photo')
                    ? Upload::store($_FILES['photo'], 'users', false, false)
                    : null;

                $userId = (new User($this->db))->create([
                    'name'          => $old['name'],
                    'email'         => $old['email'],
                    'phone'         => $old['phone'],
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role'          => 'owner',
                    'gender'        => $old['gender'],
                    'address'       => $old['address'],
                    'city'          => $old['city'],
                    'photo'         => $photoPath,
                    'status'        => 'active',
                ]);
                $this->logActivity('register', 'New pet owner registered', $userId);
                flash_set('success', 'Pet Owner account created! You can now log in.');
                $this->redirect('login');
            }
        }

        $this->render('auth/register-owner', ['errors' => $errors, 'old' => $old]);
    }

    public function registerVet(): void
    {
        $errors = [];
        $old = [
            'name' => '', 'email' => '', 'phone' => '', 'gender' => '',
            'clinic_name' => '', 'address' => '', 'city' => 'Dhaka', 'reg_number' => '', 'services' => [],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $servicesInput = is_array($_POST['services'] ?? null) ? $_POST['services'] : [];
            $allowedSrv = ['Grooming', 'Vaccination', 'Surgery', 'Checkup'];
            $cleanServices = array_values(array_intersect($servicesInput, $allowedSrv));

            $old = [
                'name'        => trim((string)($_POST['name'] ?? '')),
                'email'       => trim((string)($_POST['email'] ?? '')),
                'phone'       => trim((string)($_POST['phone'] ?? '')),
                'gender'      => trim((string)($_POST['gender'] ?? '')),
                'clinic_name' => trim((string)($_POST['clinic_name'] ?? '')),
                'address'     => trim((string)($_POST['address'] ?? '')),
                'city'        => trim((string)($_POST['city'] ?? 'Dhaka')),
                'reg_number'  => trim((string)($_POST['reg_number'] ?? '')),
                'services'    => $cleanServices,
            ];
            $password = (string)($_POST['password'] ?? '');

            $v = (new Validator($this->db))
                ->required('name', $old['name'], 'Full Name')
                ->minLen('name', $old['name'], 2, 'Full Name')
                ->maxLen('name', $old['name'], 100, 'Full Name')
                ->required('email', $old['email'], 'Email')
                ->email('email', $old['email'], 'Email')
                ->unique('email', 'users', 'email', $old['email'], null, 'Email')
                ->required('phone', $old['phone'], 'Phone Number')
                ->phoneBd('phone', $old['phone'], 'Phone Number')
                ->required('password', $password, 'Password')
                ->passwordStrong('password', $password, 'Password')
                ->required('gender', $old['gender'], 'Gender')
                ->in('gender', $old['gender'], ['Male', 'Female'], 'Gender')
                ->required('clinic_name', $old['clinic_name'], 'Clinic Name')
                ->maxLen('clinic_name', $old['clinic_name'], 150, 'Clinic Name')
                ->required('address', $old['address'], 'Clinic Address')
                ->maxLen('address', $old['address'], 300, 'Clinic Address')
                ->required('city', $old['city'], 'City')
                ->in('city', $old['city'], ['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'], 'City')
                ->required('reg_number', $old['reg_number'], 'License / Registration Number')
                ->minLen('reg_number', $old['reg_number'], 3, 'Registration Number')
                ->file('license', $_FILES, true, true, MAX_DOC_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $licensePath = Upload::store($_FILES['license'], 'licenses', true, true);
                $this->db->beginTransaction();
                try {
                    $userId = (new User($this->db))->create([
                        'name'          => $old['name'],
                        'email'         => $old['email'],
                        'phone'         => $old['phone'],
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role'          => 'vet',
                        'gender'        => $old['gender'],
                        'address'       => $old['address'],
                        'city'          => $old['city'],
                        'status'        => 'pending',
                    ]);
                    (new VetProfile($this->db))->create([
                        'user_id'          => $userId,
                        'clinic_name'      => $old['clinic_name'],
                        'reg_number'       => $old['reg_number'],
                        'license_file'     => $licensePath,
                        'services_offered' => implode(', ', $cleanServices),
                    ]);
                    $this->db->commit();
                } catch (Throwable $e) {
                    $this->db->rollBack();
                    Upload::delete($licensePath, true);
                    throw $e;
                }
                $this->logActivity('register', 'New vet registered (pending verification)', $userId);
                flash_set('info', 'Registration submitted! Your medical license is pending Platform Manager verification.');
                $this->redirect('login');
            }
        }

        $this->render('auth/register-vet', ['errors' => $errors, 'old' => $old]);
    }

    public function registerShelter(): void
    {
        $errors = [];
        $old = ['org_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'city' => '', 'reg_number' => '', 'bio' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'org_name'   => trim((string)($_POST['org_name'] ?? '')),
                'email'      => trim((string)($_POST['email'] ?? '')),
                'phone'      => trim((string)($_POST['phone'] ?? '')),
                'address'    => trim((string)($_POST['address'] ?? '')),
                'city'       => trim((string)($_POST['city'] ?? '')),
                'reg_number' => trim((string)($_POST['reg_number'] ?? '')),
                'bio'        => trim((string)($_POST['bio'] ?? '')),
            ];
            $password = (string)($_POST['password'] ?? '');

            $v = (new Validator($this->db))
                ->required('org_name', $old['org_name'], 'Organization Name')
                ->maxLen('org_name', $old['org_name'], 150, 'Organization Name')
                ->required('email', $old['email'], 'Email')
                ->email('email', $old['email'], 'Email')
                ->unique('email', 'users', 'email', $old['email'], null, 'Email')
                ->required('phone', $old['phone'], 'Phone Number')
                ->phoneBd('phone', $old['phone'], 'Phone Number')
                ->required('password', $password, 'Password')
                ->passwordStrong('password', $password, 'Password')
                ->required('address', $old['address'], 'Address')
                ->maxLen('address', $old['address'], 300, 'Address')
                ->required('city', $old['city'], 'City')
                ->in('city', $old['city'], ['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi'], 'City')
                ->required('reg_number', $old['reg_number'], 'NGO / Trade Registration Number')
                ->maxLen('bio', $old['bio'], 1000, 'Bio')
                ->file('certificate', $_FILES, true, true, MAX_DOC_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $certPath = Upload::store($_FILES['certificate'], 'certificates', true, true);
                $this->db->beginTransaction();
                try {
                    $userId = (new User($this->db))->create([
                        'name'          => $old['org_name'],
                        'email'         => $old['email'],
                        'phone'         => $old['phone'],
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role'          => 'shelter',
                        'address'       => $old['address'],
                        'city'          => $old['city'],
                        'status'        => 'pending',
                    ]);
                    (new ShelterProfile($this->db))->create([
                        'user_id'          => $userId,
                        'org_name'         => $old['org_name'],
                        'reg_number'       => $old['reg_number'],
                        'certificate_file' => $certPath,
                        'bio'              => $old['bio'],
                    ]);
                    $this->db->commit();
                } catch (Throwable $e) {
                    $this->db->rollBack();
                    Upload::delete($certPath, true);
                    throw $e;
                }
                $this->logActivity('register', 'New shelter registered (pending verification)', $userId);
                flash_set('info', 'Shelter registration submitted! Your certificate is pending Platform Manager verification.');
                $this->redirect('login');
            }
        }

        $this->render('auth/register-shelter', ['errors' => $errors, 'old' => $old]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $uid = $this->currentUserId() ?: null;
        if ($uid !== null) {
            $this->logActivity('logout', 'User logged out', $uid);
        }
        Auth::logout($this->db);
        Session::start();
        flash_set('success', 'You have been logged out safely.');
        $this->redirect('login');
    }
}
