<?php
declare(strict_types=1);

class AdoptionController extends Controller
{
    public function adopt(): void
    {
        $ownerId = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);
        $appModel = new AdoptionApplication($this->db);
        $available = $listModel->search();
        $selectedListingId = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? ($available[0]['id'] ?? 0));
        $errors = [];
        $old = [
            'listing_id' => (string)$selectedListingId,
            'full_name'  => (string)(Auth::user()['name'] ?? ''),
            'phone'      => '',
            'address'    => '',
            'reason'     => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'listing_id' => trim((string)($_POST['listing_id'] ?? '')),
                'full_name'  => trim((string)($_POST['full_name'] ?? '')),
                'phone'      => trim((string)($_POST['phone'] ?? '')),
                'address'    => trim((string)($_POST['address'] ?? '')),
                'reason'     => trim((string)($_POST['reason'] ?? '')),
            ];
            $v = (new Validator())
                ->required('listing_id', $old['listing_id'], 'Pet')
                ->required('full_name', $old['full_name'], 'Full Name')
                ->required('phone', $old['phone'], 'Phone Number')
                ->phoneBd('phone', $old['phone'], 'Phone Number')
                ->required('address', $old['address'], 'Address')
                ->required('reason', $old['reason'], 'Reason for Adoption')
                ->minLen('reason', $old['reason'], 15, 'Reason for Adoption');

            $lid = (int)$old['listing_id'];
            $listing = $lid > 0 ? $listModel->find($lid) : null;
            if ($listing === null || $listing['status'] !== 'available') {
                $v->addError('listing_id', 'Selected pet is no longer available for adoption.');
            } elseif ((int)$listing['posted_by'] === $ownerId) {
                $v->addError('listing_id', 'You cannot apply to adopt your own listing.');
            } elseif ($appModel->hasApplied($lid, $ownerId)) {
                $v->addError('listing_id', 'You have already submitted an application for this pet.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $appId = $appModel->create([
                    'listing_id'   => $lid,
                    'applicant_id' => $ownerId,
                    'full_name'    => $old['full_name'],
                    'phone'        => $old['phone'],
                    'address'      => $old['address'],
                    'reason'       => $old['reason'],
                ]);
                (new Message($this->db))->sendSystem(
                    (int)$listing['posted_by'],
                    'New Adoption Application',
                    "{$old['full_name']} applied to adopt {$listing['name']}."
                );
                $this->logActivity('adoption_apply', "Applied (#{$appId}) for listing #{$lid}");
                flash_set('success', "Adoption application submitted for {$listing['name']}!");
                $this->redirect('owner-adopt');
            }
        }

        $this->render('owner/owner-adopt', [
            'available'      => $available,
            'myApplications' => $appModel->forApplicant($ownerId),
            'errors'         => $errors,
            'old'            => $old,
        ]);
    }

    public function rehome(): void
    {
        $ownerId = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);
        $breedModel = new Breed();
        $errors = [];
        $old = [
            'name' => '', 'species' => 'dog', 'breed' => '', 'age' => '',
            'gender' => 'Male', 'health' => '', 'description' => '', 'rehome_reason' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'          => trim((string)($_POST['name'] ?? '')),
                'species'       => trim((string)($_POST['species'] ?? 'dog')),
                'breed'         => trim((string)($_POST['breed'] ?? '')),
                'age'           => trim((string)($_POST['age'] ?? '')),
                'gender'        => trim((string)($_POST['gender'] ?? 'Male')),
                'health'        => trim((string)($_POST['health'] ?? '')),
                'description'   => trim((string)($_POST['description'] ?? '')),
                'rehome_reason' => trim((string)($_POST['rehome_reason'] ?? '')),
            ];
            $v = (new Validator())
                ->required('name', $old['name'], 'Pet Name')
                ->maxLen('name', $old['name'], 80, 'Pet Name')
                ->required('species', $old['species'], 'Species')
                ->in('species', $old['species'], ['dog', 'cat', 'other'], 'Species')
                ->required('breed', $old['breed'], 'Breed')
                ->maxLen('breed', $old['breed'], 60, 'Breed')
                ->required('age', $old['age'], 'Age')
                ->numeric('age', $old['age'], 'Age')
                ->minValue('age', $old['age'], 0.0, 'Age')
                ->required('gender', $old['gender'], 'Gender')
                ->in('gender', $old['gender'], ['Male', 'Female'], 'Gender')
                ->required('health', $old['health'], 'Health Status')
                ->required('rehome_reason', $old['rehome_reason'], 'Reason for Rehoming')
                ->minLen('rehome_reason', $old['rehome_reason'], 20, 'Reason for Rehoming')
                ->file('photo', $_FILES, true, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $photo = Upload::store($_FILES['photo'], 'listings', false, false);
                $id = $listModel->create([
                    'posted_by'     => $ownerId,
                    'source'        => 'rehome',
                    'name'          => $old['name'],
                    'species'       => $old['species'],
                    'breed'         => $old['breed'],
                    'age'           => (float)$old['age'],
                    'gender'        => $old['gender'],
                    'health'        => $old['health'],
                    'description'   => $old['description'] !== '' ? $old['description'] : $old['rehome_reason'],
                    'rehome_reason' => $old['rehome_reason'],
                    'photo'         => $photo,
                    'status'        => 'pending', // Requires Manager approval
                ]);
                $this->logActivity('rehome_submit', "Submitted rehome listing #{$id} (pending approval)");
                flash_set('info', "Rehome listing for {$old['name']} submitted! It will appear publicly after Manager approval.");
                $this->redirect('owner-rehome');
            }
        }

        $this->render('owner/owner-rehome', [
            'myListings' => $listModel->forPoster($ownerId),
            'errors'     => $errors,
            'old'        => $old,
            'dogBreeds'  => $breedModel->getDogBreeds(),
            'catBreeds'  => $breedModel->getCatBreeds(),
        ]);
    }

    public function shelterAnimals(): void
    {
        $shelterId = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);
        $breedModel = new Breed();
        $errors = [];
        $old = ['name' => '', 'species' => 'dog', 'breed' => '', 'age' => '', 'gender' => 'Male', 'health' => 'Healthy', 'description' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'        => trim((string)($_POST['name'] ?? '')),
                'species'     => trim((string)($_POST['species'] ?? 'dog')),
                'breed'       => trim((string)($_POST['breed'] ?? '')),
                'age'         => trim((string)($_POST['age'] ?? '')),
                'gender'      => trim((string)($_POST['gender'] ?? 'Male')),
                'health'      => trim((string)($_POST['health'] ?? '')),
                'description' => trim((string)($_POST['description'] ?? '')),
            ];
            $v = (new Validator())
                ->required('name', $old['name'], 'Animal Name')
                ->maxLen('name', $old['name'], 80, 'Animal Name')
                ->required('species', $old['species'], 'Species')
                ->in('species', $old['species'], ['dog', 'cat', 'other'], 'Species')
                ->required('breed', $old['breed'], 'Breed')
                ->maxLen('breed', $old['breed'], 60, 'Breed')
                ->required('age', $old['age'], 'Age')
                ->numeric('age', $old['age'], 'Age')
                ->minValue('age', $old['age'], 0.0, 'Age')
                ->required('gender', $old['gender'], 'Gender')
                ->in('gender', $old['gender'], ['Male', 'Female'], 'Gender')
                ->required('health', $old['health'], 'Health Status')
                ->file('photo', $_FILES, true, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $photo = Upload::store($_FILES['photo'], 'listings', false, false);
                $id = $listModel->create([
                    'posted_by'   => $shelterId,
                    'source'      => 'shelter',
                    'name'        => $old['name'],
                    'species'     => $old['species'],
                    'breed'       => $old['breed'],
                    'age'         => (float)$old['age'],
                    'gender'      => $old['gender'],
                    'health'      => $old['health'],
                    'description' => $old['description'] !== '' ? $old['description'] : $old['health'],
                    'photo'       => $photo,
                    'status'      => 'available',
                ]);
                $this->logActivity('shelter_intake', "Shelter added animal #{$id} ({$old['name']})");
                flash_set('success', "{$old['name']} is now live and available for adoption!");
                $this->redirect('shelter-animals');
            }
        }

        $this->render('shelter/shelter-animals', [
            'animals'   => $listModel->forPoster($shelterId),
            'errors'    => $errors,
            'old'       => $old,
            'dogBreeds' => $breedModel->getDogBreeds(),
            'catBreeds' => $breedModel->getCatBreeds(),
        ]);
    }

    public function editAnimal(): void
    {
        $shelterId = $this->currentUserId();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $listModel = new AdoptionListing($this->db);
        $animal = $id > 0 ? $listModel->findOwned($id, $shelterId) : null;
        if ($animal === null) {
            $this->abort(404);
        }

        $breedModel = new Breed();
        $errors = [];
        $old = $animal;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'        => trim((string)($_POST['name'] ?? '')),
                'species'     => trim((string)($_POST['species'] ?? 'dog')),
                'breed'       => trim((string)($_POST['breed'] ?? '')),
                'age'         => trim((string)($_POST['age'] ?? '')),
                'gender'      => trim((string)($_POST['gender'] ?? 'Male')),
                'health'      => trim((string)($_POST['health'] ?? '')),
                'description' => trim((string)($_POST['description'] ?? '')),
                'status'      => trim((string)($_POST['status'] ?? 'available')),
            ];
            $v = (new Validator())
                ->required('name', $old['name'], 'Animal Name')
                ->required('species', $old['species'], 'Species')
                ->in('species', $old['species'], ['dog', 'cat', 'other'], 'Species')
                ->required('breed', $old['breed'], 'Breed')
                ->maxLen('breed', $old['breed'], 60, 'Breed')
                ->required('age', $old['age'], 'Age')
                ->numeric('age', $old['age'], 'Age')
                ->minValue('age', $old['age'], 0.0, 'Age')
                ->required('gender', $old['gender'], 'Gender')
                ->in('gender', $old['gender'], ['Male', 'Female'], 'Gender')
                ->required('health', $old['health'], 'Health Status')
                ->in('status', $old['status'], ['available', 'adopted', 'removed'], 'Status')
                ->file('photo', $_FILES, false, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                if (Upload::hasFile($_FILES, 'photo')) {
                    $newPhoto = Upload::store($_FILES['photo'], 'listings', false, false);
                    Upload::delete($animal['photo'] ?? null, false);
                    $old['photo'] = $newPhoto;
                }
                $listModel->updateOwned($id, $shelterId, $old);
                $this->logActivity('shelter_edit_animal', "Shelter updated animal #{$id}");
                flash_set('success', "Updated {$old['name']}.");
                $this->redirect('shelter-animals');
            }
        }

        $this->render('shelter/shelter-edit-animal', [
            'animal'    => $animal,
            'errors'    => $errors,
            'old'       => $old,
            'dogBreeds' => $breedModel->getDogBreeds(),
            'catBreeds' => $breedModel->getCatBreeds(),
        ]);
    }

    public function deleteAnimal(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $shelterId = $this->currentUserId();
        $id = (int)($_POST['id'] ?? 0);
        $listModel = new AdoptionListing($this->db);
        $animal = $id > 0 ? $listModel->findOwned($id, $shelterId) : null;
        if ($animal === null) {
            $this->abort(404);
        }
        Upload::delete($animal['photo'] ?? null, false);
        $listModel->deleteOwned($id, $shelterId);
        $this->logActivity('shelter_delete_animal', "Shelter deleted animal #{$id}");
        flash_set('success', 'Animal listing removed.');
        $this->redirect('shelter-animals');
    }

    public function shelterApps(): void
    {
        $shelterId = $this->currentUserId();
        $appModel = new AdoptionApplication($this->db);
        $apps = $appModel->forShelter($shelterId);

        $selected = null;
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $selected = $appModel->findForShelter($id, $shelterId);
        } elseif ($apps) {
            $selected = $apps[0];
        }

        $this->render('shelter/shelter-apps', ['apps' => $apps, 'selected' => $selected]);
    }

    public function decideApp(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $id = (int)($_POST['id'] ?? 0);
        $decision = trim((string)($_POST['decision'] ?? ''));

        if ((new AdoptionApplication($this->db))->decide($id, $this->currentUserId(), $decision)) {
            $this->logActivity('application_decide', "Shelter {$decision}d application #{$id}");
            flash_set(
                'success',
                $decision === 'approve'
                    ? 'Application approved! Listing marked Adopted, competing apps auto-rejected, and all applicants notified.'
                    : 'Application rejected and applicant notified.'
            );
        } else {
            flash_set('error', 'Could not process this application decision.');
        }
        $this->redirect('shelter-apps');
    }

    public function fosters(): void
    {
        $shelterId = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);
        $fosterModel = new Foster($this->db);
        $errors = [];
        $old = ['listing_id' => '', 'foster_name' => '', 'location' => '', 'start_date' => date('Y-m-d')];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'listing_id'  => trim((string)($_POST['listing_id'] ?? '')),
                'foster_name' => trim((string)($_POST['foster_name'] ?? '')),
                'location'    => trim((string)($_POST['location'] ?? '')),
                'start_date'  => trim((string)($_POST['start_date'] ?? date('Y-m-d'))),
            ];
            $v = (new Validator())
                ->required('listing_id', $old['listing_id'], 'Animal')
                ->required('foster_name', $old['foster_name'], 'Foster Family / Name')
                ->minLen('foster_name', $old['foster_name'], 3, 'Foster Name')
                ->required('location', $old['location'], 'Location')
                ->date('start_date', $old['start_date'], 'Start Date');

            $lid = (int)$old['listing_id'];
            if ($lid > 0 && $listModel->findOwned($lid, $shelterId) === null) {
                $v->addError('listing_id', 'Invalid shelter animal selected.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $fosterModel->create([
                    'listing_id'  => $lid,
                    'shelter_id'  => $shelterId,
                    'foster_name' => $old['foster_name'],
                    'location'    => $old['location'],
                    'start_date'  => $old['start_date'],
                ]);
                $this->logActivity('foster_assign', "Assigned listing #{$lid} to {$old['foster_name']}");
                flash_set('success', 'Foster placement recorded.');
                $this->redirect('shelter-foster');
            }
        }

        $this->render('shelter/shelter-foster', [
            'fosters' => $fosterModel->forShelter($shelterId),
            'animals' => $listModel->forPoster($shelterId),
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }

    public function shelterMedical(): void
    {
        $shelterId = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);
        $logModel = new ShelterMedicalLog($this->db);
        $q = trim((string)($_GET['q'] ?? ''));
        $errors = [];
        $old = ['listing_id' => '', 'treatment' => '', 'vet_name' => '', 'log_date' => date('Y-m-d'), 'notes' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'listing_id' => trim((string)($_POST['listing_id'] ?? '')),
                'treatment'  => trim((string)($_POST['treatment'] ?? '')),
                'vet_name'   => trim((string)($_POST['vet_name'] ?? '')),
                'log_date'   => trim((string)($_POST['log_date'] ?? '')),
                'notes'      => trim((string)($_POST['notes'] ?? '')),
            ];
            $v = (new Validator())
                ->required('listing_id', $old['listing_id'], 'Animal')
                ->required('treatment', $old['treatment'], 'Treatment')
                ->required('vet_name', $old['vet_name'], 'Vet Name')
                ->required('log_date', $old['log_date'], 'Date')
                ->date('log_date', $old['log_date'], 'Date');

            $lid = (int)$old['listing_id'];
            if ($lid > 0 && $listModel->findOwned($lid, $shelterId) === null) {
                $v->addError('listing_id', 'Invalid shelter animal selected.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $logModel->create([
                    'listing_id' => $lid,
                    'shelter_id' => $shelterId,
                    'treatment'  => $old['treatment'],
                    'vet_name'   => $old['vet_name'],
                    'log_date'   => $old['log_date'],
                    'notes'      => $old['notes'],
                ]);
                $this->logActivity('shelter_medical_add', "Logged medical entry for listing #{$lid}");
                flash_set('success', 'Shelter medical log added.');
                $this->redirect('shelter-medical');
            }
        }

        $this->render('shelter/shelter-medical', [
            'logs'    => $logModel->searchForShelter($shelterId, $q),
            'animals' => $listModel->forPoster($shelterId),
            'q'       => $q,
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }
}
