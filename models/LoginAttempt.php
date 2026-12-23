<?php
declare(strict_types=1);

class LoginAttempt extends Model
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    public function recordFailure(string $email, string $ip): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, NOW())'
        );
        $stmt->execute(['email' => strtolower($email), 'ip' => $ip]);
    }

    public function countRecent(string $email, string $ip, int $minutes = self::LOCK_MINUTES): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND ip = :ip
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :mins MINUTE)'
        );
        $stmt->bindValue('email', strtolower($email));
        $stmt->bindValue('ip', $ip);
        $stmt->bindValue('mins', $minutes, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function isLocked(string $email, string $ip): bool
    {
        return $this->countRecent($email, $ip) >= self::MAX_ATTEMPTS;
    }

    public function clear(string $email, string $ip): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE email = :email AND ip = :ip');
        $stmt->execute(['email' => strtolower($email), 'ip' => $ip]);
    }
}
