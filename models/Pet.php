<?php
declare(strict_types=1);

class Pet extends Model
{
    public function forOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM pets WHERE owner_id = :uid ORDER BY created_at DESC');
        $stmt->execute(['uid' => $ownerId]);
        return $stmt->fetchAll();
    }

    public function findOwned(int $id, int $ownerId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pets WHERE id = :id AND owner_id = :uid LIMIT 1');
        $stmt->execute(['id' => $id, 'uid' => $ownerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.name AS owner_name, u.phone AS owner_phone, u.email AS owner_email
             FROM pets p
             INNER JOIN users u ON u.id = p.owner_id
             WHERE p.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pets (owner_id, name, species, breed, age, weight, gender, photo)
             VALUES (:owner_id, :name, :species, :breed, :age, :weight, :gender, :photo)'
        );
        $stmt->execute([
            'owner_id' => $data['owner_id'],
            'name'     => $data['name'],
            'species'  => $data['species'],
            'breed'    => $data['breed'],
            'age'      => $data['age'],
            'weight'   => $data['weight'],
            'gender'   => $data['gender'] ?? null,
            'photo'    => $data['photo'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateOwned(int $id, int $ownerId, array $data): bool
    {
        $params = [
            'id'     => $id,
            'uid'    => $ownerId,
            'age'    => $data['age'],
            'weight' => $data['weight'],
        ];
        $extra = '';
        if (isset($data['photo']) && $data['photo'] !== '') {
            $extra .= ', photo = :photo';
            $params['photo'] = $data['photo'];
        }
        if (isset($data['breed']) && $data['breed'] !== '') {
            $extra .= ', breed = :breed';
            $params['breed'] = $data['breed'];
        }
        $stmt = $this->db->prepare(
            "UPDATE pets SET age = :age, weight = :weight{$extra} WHERE id = :id AND owner_id = :uid"
        );
        return $stmt->execute($params);
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pets WHERE id = :id AND owner_id = :uid');
        return $stmt->execute(['id' => $id, 'uid' => $ownerId]);
    }

    public function countForOwner(int $ownerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pets WHERE owner_id = :uid');
        $stmt->execute(['uid' => $ownerId]);
        return (int)$stmt->fetchColumn();
    }

    
    public function searchForVet(int $vetId, string $q = '', string $species = 'all'): array
    {
        $sql = 'SELECT DISTINCT p.id AS pet_id, p.name AS pet_name, p.species, p.breed, p.age, p.weight,
                       u.id AS owner_id, u.name AS owner_name, u.phone AS owner_phone,
                       (SELECT MAX(a2.appt_date) FROM appointments a2 WHERE a2.pet_id = p.id AND a2.vet_id = :v2) AS last_visit
                FROM pets p
                INNER JOIN appointments a ON a.pet_id = p.id
                INNER JOIN users u ON u.id = p.owner_id
                WHERE a.vet_id = :v1';
        $params = ['v1' => $vetId, 'v2' => $vetId];

        if ($q !== '') {
            $like = '%' . escape_like($q) . '%';
            $sql .= ' AND (p.name LIKE :q1 OR u.name LIKE :q2 OR p.breed LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if ($species !== '' && $species !== 'all') {
            $sql .= ' AND p.species = :species';
            $params['species'] = $species;
        }
        $sql .= ' ORDER BY last_visit DESC, p.name ASC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function isPatientOfVet(int $petId, int $vetId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM appointments WHERE pet_id = :pid AND vet_id = :vid'
        );
        $stmt->execute(['pid' => $petId, 'vid' => $vetId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
