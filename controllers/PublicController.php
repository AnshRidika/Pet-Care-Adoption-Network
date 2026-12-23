<?php
declare(strict_types=1);

class PublicController extends Controller
{
    public function home(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $species = trim((string)($_GET['species'] ?? 'all'));
        $source = trim((string)($_GET['source'] ?? 'all'));

        if (!in_array($species, ['all', 'dog', 'cat', 'other'], true)) {
            $species = 'all';
        }
        if (!in_array($source, ['all', 'shelter', 'rehome'], true)) {
            $source = 'all';
        }

        $listings = (new AdoptionListing($this->db))->search($q, $species, $source);
        $lostPets = (new LostPet($this->db))->activeBoard(20);
        $shelters = (new ShelterProfile($this->db))->activeList();
        $stories = (new SuccessStory($this->db))->latest(6);

        $this->render('public/home', [
            'q'        => $q,
            'species'  => $species,
            'source'   => $source,
            'listings' => $listings,
            'lostPets' => $lostPets,
            'shelters' => $shelters,
            'stories'  => $stories,
        ]);
    }

    public function vets(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $service = trim((string)($_GET['service'] ?? 'all'));

        $vets = (new VetProfile($this->db))->searchDirectory($q, $service);
        $serviceNames = (new Service($this->db))->distinctNames();

        $this->render('public/vets', [
            'q'            => $q,
            'service'      => $service,
            'vets'         => $vets,
            'serviceNames' => $serviceNames,
        ]);
    }

    public function vetProfile(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $vet = $id > 0 ? (new VetProfile($this->db))->findByUserId($id) : null;
        if ($vet === null || $vet['status'] !== 'active') {
            $this->abort(404);
        }

        $services = (new Service($this->db))->forVet($id);
        $weekStart = date('Y-m-d');
        $days = (new Appointment($this->db))->generateWeeklySlots($id, $weekStart);
        $reviews = (new Review($this->db))->forTarget($id);

        $this->render('public/vet-profile', [
            'vet'      => $vet,
            'services' => $services,
            'days'     => $days,
            'reviews'  => $reviews,
        ]);
    }

    public function shelterProfile(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $shelter = $id > 0 ? (new ShelterProfile($this->db))->findByUserId($id) : null;
        if ($shelter === null || $shelter['status'] !== 'active') {
            $this->abort(404);
        }

        $animals = (new AdoptionListing($this->db))->availableForShelter($id);
        $stories = (new SuccessStory($this->db))->forShelter($id);
        $reviews = (new Review($this->db))->forTarget($id);

        $this->render('public/shelter-profile', [
            'shelter' => $shelter,
            'animals' => $animals,
            'stories' => $stories,
            'reviews' => $reviews,
        ]);
    }
}
