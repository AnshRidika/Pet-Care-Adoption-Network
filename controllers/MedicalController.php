<?php
declare(strict_types=1);

class MedicalController extends Controller
{
    public function ownerIndex(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $recordType = trim((string)($_GET['record_type'] ?? 'all'));
        $dateFrom = trim((string)($_GET['date_from'] ?? ''));
        $dateTo = trim((string)($_GET['date_to'] ?? ''));

        if (!in_array($recordType, ['all', 'vaccination', 'treatment', 'checkup', 'surgery', 'prescription'], true)) {
            $recordType = 'all';
        }
        $records = (new MedicalRecord($this->db))->searchForOwner(
            $this->currentUserId(),
            $q,
            $recordType,
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom : '',
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) ? $dateTo : ''
        );

        $this->render('owner/owner-medical', [
            'records'    => $records,
            'q'          => $q,
            'recordType' => $recordType,
            'dateFrom'   => $dateFrom,
            'dateTo'     => $dateTo,
        ]);
    }

    public function vetPatients(): void
    {
        $vetId = $this->currentUserId();
        $q = trim((string)($_GET['q'] ?? ''));
        $species = trim((string)($_GET['species'] ?? 'all'));
        if (!in_array($species, ['all', 'dog', 'cat', 'other'], true)) {
            $species = 'all';
        }

        $petModel = new Pet($this->db);
        $patients = $petModel->searchForVet($vetId, $q, $species);

        $selectedPet = null;
        $history = [];
        $petId = (int)($_GET['pet_id'] ?? 0);
        if ($petId > 0) {
            if ($petModel->isPatientOfVet($petId, $vetId)) {
                $selectedPet = $petModel->find($petId);
                $history = (new MedicalRecord($this->db))->forPet($petId);
            } else {
                $this->abort(404);
            }
        }

        $this->render('vet/vet-patients', [
            'patients'    => $patients,
            'selectedPet' => $selectedPet,
            'history'     => $history,
            'q'           => $q,
            'species'     => $species,
        ]);
    }

    public function prescription(): void
    {
        $vetId = $this->currentUserId();
        $petModel = new Pet($this->db);
        $patients = $petModel->searchForVet($vetId);
        $errors = [];
        $old = [
            'pet_id'      => (string)($_GET['pet_id'] ?? ''),
            'visit_date'  => date('Y-m-d'),
            'record_type' => 'prescription',
            'title'       => '',
            'dosage'      => '',
            'notes'       => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'pet_id'      => trim((string)($_POST['pet_id'] ?? '')),
                'visit_date'  => trim((string)($_POST['visit_date'] ?? '')),
                'record_type' => trim((string)($_POST['record_type'] ?? 'prescription')),
                'title'       => trim((string)($_POST['title'] ?? '')),
                'dosage'      => trim((string)($_POST['dosage'] ?? '')),
                'notes'       => trim((string)($_POST['notes'] ?? '')),
            ];

            $v = (new Validator())
                ->required('pet_id', $old['pet_id'], 'Patient')
                ->required('visit_date', $old['visit_date'], 'Visit Date')
                ->date('visit_date', $old['visit_date'], 'Visit Date')
                ->required('record_type', $old['record_type'], 'Record Type')
                ->in('record_type', $old['record_type'], ['vaccination', 'treatment', 'checkup', 'surgery', 'prescription'], 'Record Type')
                ->required('title', $old['title'], 'Treatment / Vaccine Name')
                ->maxLen('title', $old['title'], 150, 'Treatment / Vaccine Name')
                ->required('dosage', $old['dosage'], 'Dosage / Medicine')
                ->maxLen('dosage', $old['dosage'], 150, 'Dosage / Medicine')
                ->required('notes', $old['notes'], 'Clinical Notes')
                ->file('file', $_FILES, false, true, MAX_DOC_BYTES);

            $petId = (int)$old['pet_id'];
            if ($petId > 0 && !$petModel->isPatientOfVet($petId, $vetId)) {
                $v->addError('pet_id', 'You can only write medical records for your own patients.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $filePath = Upload::hasFile($_FILES, 'file')
                    ? Upload::store($_FILES['file'], 'prescriptions', true, true)
                    : null;

                $mrId = (new MedicalRecord($this->db))->create([
                    'pet_id'      => $petId,
                    'vet_id'      => $vetId,
                    'record_type' => $old['record_type'],
                    'title'       => $old['title'],
                    'dosage'      => $old['dosage'],
                    'notes'       => $old['notes'],
                    'file'        => $filePath,
                    'visit_date'  => $old['visit_date'],
                ]);

                $pet = $petModel->find($petId);
                if ($pet) {
                    (new Message($this->db))->sendSystem(
                        (int)$pet['owner_id'],
                        'New Medical Record Added',
                        (Auth::user()['name'] ?? 'Your vet') . " added a new {$old['record_type']} record ({$old['title']}) for {$pet['name']}."
                    );
                }

                $this->logActivity('prescription_add', "Vet added medical record #{$mrId} for pet #{$petId}");
                flash_set('success', 'Medical record saved and pet owner notified.');
                $this->redirect('vet-patients', ['pet_id' => $petId]);
            }
        }

        $this->render('vet/vet-prescription', ['patients' => $patients, 'errors' => $errors, 'old' => $old]);
    }
}
