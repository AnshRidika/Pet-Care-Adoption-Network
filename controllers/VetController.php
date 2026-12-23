<?php
declare(strict_types=1);

class VetController extends Controller
{
    public function dashboard(): void
    {
        $vetId = $this->currentUserId();
        $apptModel = new Appointment($this->db);

        $this->render('vet/vet-dashboard', [
            'profile'      => (new VetProfile($this->db))->findByUserId($vetId),
            'services'     => (new Service($this->db))->forVet($vetId),
            'stats'        => $apptModel->countForVetStats($vetId),
            'appointments' => $apptModel->forVet($vetId, date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))),
        ]);
    }
}
