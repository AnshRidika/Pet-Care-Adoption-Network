<?php
declare(strict_types=1);

class Donation extends Model
{
    public function create(array $data): array
    {
        $txRef = 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $isAnon = !empty($data['is_anonymous']) ? 1 : 0;
        $donorName = $isAnon ? 'Anonymous' : trim((string)($data['donor_name'] ?? 'Supporter'));

        $stmt = $this->db->prepare(
            "INSERT INTO donations (shelter_id, donor_id, donor_name, donor_email, is_anonymous, amount, transaction_ref, status)
             VALUES (:sid, :did, :dn, :de, :anon, :amt, :ref, 'success')"
        );
        $stmt->execute([
            'sid'  => $data['shelter_id'],
            'did'  => $data['donor_id'] ?? null,
            'dn'   => $donorName,
            'de'   => $data['donor_email'],
            'anon' => $isAnon,
            'amt'  => $data['amount'],
            'ref'  => $txRef,
        ]);
        return ['id' => (int)$this->db->lastInsertId(), 'transaction_ref' => $txRef];
    }

    public function forShelter(int $shelterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM donations WHERE shelter_id = :sid ORDER BY created_at DESC LIMIT 50'
        );
        $stmt->execute(['sid' => $shelterId]);
        return $stmt->fetchAll();
    }

    public function totalForShelter(int $shelterId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM donations WHERE shelter_id = :sid AND status = 'success'"
        );
        $stmt->execute(['sid' => $shelterId]);
        return (float)$stmt->fetchColumn();
    }

    public function totalAll(): float
    {
        return (float)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'success'")->fetchColumn();
    }
}
