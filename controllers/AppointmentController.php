<?php
declare(strict_types=1);

class AppointmentController extends Controller
{
    public function bookPage(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $service = trim((string)($_GET['service'] ?? 'all'));
        $vets = (new VetProfile($this->db))->searchDirectory($q, $service);

        $selectedVetId = (int)($_GET['vet_id'] ?? ($vets[0]['id'] ?? 0));
        $selectedVet = $selectedVetId > 0 ? (new VetProfile($this->db))->findByUserId($selectedVetId) : null;

        $weekParam = trim((string)($_GET['week'] ?? ''));
        $weekStart = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekParam) && $weekParam >= date('Y-m-d'))
            ? $weekParam
            : date('Y-m-d');

        $days = [];
        $services = [];
        if ($selectedVet !== null && $selectedVet['status'] === 'active') {
            $days = (new Appointment($this->db))->generateWeeklySlots($selectedVetId, $weekStart);
            $services = (new Service($this->db))->forVet($selectedVetId);
        }

        $prevWeek = date('Y-m-d', strtotime($weekStart . ' -7 days'));
        if ($prevWeek < date('Y-m-d')) {
            $prevWeek = date('Y-m-d');
        }
        $nextWeek = date('Y-m-d', strtotime($weekStart . ' +7 days'));

        $this->render('owner/owner-book', [
            'q'           => $q,
            'service'     => $service,
            'vets'        => $vets,
            'selectedVet' => $selectedVet,
            'weekStart'   => $weekStart,
            'prevWeek'    => $prevWeek,
            'nextWeek'    => $nextWeek,
            'days'        => $days,
            'services'    => $services,
        ]);
    }

    public function confirm(): void
    {
        $ownerId = $this->currentUserId();
        $vetId = (int)($_GET['vet_id'] ?? $_POST['vet_id'] ?? 0);
        $apptDate = trim((string)($_GET['date'] ?? $_POST['appt_date'] ?? ''));
        $startTime = trim((string)($_GET['time'] ?? $_POST['start_time'] ?? ''));

        $vet = $vetId > 0 ? (new VetProfile($this->db))->findByUserId($vetId) : null;
        if ($vet === null || $vet['status'] !== 'active' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $apptDate) || !preg_match('/^\d{2}:\d{2}/', $startTime)) {
            $this->abort(404);
        }
        $startTime = substr($startTime, 0, 5);
        $endTime = date('H:i', strtotime($apptDate . ' ' . $startTime) + 1800);

        $pets = (new Pet($this->db))->forOwner($ownerId);
        $services = (new Service($this->db))->forVet($vetId);
        $errors = [];
        $old = ['pet_id' => '', 'service_id' => (string)($services[0]['id'] ?? ''), 'reason' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'pet_id'     => trim((string)($_POST['pet_id'] ?? '')),
                'service_id' => trim((string)($_POST['service_id'] ?? '')),
                'reason'     => trim((string)($_POST['reason'] ?? '')),
            ];
            $v = (new Validator())
                ->required('pet_id', $old['pet_id'], 'Pet')
                ->required('service_id', $old['service_id'], 'Service')
                ->required('appt_date', $apptDate, 'Appointment Date')
                ->date('appt_date', $apptDate, 'Appointment Date')
                ->required('reason', $old['reason'], 'Reason')
                ->minLen('reason', $old['reason'], 5, 'Reason')
                ->maxLen('reason', $old['reason'], 500, 'Reason');

            $petId = (int)$old['pet_id'];
            $serviceId = (int)$old['service_id'];
            if ($petId > 0 && (new Pet($this->db))->findOwned($petId, $ownerId) === null) {
                $v->addError('pet_id', 'Please select one of your own pets.');
            }
            $srv = $serviceId > 0 ? (new Service($this->db))->findOwned($serviceId, $vetId) : null;
            if ($srv === null) {
                $v->addError('service_id', 'Please select a valid service offered by this vet.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                try {
                    $apptId = (new Appointment($this->db))->book(
                        $ownerId,
                        $vetId,
                        $petId,
                        $serviceId,
                        $apptDate,
                        $startTime,
                        $endTime,
                        $old['reason']
                    );
                    (new Message($this->db))->sendSystem(
                        $vetId,
                        'New Appointment Booked',
                        (Auth::user()['name'] ?? 'A pet owner') . " booked {$srv['name']} on {$apptDate} at {$startTime}."
                    );
                    $this->logActivity('appointment_book', "Booked appt #{$apptId} with vet #{$vetId} on {$apptDate} {$startTime}");
                    flash_set('success', "Appointment confirmed with {$vet['name']} on {$apptDate} at {$startTime}.");
                    $this->redirect('owner-dashboard');
                } catch (RuntimeException $e) {
                    $errors['general'] = $e->getMessage();
                }
            }
        }

        $this->render('owner/owner-book-confirm', [
            'vet'       => $vet,
            'apptDate'  => $apptDate,
            'startTime' => $startTime,
            'endTime'   => $endTime,
            'pets'      => $pets,
            'services'  => $services,
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $id = (int)($_POST['id'] ?? 0);
        if ((new Appointment($this->db))->cancelByOwner($id, $this->currentUserId())) {
            $this->logActivity('appointment_cancel', "Owner cancelled appointment #{$id}");
            flash_set('success', 'Appointment cancelled and the vet has been notified.');
        } else {
            flash_set('error', 'Unable to cancel this appointment.');
        }
        $this->redirect('owner-dashboard');
    }

    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $id = (int)($_POST['id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));
        if ((new Appointment($this->db))->updateStatusByVet($id, $this->currentUserId(), $status)) {
            $this->logActivity('appointment_status', "Vet updated appointment #{$id} to {$status}");
            flash_set('success', "Appointment marked as {$status}.");
        } else {
            flash_set('error', 'Could not update appointment status.');
        }
        $this->redirect('vet-dashboard');
    }
}
