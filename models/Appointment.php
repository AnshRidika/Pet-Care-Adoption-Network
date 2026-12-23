<?php
declare(strict_types=1);

class Appointment extends Model
{
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, p.name AS pet_name, v.name AS vet_name, o.name AS owner_name, s.name AS service_name, s.price AS service_price
             FROM appointments a
             INNER JOIN pets p ON p.id = a.pet_id
             INNER JOIN users v ON v.id = a.vet_id
             INNER JOIN users o ON o.id = a.owner_id
             LEFT JOIN services s ON s.id = a.service_id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upcomingForOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, p.name AS pet_name, u.name AS vet_name, vp.clinic_name, s.name AS service_name, s.price AS service_price
             FROM appointments a
             INNER JOIN pets p ON p.id = a.pet_id
             INNER JOIN users u ON u.id = a.vet_id
             LEFT JOIN vet_profiles vp ON vp.user_id = u.id
             LEFT JOIN services s ON s.id = a.service_id
             WHERE a.owner_id = :uid
             ORDER BY (a.status = 'booked' AND a.appt_date >= CURDATE()) DESC, a.appt_date DESC, a.start_time DESC"
        );
        $stmt->execute(['uid' => $ownerId]);
        return $stmt->fetchAll();
    }

    public function forVet(int $vetId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $sql = 'SELECT a.*, p.name AS pet_name, p.species, o.name AS owner_name, o.phone AS owner_phone, s.name AS service_name, s.price AS service_price
                FROM appointments a
                INNER JOIN pets p ON p.id = a.pet_id
                INNER JOIN users o ON o.id = a.owner_id
                LEFT JOIN services s ON s.id = a.service_id
                WHERE a.vet_id = :vid';
        $params = ['vid' => $vetId];
        if ($dateFrom !== null) {
            $sql .= ' AND a.appt_date >= :df';
            $params['df'] = $dateFrom;
        }
        if ($dateTo !== null) {
            $sql .= ' AND a.appt_date <= :dt';
            $params['dt'] = $dateTo;
        }
        $sql .= ' ORDER BY a.appt_date ASC, a.start_time ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countForVetStats(int $vetId): array
    {
        $stmtToday = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE vet_id = :v AND appt_date = CURDATE() AND status = 'booked'");
        $stmtToday->execute(['v' => $vetId]);
        $stmtWeek = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE vet_id = :v AND appt_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY) AND status = 'booked'");
        $stmtWeek->execute(['v' => $vetId]);
        $stmtDone = $this->db->prepare("SELECT COUNT(*) FROM appointments WHERE vet_id = :v AND status = 'completed'");
        $stmtDone->execute(['v' => $vetId]);
        return [
            'today'     => (int)$stmtToday->fetchColumn(),
            'this_week' => (int)$stmtWeek->fetchColumn(),
            'completed' => (int)$stmtDone->fetchColumn(),
        ];
    }

    public function countUpcomingForOwner(int $ownerId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM appointments WHERE owner_id = :uid AND status = 'booked' AND appt_date >= CURDATE()"
        );
        $stmt->execute(['uid' => $ownerId]);
        return (int)$stmt->fetchColumn();
    }

    
    public function generateWeeklySlots(int $vetId, string $weekStart): array
    {
        $vpModel = new VetProfile($this->db);
        $vet = $vpModel->findByUserId($vetId);
        if ($vet === null || $vet['status'] !== 'active') {
            return [];
        }
        $accepting = (int)$vet['accepting_patients'] === 1;

        $schModel = new VetSchedule($this->db);
        $leaveModel = new VetLeave($this->db);

        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
        $stmtBooked = $this->db->prepare(
            "SELECT appt_date, start_time FROM appointments
             WHERE vet_id = :vid AND appt_date BETWEEN :ws AND :we AND status = 'booked'"
        );
        $stmtBooked->execute(['vid' => $vetId, 'ws' => $weekStart, 'we' => $weekEnd]);
        $bookedMap = [];
        foreach ($stmtBooked->fetchAll() as $b) {
            $bookedMap[$b['appt_date'] . ' ' . substr((string)$b['start_time'], 0, 5)] = true;
        }

        $today = date('Y-m-d');
        $nowTime = date('H:i');
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = date('Y-m-d', strtotime($weekStart . " +{$i} days"));
            $label = date('D j M', strtotime($date));
            $slots = [];

            if (!$accepting) {
                $days[] = ['date' => $date, 'label' => $label, 'off_reason' => 'Not Accepting', 'slots' => []];
                continue;
            }
            if ($leaveModel->isOnLeave($vetId, $date)) {
                $days[] = ['date' => $date, 'label' => $label, 'off_reason' => 'On Leave', 'slots' => []];
                continue;
            }

            $rules = $schModel->forVetAndDate($vetId, $date);
            if (!$rules) {
                $days[] = ['date' => $date, 'label' => $label, 'off_reason' => 'Day Off', 'slots' => []];
                continue;
            }

            foreach ($rules as $rule) {
                $step = max(15, (int)$rule['slot_minutes']) * 60;
                $startTs = strtotime($date . ' ' . $rule['start_time']);
                $endTs = strtotime($date . ' ' . $rule['end_time']);
                for ($ts = $startTs; $ts + $step <= $endTs; $ts += $step) {
                    $st = date('H:i', $ts);
                    $et = date('H:i', $ts + $step);
                    $key = $date . ' ' . $st;

                    if ($date < $today || ($date === $today && $st <= $nowTime)) {
                        $status = 'past';
                    } elseif (isset($bookedMap[$key])) {
                        $status = 'booked';
                    } else {
                        $status = 'available';
                    }
                    $slots[] = ['start' => $st, 'end' => $et, 'status' => $status];
                }
            }

            $days[] = ['date' => $date, 'label' => $label, 'off_reason' => null, 'slots' => $slots];
        }
        return $days;
    }

    
    public function book(
        int $ownerId,
        int $vetId,
        int $petId,
        int $serviceId,
        string $apptDate,
        string $startTime,
        string $endTime,
        string $reason
    ): int {
        $stNorm = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $etNorm = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        if ($apptDate < date('Y-m-d') || ($apptDate === date('Y-m-d') && substr($stNorm, 0, 5) <= date('H:i'))) {
            throw new RuntimeException('Cannot book an appointment in the past.');
        }

        $vp = (new VetProfile($this->db))->findByUserId($vetId);
        if ($vp === null || $vp['status'] !== 'active' || (int)$vp['accepting_patients'] !== 1) {
            throw new RuntimeException('This vet is currently not accepting new appointments.');
        }
        if ((new VetLeave($this->db))->isOnLeave($vetId, $apptDate)) {
            throw new RuntimeException('The vet is unavailable on the selected date.');
        }

        $this->db->beginTransaction();
        try {
            $stmtExist = $this->db->prepare(
                'SELECT id, status FROM appointments WHERE vet_id = :vid AND appt_date = :dt AND start_time = :st FOR UPDATE'
            );
            $stmtExist->execute(['vid' => $vetId, 'dt' => $apptDate, 'st' => $stNorm]);
            $existing = $stmtExist->fetch();

            if ($existing) {
                if ($existing['status'] !== 'cancelled') {
                    $this->db->rollBack();
                    throw new RuntimeException('That time slot has already been booked. Please pick another slot.');
                }
                $upd = $this->db->prepare(
                    "UPDATE appointments
                     SET owner_id = :oid, pet_id = :pid, service_id = :sid, end_time = :et, reason = :rsn, status = 'booked', created_at = NOW()
                     WHERE id = :id"
                );
                $upd->execute([
                    'oid' => $ownerId, 'pid' => $petId, 'sid' => $serviceId,
                    'et' => $etNorm, 'rsn' => $reason, 'id' => (int)$existing['id'],
                ]);
                $id = (int)$existing['id'];
            } else {
                $ins = $this->db->prepare(
                    "INSERT INTO appointments (owner_id, vet_id, pet_id, service_id, appt_date, start_time, end_time, reason, status)
                     VALUES (:oid, :vid, :pid, :sid, :dt, :st, :et, :rsn, 'booked')"
                );
                $ins->execute([
                    'oid' => $ownerId, 'vid' => $vetId, 'pid' => $petId, 'sid' => $serviceId,
                    'dt' => $apptDate, 'st' => $stNorm, 'et' => $etNorm, 'rsn' => $reason,
                ]);
                $id = (int)$this->db->lastInsertId();
            }

            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('That time slot has already been booked. Please pick another slot.');
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelByOwner(int $id, int $ownerId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT a.*, p.name AS pet_name, o.name AS owner_name
                 FROM appointments a
                 INNER JOIN pets p ON p.id = a.pet_id
                 INNER JOIN users o ON o.id = a.owner_id
                 WHERE a.id = :id AND a.owner_id = :oid AND a.status = 'booked' AND a.appt_date >= CURDATE()
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $id, 'oid' => $ownerId]);
            $appt = $stmt->fetch();
            if (!$appt) {
                $this->db->rollBack();
                return false;
            }
            $upd = $this->db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id");
            $upd->execute(['id' => $id]);

            $msg = new Message($this->db);
            $msg->sendSystem(
                (int)$appt['vet_id'],
                'Appointment Cancelled by Owner',
                "{$appt['owner_name']} cancelled the appointment for {$appt['pet_name']} on {$appt['appt_date']} at " . substr((string)$appt['start_time'], 0, 5) . '.'
            );
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatusByVet(int $id, int $vetId, string $status): bool
    {
        if (!in_array($status, ['completed', 'no_show', 'cancelled'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE appointments SET status = :status WHERE id = :id AND vet_id = :vid AND status = 'booked'"
        );
        $stmt->execute(['status' => $status, 'id' => $id, 'vid' => $vetId]);
        return $stmt->rowCount() > 0;
    }

    public function countLast7Days(): array
    {
        $stmt = $this->db->query(
            "SELECT DATE(created_at) AS day, COUNT(*) AS total
             FROM appointments
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        return $stmt->fetchAll();
    }
}
