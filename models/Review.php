<?php
declare(strict_types=1);

class Review extends Model
{
    public function forTarget(int $targetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, u.name AS reviewer_name
             FROM reviews r
             INNER JOIN users u ON u.id = r.reviewer_id
             WHERE r.target_id = :tid AND r.status = 'visible'
             ORDER BY r.created_at DESC"
        );
        $stmt->execute(['tid' => $targetId]);
        return $stmt->fetchAll();
    }

    public function summaryForTarget(int $targetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating, COUNT(*) AS total
             FROM reviews WHERE target_id = :tid AND status = 'visible'"
        );
        $stmt->execute(['tid' => $targetId]);
        $row = $stmt->fetch() ?: [];
        return [
            'avg_rating' => (float)($row['avg_rating'] ?? 0),
            'total'      => (int)($row['total'] ?? 0),
        ];
    }

    
    public function canReview(int $ownerId, int $targetId): bool
    {
        $stmtUser = $this->db->prepare("SELECT role FROM users WHERE id = :id AND status = 'active' LIMIT 1");
        $stmtUser->execute(['id' => $targetId]);
        $role = $stmtUser->fetchColumn();

        if ($role === 'vet') {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM appointments
                 WHERE owner_id = :oid AND vet_id = :vid AND status = 'completed'"
            );
            $stmt->execute(['oid' => $ownerId, 'vid' => $targetId]);
            return (int)$stmt->fetchColumn() > 0;
        }

        if ($role === 'shelter') {
            $stmtApp = $this->db->prepare(
                'SELECT COUNT(*) FROM adoption_applications aa
                 INNER JOIN adoption_listings l ON l.id = aa.listing_id
                 WHERE aa.applicant_id = :oid AND l.posted_by = :sid'
            );
            $stmtApp->execute(['oid' => $ownerId, 'sid' => $targetId]);
            if ((int)$stmtApp->fetchColumn() > 0) {
                return true;
            }
            $stmtDon = $this->db->prepare(
                "SELECT COUNT(*) FROM donations
                 WHERE donor_id = :oid AND shelter_id = :sid AND status = 'success'"
            );
            $stmtDon->execute(['oid' => $ownerId, 'sid' => $targetId]);
            return (int)$stmtDon->fetchColumn() > 0;
        }

        return false;
    }

    public function hasReviewed(int $reviewerId, int $targetId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reviews WHERE reviewer_id = :rid AND target_id = :tid');
        $stmt->execute(['rid' => $reviewerId, 'tid' => $targetId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(int $reviewerId, int $targetId, int $rating, string $comment): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO reviews (reviewer_id, target_id, rating, comment, status)
             VALUES (:rid, :tid, :rating, :comment, 'visible')"
        );
        $stmt->execute([
            'rid'     => $reviewerId,
            'tid'     => $targetId,
            'rating'  => $rating,
            'comment' => $comment,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE reviews SET status = :st WHERE id = :id');
        return $stmt->execute(['st' => $status, 'id' => $id]);
    }
}
