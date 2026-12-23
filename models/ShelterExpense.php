<?php
declare(strict_types=1);

class ShelterExpense extends Model
{
    public function forShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM shelter_expenses WHERE shelter_id = :sid ORDER BY spent_on DESC, id DESC'
        );
        $stmt->execute(['sid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function totalForShelter(int $shelterId): float
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(amount), 0) FROM shelter_expenses WHERE shelter_id = :sid');
        $stmt->execute(['sid' => $shelterId]);
        return (float)$stmt->fetchColumn();
    }

    public function create(int $shelterId, string $title, float $amount, string $spentOn): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO shelter_expenses (shelter_id, title, amount, spent_on) VALUES (:sid, :title, :amt, :dt)'
        );
        $stmt->execute(['sid' => $shelterId, 'title' => $title, 'amt' => $amount, 'dt' => $spentOn]);
        return (int)$this->db->lastInsertId();
    }
}
