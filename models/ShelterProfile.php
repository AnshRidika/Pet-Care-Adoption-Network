<?php
declare(strict_types=1);

class ShelterProfile extends Model
{
    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO shelter_profiles (user_id, org_name, reg_number, certificate_file, bio)
             VALUES (:user_id, :org_name, :reg_number, :certificate_file, :bio)'
        );
        return $stmt->execute([
            'user_id'          => $data['user_id'],
            'org_name'         => $data['org_name'],
            'reg_number'       => $data['reg_number'],
            'certificate_file' => $data['certificate_file'],
            'bio'              => $data['bio'] ?? null,
        ]);
    }

    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.name, u.email, u.phone, u.address, u.city, u.photo, u.status,
                    sp.org_name, sp.reg_number, sp.certificate_file, sp.bio, sp.verified_at,
                    COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible'), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible') AS review_count
             FROM users u
             INNER JOIN shelter_profiles sp ON sp.user_id = u.id
             WHERE u.id = :id AND u.role = 'shelter'
             LIMIT 1"
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function activeList(): array
    {
        $stmt = $this->db->query(
            "SELECT u.id, u.name, u.phone, u.city, u.address, sp.org_name, sp.bio,
                    COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible'), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.target_id = u.id AND r.status = 'visible') AS review_count
             FROM users u
             INNER JOIN shelter_profiles sp ON sp.user_id = u.id
             WHERE u.role = 'shelter' AND u.status = 'active'
             ORDER BY sp.org_name ASC"
        );
        return $stmt->fetchAll();
    }

    public function updateBio(int $userId, string $bio): bool
    {
        $stmt = $this->db->prepare('UPDATE shelter_profiles SET bio = :bio WHERE user_id = :uid');
        return $stmt->execute(['bio' => $bio, 'uid' => $userId]);
    }

    public function markVerified(int $userId): bool
    {
        $stmt = $this->db->prepare('UPDATE shelter_profiles SET verified_at = NOW() WHERE user_id = :uid');
        return $stmt->execute(['uid' => $userId]);
    }
}
