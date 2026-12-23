<?php
declare(strict_types=1);

class DonationController extends Controller
{
    public function donate(): void
    {
        $shelters = (new ShelterProfile($this->db))->activeList();
        $errors = [];
        $old = [
            'shelter_id'   => (string)($_GET['shelter_id'] ?? ($shelters[0]['id'] ?? '')),
            'donor_name'   => (string)(Auth::user()['name'] ?? ''),
            'donor_email'  => '',
            'is_anonymous' => '',
            'amount'       => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $isAnon = !empty($_POST['is_anonymous']);
            $old = [
                'shelter_id'   => trim((string)($_POST['shelter_id'] ?? '')),
                'donor_name'   => trim((string)($_POST['donor_name'] ?? '')),
                'donor_email'  => trim((string)($_POST['donor_email'] ?? '')),
                'is_anonymous' => $isAnon ? '1' : '',
                'amount'       => trim((string)($_POST['amount'] ?? '')),
            ];

            $v = (new Validator())
                ->required('shelter_id', $old['shelter_id'], 'Shelter')
                ->required('donor_email', $old['donor_email'], 'Email Address')
                ->email('donor_email', $old['donor_email'], 'Email Address')
                ->required('amount', $old['amount'], 'Donation Amount')
                ->numeric('amount', $old['amount'], 'Donation Amount')
                ->minValue('amount', $old['amount'], 10.0, 'Donation Amount');

            if (!$isAnon) {
                $v->required('donor_name', $old['donor_name'], 'Donor Name');
            }

            $shelterId = (int)$old['shelter_id'];
            $shelter = $shelterId > 0 ? (new ShelterProfile($this->db))->findByUserId($shelterId) : null;
            if ($shelter === null || $shelter['status'] !== 'active') {
                $v->addError('shelter_id', 'Please select a verified active shelter.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $res = (new Donation($this->db))->create([
                    'shelter_id'   => $shelterId,
                    'donor_id'     => Auth::check() ? $this->currentUserId() : null,
                    'donor_name'   => $old['donor_name'],
                    'donor_email'  => $old['donor_email'],
                    'is_anonymous' => $isAnon,
                    'amount'       => (float)$old['amount'],
                ]);
                $this->logActivity('donation', "Donated BDT {$old['amount']} to shelter #{$shelterId} (Ref: {$res['transaction_ref']})");
                flash_set('success', "Thank you! Simulated donation of ৳{$old['amount']} succeeded. Transaction Ref: {$res['transaction_ref']}");
                $this->redirect('donation', ['shelter_id' => $shelterId]);
            }
        }

        $this->render('public/donation', ['shelters' => $shelters, 'errors' => $errors, 'old' => $old]);
    }

    public function shelterDonations(): void
    {
        $shelterId = $this->currentUserId();
        $donModel = new Donation($this->db);
        $expModel = new ShelterExpense($this->db);
        $errors = [];
        $old = ['title' => '', 'amount' => '', 'spent_on' => date('Y-m-d')];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'title'    => trim((string)($_POST['title'] ?? '')),
                'amount'   => trim((string)($_POST['amount'] ?? '')),
                'spent_on' => trim((string)($_POST['spent_on'] ?? '')),
            ];
            $v = (new Validator())
                ->required('title', $old['title'], 'Expense Title')
                ->maxLen('title', $old['title'], 150, 'Expense Title')
                ->required('amount', $old['amount'], 'Amount')
                ->numeric('amount', $old['amount'], 'Amount')
                ->minValue('amount', $old['amount'], 1.0, 'Amount')
                ->required('spent_on', $old['spent_on'], 'Date')
                ->date('spent_on', $old['spent_on'], 'Date');

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $expModel->create($shelterId, $old['title'], (float)$old['amount'], $old['spent_on']);
                $this->logActivity('expense_add', "Shelter added expense: {$old['title']} (৳{$old['amount']})");
                flash_set('success', 'Expense recorded and balance updated.');
                $this->redirect('shelter-donations');
            }
        }

        $raised = $donModel->totalForShelter($shelterId);
        $spent = $expModel->totalForShelter($shelterId);

        $this->render('shelter/shelter-donations', [
            'donations' => $donModel->forShelter($shelterId),
            'expenses'  => $expModel->forShelter($shelterId),
            'raised'    => $raised,
            'spent'     => $spent,
            'balance'   => $raised - $spent,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }
}
