<?php
declare(strict_types=1);

class RememberToken extends Model
{
    public function create(int $userId, string $selector, string $tokenHash, string $expiresAt): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
             VALUES (:user_id, :selector, :token_hash, :expires_at)'
        );
        return $stmt->execute([
            'user_id'    => $userId,
            'selector'   => $selector,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function findBySelector(string $selector): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM remember_tokens WHERE selector = :selector LIMIT 1');
        $stmt->execute(['selector' => $selector]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function rotate(int $id, string $newHash, string $newExpiresAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE remember_tokens SET token_hash = :hash, expires_at = :exp WHERE id = :id'
        );
        return $stmt->execute(['hash' => $newHash, 'exp' => $newExpiresAt, 'id' => $id]);
    }

    public function deleteBySelector(string $selector): bool
    {
        $stmt = $this->db->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        return $stmt->execute(['selector' => $selector]);
    }

    public function deleteAllForUser(int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM remember_tokens WHERE user_id = :uid');
        return $stmt->execute(['uid' => $userId]);
    }
}
