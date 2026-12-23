<?php
declare(strict_types=1);

class VetProfile extends Model
{
    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vet_profiles (user_id, clinic_name, reg_number, license_file, services_offered, accepting_patients, bio)
             VALUES (:user_id, :clinic_name, :reg_number, :license_file, :services_offered, :accepting_patients, :bio)'
        );
        return $stmt->execute([
            'user_id'            => $data['user_id'],
            'clinic_name'        => $data['clinic_name'],
            'reg_number'         => $data['reg_number'],
            'license_file'       => $data['license_file'],
            'services_offered'   => $data['services_offered'] ?? null,
            'accepting_patients' => $data['accepting_patients'] ?? 1,
            'bio'                => $data['bio'] ?? null,
        ]);
    }

    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.name, u.email, u.phone, u.address, u.city, u.photo, u.status,
                    vp.clinic_name, vp.reg_number, vp.license_file, vp.services_offered,
                    vp.accepting_patients, vp.bio, vp.verified_at,
                    COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible'), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible') AS review_count
             FROM users u
             INNER JOIN vet_profiles vp ON vp.user_id = u.id
             WHERE u.id = :id AND u.role = 'vet'
             LIMIT 1"
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markVerified(int $userId): bool
    {
        $stmt = $this->db->prepare('UPDATE vet_profiles SET verified_at = NOW() WHERE user_id = :uid');
        return $stmt->execute(['uid' => $userId]);
    }

    public function setAccepting(int $vetId, bool $accepting): bool
    {
        $stmt = $this->db->prepare('UPDATE vet_profiles SET accepting_patients = :acc WHERE user_id = :uid');
        return $stmt->execute(['acc' => $accepting ? 1 : 0, 'uid' => $vetId]);
    }

    public function searchDirectory(string $q = '', string $service = ''): array
    {
        $sql = "SELECT u.id, u.name, u.phone, u.city, u.address,
                       vp.clinic_name, vp.services_offered, vp.accepting_patients, vp.bio,
                       COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible'), 0) AS avg_rating,
                       (SELECT COUNT(*) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible') AS review_count
                FROM users u
                INNER JOIN vet_profiles vp ON vp.user_id = u.id
                WHERE u.role = 'vet' AND u.status = 'active'";
        $params = [];

        if ($q !== '') {
            $like = '%' . escape_like($q) . '%';
            $sql .= ' AND (u.name LIKE :q1 OR vp.clinic_name LIKE :q2 OR u.city LIKE :q3 OR vp.services_offered LIKE :q4)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }
        if ($service !== '' && $service !== 'all') {
            $sLike = '%' . escape_like($service) . '%';
            $sql .= ' AND (vp.services_offered LIKE :s1 OR EXISTS (SELECT 1 FROM services s WHERE s.vet_id = u.id AND s.name LIKE :s2))';
            $params['s1'] = $sLike;
            $params['s2'] = $sLike;
        }
        $sql .= ' ORDER BY avg_rating DESC, u.name ASC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $vets = $stmt->fetchAll();

        // Attach upfront services & fees for each vet
        if ($vets) {
            $srvModel = new Service($this->db);
            foreach ($vets as &$vet) {
                $vet['services'] = $srvModel->forVet((int)$vet['id']);
            }
            unset($vet);
        }
        return $vets;
    }

    public function activeList(): array
    {
        return $this->searchDirectory();
    }
}
