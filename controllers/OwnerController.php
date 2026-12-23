<?php
declare(strict_types=1);

class OwnerController extends Controller
{
    public function dashboard(): void
    {
        $uid = $this->currentUserId();
        $petModel = new Pet($this->db);
        $apptModel = new Appointment($this->db);
        $lostModel = new LostPet($this->db);

        $this->render('owner/owner-dashboard', [
            'pets'         => $petModel->forOwner($uid),
            'petCount'     => $petModel->countForOwner($uid),
            'apptCount'    => $apptModel->countUpcomingForOwner($uid),
            'lostCount'    => $lostModel->countActiveForReporter($uid),
            'appointments' => $apptModel->upcomingForOwner($uid),
        ]);
    }
}
