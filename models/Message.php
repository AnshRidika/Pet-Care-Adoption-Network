<?php
declare(strict_types=1);

class Message extends Model
{
    public function send(?int $senderId, int $receiverId, string $subject, string $body): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO messages (sender_id, receiver_id, subject, body, is_read)
             VALUES (:sid, :rid, :subj, :body, 0)'
        );
        $stmt->execute([
            'sid'  => $senderId,
            'rid'  => $receiverId,
            'subj' => $subject !== '' ? $subject : null,
            'body' => $body,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function sendSystem(int $receiverId, string $subject, string $body): int
    {
        return $this->send(null, $receiverId, $subject, $body);
    }

    public function inboxForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, COALESCE(u.name, "System Notification") AS sender_name, u.role AS sender_role
             FROM messages m
             LEFT JOIN users u ON u.id = m.sender_id
             WHERE m.receiver_id = :uid
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT 50'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function sentByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.name AS receiver_name, u.role AS receiver_role
             FROM messages m
             INNER JOIN users u ON u.id = m.receiver_id
             WHERE m.sender_id = :uid
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT 50'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = :uid AND is_read = 0');
        $stmt->execute(['uid' => $userId]);
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = :uid AND is_read = 0');
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}
