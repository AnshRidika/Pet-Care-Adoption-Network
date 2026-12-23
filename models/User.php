<?php
declare(strict_types=1);

class User extends Model
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, phone, password_hash, role, gender, address, city, photo, status)
             VALUES (:name, :email, :phone, :password_hash, :role, :gender, :address, :city, :photo, :status)'
        );
        $stmt->execute([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'phone'         => $data['phone'],
            'password_hash' => $data['password_hash'],
            'role'          => $data['role'],
            'gender'        => $data['gender'] ?? null,
            'address'       => $data['address'] ?? null,
            'city'          => $data['city'] ?? null,
            'photo'         => $data['photo'] ?? null,
            'status'        => $data['status'] ?? 'pending',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $params = [
            'id'      => $id,
            'name'    => $data['name'],
            'email'   => $data['email'],
            'phone'   => $data['phone'],
            'role'    => $data['role'],
            'gender'  => $data['gender'] ?? null,
            'address' => $data['address'] ?? null,
            'city'    => $data['city'] ?? null,
            'status'  => $data['status'],
        ];
        $pwSql = '';
        if (!empty($data['password_hash'])) {
            $pwSql = ', password_hash = :password_hash';
            $params['password_hash'] = $data['password_hash'];
        }
        $stmt = $this->db->prepare(
            "UPDATE users
             SET name = :name, email = :email, phone = :phone, role = :role,
                 gender = :gender, address = :address, city = :city, status = :status{$pwSql}
             WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET status = :status WHERE id = :id');
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    public function ban(int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE users SET status = 'suspended' WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $rt = new RememberToken($this->db);
            $rt->deleteAllForUser($userId);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function touchLastLogin(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function search(string $q = '', string $role = 'all', string $status = 'all'): array
    {
        $sql = 'SELECT id, name, email, phone, role, city, status, created_at, last_login_at FROM users WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3)';
            $like = '%' . escape_like($q) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if ($role !== '' && $role !== 'all') {
            $sql .= ' AND role = :role';
            $params['role'] = $role;
        }
        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY created_at DESC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listByRoles(array $roles, string $status = 'active'): array
    {
        if (!$roles) {
            return [];
        }
        $placeholders = [];
        $params = ['status' => $status];
        foreach (array_values($roles) as $i => $role) {
            $key = 'r' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $role;
        }
        $in = implode(', ', $placeholders);
        $stmt = $this->db->prepare(
            "SELECT id, name, email, role, city FROM users WHERE role IN ({$in}) AND status = :status ORDER BY name ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function pendingProviders(): array
    {
        $stmt = $this->db->query(
            "SELECT u.id, u.name, u.email, u.phone, u.role, u.city, u.created_at,
                    COALESCE(vp.clinic_name, sp.org_name) AS org_label,
                    COALESCE(vp.reg_number, sp.reg_number) AS reg_number,
                    COALESCE(vp.license_file, sp.certificate_file) AS doc_file,
                    CASE WHEN u.role = 'vet' THEN 'license' ELSE 'certificate' END AS doc_type
             FROM users u
             LEFT JOIN vet_profiles vp ON vp.user_id = u.id
             LEFT JOIN shelter_profiles sp ON sp.user_id = u.id
             WHERE u.role IN ('vet', 'shelter') AND u.status = 'pending'
             ORDER BY u.created_at ASC"
        );
        return $stmt->fetchAll();
    }

    public function countByRole(?string $role = null, ?string $status = null): int
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE 1=1';
        $params = [];
        if ($role !== null) {
            $sql .= ' AND role = :role';
            $params['role'] = $role;
        }
        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function signupsLast7Days(): array
    {
        $stmt = $this->db->query(
            "SELECT DATE(created_at) AS day, COUNT(*) AS total
             FROM users
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        return $stmt->fetchAll();
    }
}
