<?php
declare(strict_types=1);

class AdoptionListing extends Model
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, u.name AS poster_name, u.role AS poster_role, sp.org_name
             FROM adoption_listings l
             INNER JOIN users u ON u.id = l.posted_by
             LEFT JOIN shelter_profiles sp ON sp.user_id = u.id
             WHERE l.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findOwned(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM adoption_listings WHERE id = :id AND posted_by = :uid LIMIT 1');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function search(string $q = '', string $species = 'all', string $source = 'all'): array
    {
        $sql = "SELECT l.id, l.posted_by, l.source, l.name, l.species, l.breed, l.age, l.gender,
                       l.health, l.description, l.photo, l.status, l.created_at,
                       COALESCE(sp.org_name, u.name) AS poster_name
                FROM adoption_listings l
                INNER JOIN users u ON u.id = l.posted_by
                LEFT JOIN shelter_profiles sp ON sp.user_id = u.id
                WHERE l.status = 'available'";
        $params = [];

        if ($q !== '') {
            $like = '%' . escape_like($q) . '%';
            $sql .= ' AND (l.name LIKE :q1 OR l.breed LIKE :q2 OR l.description LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if ($species !== '' && $species !== 'all') {
            $sql .= ' AND l.species = :species';
            $params['species'] = $species;
        }
        if ($source !== '' && $source !== 'all') {
            $sql .= ' AND l.source = :source';
            $params['source'] = $source;
        }
        $sql .= ' ORDER BY l.created_at DESC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function forPoster(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM adoption_listings WHERE posted_by = :uid ORDER BY created_at DESC');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function availableForShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM adoption_listings WHERE posted_by = :uid AND status = 'available' ORDER BY created_at DESC"
        );
        $stmt->execute(['uid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function pendingRehome(): array
    {
        $stmt = $this->db->query(
            "SELECT l.*, u.name AS owner_name, u.email AS owner_email
             FROM adoption_listings l
             INNER JOIN users u ON u.id = l.posted_by
             WHERE l.source = 'rehome' AND l.status = 'pending'
             ORDER BY l.created_at ASC"
        );
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO adoption_listings (posted_by, source, name, species, breed, age, gender, health, description, rehome_reason, photo, status)
             VALUES (:posted_by, :source, :name, :species, :breed, :age, :gender, :health, :description, :rehome_reason, :photo, :status)'
        );
        $stmt->execute([
            'posted_by'     => $data['posted_by'],
            'source'        => $data['source'],
            'name'          => $data['name'],
            'species'       => $data['species'],
            'breed'         => $data['breed'],
            'age'           => $data['age'],
            'gender'        => $data['gender'],
            'health'        => $data['health'],
            'description'   => $data['description'] ?? null,
            'rehome_reason' => $data['rehome_reason'] ?? null,
            'photo'         => $data['photo'] ?? null,
            'status'        => $data['status'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateOwned(int $id, int $userId, array $data): bool
    {
        $params = [
            'id'     => $id,
            'uid'    => $userId,
            'name'   => $data['name'],
            'species'=> $data['species'],
            'breed'  => $data['breed'],
            'age'    => $data['age'],
            'gender' => $data['gender'],
            'health' => $data['health'],
            'desc'   => $data['description'] ?? null,
            'status' => $data['status'],
        ];
        $photoSql = '';
        if (!empty($data['photo'])) {
            $photoSql = ', photo = :photo';
            $params['photo'] = $data['photo'];
        }
        $stmt = $this->db->prepare(
            "UPDATE adoption_listings
             SET name = :name, species = :species, breed = :breed, age = :age,
                 gender = :gender, health = :health, description = :desc, status = :status{$photoSql}
             WHERE id = :id AND posted_by = :uid"
        );
        return $stmt->execute($params);
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM adoption_listings WHERE id = :id AND posted_by = :uid');
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE adoption_listings SET status = :st WHERE id = :id');
        return $stmt->execute(['st' => $status, 'id' => $id]);
    }

    public function shelterOutcomeStats(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS rescued,
                SUM(CASE WHEN status = 'adopted' THEN 1 ELSE 0 END) AS adopted,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS in_shelter
             FROM adoption_listings
             WHERE posted_by = :uid AND source = 'shelter'"
        );
        $stmt->execute(['uid' => $shelterId]);
        $row = $stmt->fetch() ?: [];
        return [
            'rescued'    => (int)($row['rescued'] ?? 0),
            'adopted'    => (int)($row['adopted'] ?? 0),
            'in_shelter' => (int)($row['in_shelter'] ?? 0),
        ];
    }

    public function countAdopted(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM adoption_listings WHERE status = 'adopted'")->fetchColumn();
    }

    public function adoptionsMonthly(): array
    {
        $stmt = $this->db->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM adoption_listings
             WHERE status = 'adopted'
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY ym DESC
             LIMIT 6"
        );
        return array_reverse($stmt->fetchAll());
    }
}
