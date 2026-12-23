<?php
declare(strict_types=1);

class PetController extends Controller
{
    public function index(): void
    {
        $pets = (new Pet($this->db))->forOwner($this->currentUserId());
        $this->render('owner/owner-pets', ['pets' => $pets]);
    }

    public function create(): void
    {
        $errors = [];
        $old = ['name' => '', 'species' => 'dog', 'breed' => '', 'age' => '', 'weight' => '', 'gender' => 'Male'];
        $breedModel = new Breed();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'    => trim((string)($_POST['name'] ?? '')),
                'species' => trim((string)($_POST['species'] ?? 'dog')),
                'breed'   => trim((string)($_POST['breed'] ?? '')),
                'age'     => trim((string)($_POST['age'] ?? '')),
                'weight'  => trim((string)($_POST['weight'] ?? '')),
                'gender'  => trim((string)($_POST['gender'] ?? 'Male')),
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
                ->required('weight', $old['weight'], 'Weight')
                ->numeric('weight', $old['weight'], 'Weight')
                ->minValue('weight', $old['weight'], 0.0, 'Weight')
                ->in('gender', $old['gender'], ['Male', 'Female', 'Unknown'], 'Gender')
                ->file('photo', $_FILES, true, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $photo = Upload::store($_FILES['photo'], 'pets', false, false);
                $petId = (new Pet($this->db))->create([
                    'owner_id' => $this->currentUserId(),
                    'name'     => $old['name'],
                    'species'  => $old['species'],
                    'breed'    => $old['breed'],
                    'age'      => (float)$old['age'],
                    'weight'   => (float)$old['weight'],
                    'gender'   => $old['gender'],
                    'photo'    => $photo,
                ]);
                $this->logActivity('pet_add', "Added pet #{$petId} ({$old['name']})");
                flash_set('success', "Pet \"{$old['name']}\" added to your profile.");
                $this->redirect('owner-pets');
            }
        }

        $this->render('owner/owner-add-pet', [
            'errors'    => $errors,
            'old'       => $old,
            'dogBreeds' => $breedModel->getDogBreeds(),
            'catBreeds' => $breedModel->getCatBreeds(),
        ]);
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $petModel = new Pet($this->db);
        $pet = $id > 0 ? $petModel->findOwned($id, $this->currentUserId()) : null;
        if ($pet === null) {
            $this->abort(404);
        }

        $errors = [];
        $old = ['age' => (string)$pet['age'], 'weight' => (string)$pet['weight']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'age'    => trim((string)($_POST['age'] ?? '')),
                'weight' => trim((string)($_POST['weight'] ?? '')),
            ];
            $v = (new Validator())
                ->required('age', $old['age'], 'Age')
                ->numeric('age', $old['age'], 'Age')
                ->minValue('age', $old['age'], 0.0, 'Age')
                ->required('weight', $old['weight'], 'Weight')
                ->numeric('weight', $old['weight'], 'Weight')
                ->minValue('weight', $old['weight'], 0.0, 'Weight')
                ->file('photo', $_FILES, false, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $updateData = ['age' => (float)$old['age'], 'weight' => (float)$old['weight']];
                if (Upload::hasFile($_FILES, 'photo')) {
                    $newPhoto = Upload::store($_FILES['photo'], 'pets', false, false);
                    Upload::delete($pet['photo'] ?? null, false);
                    $updateData['photo'] = $newPhoto;
                }
                $petModel->updateOwned($id, $this->currentUserId(), $updateData);
                $this->logActivity('pet_edit', "Updated pet #{$id}");
                flash_set('success', "Updated {$pet['name']}'s details.");
                $this->redirect('owner-pets');
            }
        }

        $this->render('owner/owner-edit-pet', ['pet' => $pet, 'errors' => $errors, 'old' => $old]);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $id = (int)($_POST['id'] ?? 0);
        $petModel = new Pet($this->db);
        $pet = $id > 0 ? $petModel->findOwned($id, $this->currentUserId()) : null;
        if ($pet === null) {
            $this->abort(404);
        }
        Upload::delete($pet['photo'] ?? null, false);
        $petModel->deleteOwned($id, $this->currentUserId());
        $this->logActivity('pet_delete', "Deleted pet #{$id}");
        flash_set('success', 'Pet removed from your profile.');
        $this->redirect('owner-pets');
    }
}
