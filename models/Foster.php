<?php
declare(strict_types=1);

class Foster extends Model
{
    public function forShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, l.name AS animal_name, l.species, l.breed
             FROM fosters f
             INNER JOIN adoption_listings l ON l.id = f.listing_id
             WHERE f.shelter_id = :sid
             ORDER BY (f.status = "active") DESC, f.start_date DESC'
        );
        $stmt->execute(['sid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO fosters (listing_id, shelter_id, foster_name, location, start_date, status)
             VALUES (:lid, :sid, :fn, :loc, :sd, 'active')"
        );
        $stmt->execute([
            'lid' => $data['listing_id'],
            'sid' => $data['shelter_id'],
            'fn'  => $data['foster_name'],
            'loc' => $data['location'],
            'sd'  => $data['start_date'] ?: date('Y-m-d'),
        ]);
        return (int)$this->db->lastInsertId();
    }
}
