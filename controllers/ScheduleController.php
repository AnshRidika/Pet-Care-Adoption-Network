<?php
declare(strict_types=1);

class ScheduleController extends Controller
{
    public function index(): void
    {
        $vetId = $this->currentUserId();
        $vpModel = new VetProfile($this->db);
        $schModel = new VetSchedule($this->db);
        $leaveModel = new VetLeave($this->db);
        $errors = [];
        $old = [
            'effective_from' => date('Y-m-d', strtotime('+1 day')),
            'effective_to'   => date('Y-m-d', strtotime('+7 days')),
            'start_time'     => '09:00',
            'end_time'       => '17:00',
            'slot_minutes'   => '30',
            'days'           => ['0', '1', '2', '3', '4'],
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $daysIn = is_array($_POST['days'] ?? null) ? array_map('strval', $_POST['days']) : [];
            $validDays = array_values(array_intersect($daysIn, ['0', '1', '2', '3', '4', '5', '6']));

            $old = [
                'effective_from' => trim((string)($_POST['effective_from'] ?? '')),
                'effective_to'   => trim((string)($_POST['effective_to'] ?? '')),
                'start_time'     => trim((string)($_POST['start_time'] ?? '')),
                'end_time'       => trim((string)($_POST['end_time'] ?? '')),
                'slot_minutes'   => trim((string)($_POST['slot_minutes'] ?? '30')),
                'days'           => $validDays,
            ];

            $tomorrow = date('Y-m-d', strtotime('+1 day'));
            $maxEnd = date('Y-m-t', strtotime('first day of next month'));

            $v = (new Validator())
                ->required('effective_from', $old['effective_from'], 'Start Date')
                ->date('effective_from', $old['effective_from'], 'Start Date')
                ->dateAfterOrEqual('effective_from', $old['effective_from'], $tomorrow, 'Start Date', 'Schedule must start from tomorrow onwards.')
                ->required('effective_to', $old['effective_to'], 'End Date')
                ->date('effective_to', $old['effective_to'], 'End Date')
                ->dateBeforeOrEqual('effective_to', $old['effective_to'], $maxEnd, 'End Date', 'End date cannot exceed the end of next month.')
                ->required('start_time', $old['start_time'], 'Start Time')
                ->timeRange('start_time', $old['start_time'], '09:00', '17:00', 'Start Time')
                ->required('end_time', $old['end_time'], 'End Time')
                ->timeRange('end_time', $old['end_time'], '09:00', '17:00', 'End Time')
                ->in('slot_minutes', $old['slot_minutes'], ['15', '30', '45', '60'], 'Slot Duration');

            if ($old['effective_from'] !== '' && $old['effective_to'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['effective_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['effective_to'])) {
                $diff = (strtotime($old['effective_to']) - strtotime($old['effective_from'])) / 86400;
                if ($diff < 0) {
                    $v->addError('effective_to', 'End date cannot be before start date.');
                } elseif ($diff > 6) {
                    $v->addError('effective_to', 'Weekly schedule span cannot exceed 7 days.');
                }
            }
            if ($old['start_time'] !== '' && $old['end_time'] !== '' && $old['start_time'] >= $old['end_time']) {
                $v->addError('end_time', 'End time must be after start time.');
            }
            if (count($validDays) === 0) {
                $v->addError('days', 'Please select at least one working day.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $schModel->saveWeekly(
                    $vetId,
                    $validDays,
                    $old['start_time'] . ':00',
                    $old['end_time'] . ':00',
                    $old['effective_from'],
                    $old['effective_to'],
                    (int)$old['slot_minutes']
                );
                $this->logActivity('schedule_save', "Updated weekly schedule {$old['effective_from']} to {$old['effective_to']}");
                flash_set('success', 'Weekly schedule saved! Available slots are now visible to pet owners.');
                $this->redirect('vet-calendar');
            }
        }

        $this->render('vet/vet-calendar', [
            'profile'      => $vpModel->findByUserId($vetId),
            'schedules'    => $schModel->forVet($vetId),
            'leaves'       => $leaveModel->forVet($vetId),
            'appointments' => (new Appointment($this->db))->forVet($vetId, date('Y-m-d')),
            'errors'       => $errors,
            'old'          => $old,
        ]);
    }

    public function toggleAccepting(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $accepting = !empty($_POST['accepting_patients']);
        (new VetProfile($this->db))->setAccepting($this->currentUserId(), $accepting);
        $this->logActivity('vet_accepting_toggle', $accepting ? 'Accepting new patients' : 'Paused new patients');
        flash_set('success', $accepting ? 'You are now accepting new patients.' : 'New patient bookings are paused.');
        $this->redirect('vet-calendar');
    }

    public function declareEmergency(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $leaveDate = trim((string)($_POST['leave_date'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? 'Emergency clinic closure'));

        $v = (new Validator())
            ->required('leave_date', $leaveDate, 'Emergency Date')
            ->date('leave_date', $leaveDate, 'Emergency Date')
            ->dateAfterOrEqual('leave_date', $leaveDate, date('Y-m-d'), 'Emergency Date', 'Emergency leave date cannot be in the past.')
            ->required('reason', $reason, 'Reason')
            ->minLen('reason', $reason, 5, 'Reason');

        if (!$v->passes()) {
            flash_set('error', implode(' ', $v->errors()));
            $this->redirect('vet-calendar');
        }

        $cancelled = (new VetLeave($this->db))->declareEmergency(
            $this->currentUserId(),
            $leaveDate,
            $reason,
            (string)(Auth::user()['name'] ?? 'Your vet')
        );
        $this->logActivity('vet_emergency', "Emergency leave on {$leaveDate}; cancelled {$cancelled} appointment(s)");
        flash_set('info', "Emergency leave recorded for {$leaveDate}. {$cancelled} booked appointment(s) cancelled and affected owners notified.");
        $this->redirect('vet-calendar');
    }
}
