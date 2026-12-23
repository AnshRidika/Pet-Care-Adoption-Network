<?php
declare(strict_types=1);

class ShelterMedicalLog extends Model
{
    public function searchForShelter(int $shelterId, string $q = ''): array
    {
        $sql = 'SELECT sml.id, sml.listing_id, l.name AS animal_name, l.species,
                       sml.treatment, sml.vet_name, sml.log_date, sml.notes
                FROM shelter_medical_logs sml
                INNER JOIN adoption_listings l ON l.id = sml.listing_id
                WHERE sml.shelter_id = :sid';
        $params = ['sid' => $shelterId];

        if ($q !== '') {
            $like = '%' . escape_like($q) . '%';
            $sql .= ' AND (l.name LIKE :q1 OR sml.treatment LIKE :q2 OR sml.vet_name LIKE :q3 OR CAST(sml.listing_id AS CHAR) = :exact_id)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['exact_id'] = ltrim($q, '#');
        }
        $sql .= ' ORDER BY sml.log_date DESC, sml.id DESC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO shelter_medical_logs (listing_id, shelter_id, treatment, vet_name, log_date, notes)
             VALUES (:lid, :sid, :tr, :vn, :ld, :notes)'
        );
        $stmt->execute([
            'lid'   => $data['listing_id'],
            'sid'   => $data['shelter_id'],
            'tr'    => $data['treatment'],
            'vn'    => $data['vet_name'],
            'ld'    => $data['log_date'],
            'notes' => $data['notes'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }
}
