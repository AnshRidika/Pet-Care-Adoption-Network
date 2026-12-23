<?php
declare(strict_types=1);

class LostPet extends Model
{
    public function activeBoard(int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM lost_pets WHERE status = 'lost' ORDER BY lost_date DESC, id DESC LIMIT :lim"
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function forReporter(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM lost_pets WHERE reporter_id = :uid ORDER BY created_at DESC'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function countActiveForReporter(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM lost_pets WHERE reporter_id = :uid AND status = 'lost'");
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO lost_pets (reporter_id, pet_name, species, breed, description, last_seen_location, lost_date, contact_phone, photo, status)
             VALUES (:rep, :name, :sp, :breed, :desc, :loc, :ldate, :ph, :photo, 'lost')"
        );
        $stmt->execute([
            'rep'   => $data['reporter_id'],
            'name'  => $data['pet_name'],
            'sp'    => $data['species'],
            'breed' => $data['breed'],
            'desc'  => $data['description'],
            'loc'   => $data['last_seen_location'],
            'ldate' => $data['lost_date'],
            'ph'    => $data['contact_phone'],
            'photo' => $data['photo'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function markFound(int $id, int $reporterId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lost_pets SET status = 'found' WHERE id = :id AND reporter_id = :uid AND status = 'lost'"
        );
        $stmt->execute(['id' => $id, 'uid' => $reporterId]);
        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE lost_pets SET status = :st WHERE id = :id');
        return $stmt->execute(['st' => $status, 'id' => $id]);
    }
}
