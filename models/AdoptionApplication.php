<?php
declare(strict_types=1);

class AdoptionApplication extends Model
{
    public function hasApplied(int $listingId, int $applicantId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM adoption_applications WHERE listing_id = :lid AND applicant_id = :aid'
        );
        $stmt->execute(['lid' => $listingId, 'aid' => $applicantId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO adoption_applications (listing_id, applicant_id, full_name, phone, address, reason, status)
             VALUES (:lid, :aid, :fn, :ph, :addr, :rsn, 'pending')"
        );
        $stmt->execute([
            'lid'  => $data['listing_id'],
            'aid'  => $data['applicant_id'],
            'fn'   => $data['full_name'],
            'ph'   => $data['phone'],
            'addr' => $data['address'],
            'rsn'  => $data['reason'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function forApplicant(int $applicantId): array
    {
        $stmt = $this->db->prepare(
            'SELECT aa.*, l.name AS pet_name, l.species, l.breed, l.source, l.status AS listing_status
             FROM adoption_applications aa
             INNER JOIN adoption_listings l ON l.id = aa.listing_id
             WHERE aa.applicant_id = :aid
             ORDER BY aa.created_at DESC'
        );
        $stmt->execute(['aid' => $applicantId]);
        return $stmt->fetchAll();
    }

    public function forShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT aa.*, l.name AS pet_name, l.species, l.breed, l.status AS listing_status, u.email AS applicant_email
             FROM adoption_applications aa
             INNER JOIN adoption_listings l ON l.id = aa.listing_id
             INNER JOIN users u ON u.id = aa.applicant_id
             WHERE l.posted_by = :sid
             ORDER BY (aa.status = "pending") DESC, aa.created_at DESC'
        );
        $stmt->execute(['sid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function findForShelter(int $appId, int $shelterId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT aa.*, l.name AS pet_name, l.species, l.breed, l.posted_by, l.status AS listing_status, u.email AS applicant_email
             FROM adoption_applications aa
             INNER JOIN adoption_listings l ON l.id = aa.listing_id
             INNER JOIN users u ON u.id = aa.applicant_id
             WHERE aa.id = :id AND l.posted_by = :sid
             LIMIT 1'
        );
        $stmt->execute(['id' => $appId, 'sid' => $shelterId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    
    public function decide(int $appId, int $shelterId, string $decision): bool
    {
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT aa.*, l.name AS pet_name, l.posted_by, l.status AS listing_status
                 FROM adoption_applications aa
                 INNER JOIN adoption_listings l ON l.id = aa.listing_id
                 WHERE aa.id = :id AND l.posted_by = :sid
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $appId, 'sid' => $shelterId]);
            $app = $stmt->fetch();
            if (!$app || $app['status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            $msg = new Message($this->db);

            if ($decision === 'approve') {
                $this->db->prepare(
                    "UPDATE adoption_applications SET status = 'approved', reviewed_by = :by, reviewed_at = NOW() WHERE id = :id"
                )->execute(['by' => $shelterId, 'id' => $appId]);

                $this->db->prepare(
                    "UPDATE adoption_listings SET status = 'adopted' WHERE id = :lid"
                )->execute(['lid' => (int)$app['listing_id']]);

                
                $stmtOther = $this->db->prepare(
                    "SELECT id, applicant_id FROM adoption_applications
                     WHERE listing_id = :lid AND id <> :id AND status = 'pending'"
                );
                $stmtOther->execute(['lid' => (int)$app['listing_id'], 'id' => $appId]);
                $others = $stmtOther->fetchAll();

                if ($others) {
                    $this->db->prepare(
                        "UPDATE adoption_applications
                         SET status = 'rejected', reviewed_by = :by, reviewed_at = NOW()
                         WHERE listing_id = :lid AND id <> :id AND status = 'pending'"
                    )->execute(['by' => $shelterId, 'lid' => (int)$app['listing_id'], 'id' => $appId]);

                    foreach ($others as $other) {
                        $msg->sendSystem(
                            (int)$other['applicant_id'],
                            'Adoption Application Update',
                            "Thank you for applying to adopt {$app['pet_name']}. Another applicant has been selected and the pet is now adopted."
                        );
                    }
                }

                $msg->sendSystem(
                    (int)$app['applicant_id'],
                    'Adoption Application Approved!',
                    "Congratulations! Your application to adopt {$app['pet_name']} has been approved. Please check your messages to coordinate pickup."
                );
            } else {
                $this->db->prepare(
                    "UPDATE adoption_applications SET status = 'rejected', reviewed_by = :by, reviewed_at = NOW() WHERE id = :id"
                )->execute(['by' => $shelterId, 'id' => $appId]);

                $msg->sendSystem(
                    (int)$app['applicant_id'],
                    'Adoption Application Update',
                    "Your application to adopt {$app['pet_name']} was not approved at this time."
                );
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
