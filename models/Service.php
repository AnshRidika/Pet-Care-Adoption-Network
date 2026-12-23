<?php
declare(strict_types=1);

class Service extends Model
{
    public function forVet(int $vetId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE vet_id = :vid ORDER BY name ASC');
        $stmt->execute(['vid' => $vetId]);
        return $stmt->fetchAll();
    }

    public function findOwned(int $id, int $vetId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = :id AND vet_id = :vid LIMIT 1');
        $stmt->execute(['id' => $id, 'vid' => $vetId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsForVet(int $vetId, string $name): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM services WHERE vet_id = :vid AND LOWER(name) = LOWER(:name)');
        $stmt->execute(['vid' => $vetId, 'name' => trim($name)]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(int $vetId, string $name, float $price, int $durationMin = 30): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO services (vet_id, name, price, duration_min) VALUES (:vid, :name, :price, :dur)'
        );
        $stmt->execute(['vid' => $vetId, 'name' => $name, 'price' => $price, 'dur' => $durationMin]);
        return (int)$this->db->lastInsertId();
    }

    public function updatePriceOwned(int $id, int $vetId, float $price): bool
    {
        $stmt = $this->db->prepare('UPDATE services SET price = :price WHERE id = :id AND vet_id = :vid');
        return $stmt->execute(['price' => $price, 'id' => $id, 'vid' => $vetId]);
    }

    public function deleteOwned(int $id, int $vetId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM services WHERE id = :id AND vet_id = :vid');
        return $stmt->execute(['id' => $id, 'vid' => $vetId]);
    }

    public function distinctNames(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT name FROM services ORDER BY name ASC');
        return array_column($stmt->fetchAll(), 'name');
    }
}
