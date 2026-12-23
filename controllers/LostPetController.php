<?php
declare(strict_types=1);

class LostPetController extends Controller
{
    public function index(): void
    {
        $lostModel = new LostPet($this->db);
        $breedModel = new Breed();
        $errors = [];
        $old = [
            'pet_name' => '', 'species' => 'dog', 'breed' => '', 'description' => '',
            'last_seen_location' => '', 'lost_date' => date('Y-m-d'), 'contact_phone' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'pet_name'           => trim((string)($_POST['pet_name'] ?? '')),
                'species'            => trim((string)($_POST['species'] ?? 'dog')),
                'breed'              => trim((string)($_POST['breed'] ?? '')),
                'description'        => trim((string)($_POST['description'] ?? '')),
                'last_seen_location' => trim((string)($_POST['last_seen_location'] ?? '')),
                'lost_date'          => trim((string)($_POST['lost_date'] ?? '')),
                'contact_phone'      => trim((string)($_POST['contact_phone'] ?? '')),
            ];
            $v = (new Validator())
                ->required('pet_name', $old['pet_name'], 'Pet Name')
                ->maxLen('pet_name', $old['pet_name'], 80, 'Pet Name')
                ->required('species', $old['species'], 'Species')
                ->in('species', $old['species'], ['dog', 'cat', 'other'], 'Species')
                ->required('breed', $old['breed'], 'Breed')
                ->maxLen('breed', $old['breed'], 60, 'Breed')
                ->required('description', $old['description'], 'Description')
                ->required('last_seen_location', $old['last_seen_location'], 'Last Seen Location')
                ->required('lost_date', $old['lost_date'], 'Lost Date')
                ->date('lost_date', $old['lost_date'], 'Lost Date')
                ->dateNotFuture('lost_date', $old['lost_date'], 'Lost Date')
                ->required('contact_phone', $old['contact_phone'], 'Contact Phone')
                ->phoneBd('contact_phone', $old['contact_phone'], 'Contact Phone')
                ->file('photo', $_FILES, false, false, MAX_IMAGE_BYTES);

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $photo = Upload::hasFile($_FILES, 'photo')
                    ? Upload::store($_FILES['photo'], 'lost', false, false)
                    : null;

                $id = $lostModel->create([
                    'reporter_id'        => $this->currentUserId(),
                    'pet_name'           => $old['pet_name'],
                    'species'            => $old['species'],
                    'breed'              => $old['breed'],
                    'description'        => $old['description'],
                    'last_seen_location' => $old['last_seen_location'],
                    'lost_date'          => $old['lost_date'],
                    'contact_phone'      => $old['contact_phone'],
                    'photo'              => $photo,
                ]);
                $this->logActivity('lost_pet_post', "Posted lost pet alert #{$id} ({$old['pet_name']})");
                flash_set('success', 'Lost pet alert published on the public Lost Pet Board.');
                $this->redirect('owner-lost');
            }
        }

        $this->render('owner/owner-lost', [
            'myReports' => $lostModel->forReporter($this->currentUserId()),
            'errors'    => $errors,
            'old'       => $old,
            'dogBreeds' => $breedModel->getDogBreeds(),
            'catBreeds' => $breedModel->getCatBreeds(),
        ]);
    }

    public function markFound(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $id = (int)($_POST['id'] ?? 0);
        if ((new LostPet($this->db))->markFound($id, $this->currentUserId())) {
            $this->logActivity('lost_pet_found', "Marked lost pet #{$id} as found");
            flash_set('success', 'Great news! Your pet has been marked as Found and removed from the active board.');
        } else {
            flash_set('error', 'Unable to update this lost pet alert.');
        }
        $this->redirect('owner-lost');
    }
}
