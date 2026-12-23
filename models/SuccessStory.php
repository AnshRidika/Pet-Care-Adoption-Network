<?php
declare(strict_types=1);

class SuccessStory extends Model
{
    public function latest(int $limit = 12): array
    {
        $stmt = $this->db->prepare(
            'SELECT ss.*, COALESCE(sp.org_name, u.name) AS shelter_name
             FROM success_stories ss
             INNER JOIN users u ON u.id = ss.shelter_id
             LEFT JOIN shelter_profiles sp ON sp.user_id = u.id
             ORDER BY ss.adopted_on DESC, ss.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function forShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM success_stories WHERE shelter_id = :sid ORDER BY adopted_on DESC, id DESC'
        );
        $stmt->execute(['sid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO success_stories (shelter_id, pet_name, breed, adopter_name, adopted_on, quote, photo)
             VALUES (:sid, :pn, :br, :an, :dt, :q, :ph)'
        );
        $stmt->execute([
            'sid' => $data['shelter_id'],
            'pn'  => $data['pet_name'],
            'br'  => $data['breed'],
            'an'  => $data['adopter_name'],
            'dt'  => $data['adopted_on'],
            'q'   => $data['quote'],
            'ph'  => $data['photo'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM success_stories WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
