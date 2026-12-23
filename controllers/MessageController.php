<?php
declare(strict_types=1);

class MessageController extends Controller
{
    public function ownerMessages(): void
    {
        $uid = $this->currentUserId();
        $msgModel = new Message($this->db);
        $userModel = new User($this->db);
        $errors = [];
        $old = ['receiver_id' => '', 'subject' => '', 'body' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'receiver_id' => trim((string)($_POST['receiver_id'] ?? '')),
                'subject'     => trim((string)($_POST['subject'] ?? '')),
                'body'        => trim((string)($_POST['body'] ?? '')),
            ];
            $v = (new Validator())
                ->required('receiver_id', $old['receiver_id'], 'Recipient')
                ->required('body', $old['body'], 'Message')
                ->minLen('body', $old['body'], 10, 'Message')
                ->maxLen('body', $old['body'], 2000, 'Message');

            $rcvId = (int)$old['receiver_id'];
            $rcv = $rcvId > 0 ? $userModel->find($rcvId) : null;
            if ($rcv === null || $rcv['status'] !== 'active') {
                $v->addError('receiver_id', 'Please choose a valid active recipient.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $msgModel->send($uid, $rcvId, $old['subject'], $old['body']);
                $this->logActivity('message_send', "Owner sent message to user #{$rcvId}");
                flash_set('success', "Message sent to {$rcv['name']}.");
                $this->redirect('owner-messages');
            }
        }

        $inbox = $msgModel->inboxForUser($uid);
        $msgModel->markAllRead($uid);

        $this->render('owner/owner-messages', [
            'inbox'      => $inbox,
            'sent'       => $msgModel->sentByUser($uid),
            'providers'  => $userModel->listByRoles(['vet', 'shelter']),
            'errors'     => $errors,
            'old'        => $old,
        ]);
    }

    public function vetMessages(): void
    {
        $uid = $this->currentUserId();
        $msgModel = new Message($this->db);
        $userModel = new User($this->db);
        $errors = [];
        $old = ['receiver_id' => '', 'subject' => '', 'body' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'receiver_id' => trim((string)($_POST['receiver_id'] ?? '')),
                'subject'     => trim((string)($_POST['subject'] ?? '')),
                'body'        => trim((string)($_POST['body'] ?? '')),
            ];
            $v = (new Validator())
                ->required('receiver_id', $old['receiver_id'], 'Recipient')
                ->required('subject', $old['subject'], 'Subject')
                ->minLen('subject', $old['subject'], 3, 'Subject')
                ->required('body', $old['body'], 'Message')
                ->minLen('body', $old['body'], 10, 'Message')
                ->maxLen('body', $old['body'], 2000, 'Message');

            $rcvId = (int)$old['receiver_id'];
            $rcv = $rcvId > 0 ? $userModel->find($rcvId) : null;
            if ($rcv === null || $rcv['status'] !== 'active') {
                $v->addError('receiver_id', 'Please choose a valid recipient.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $msgModel->send($uid, $rcvId, $old['subject'], $old['body']);
                $this->logActivity('message_send', "Vet sent message to user #{$rcvId}");
                flash_set('success', "Message sent to {$rcv['name']}.");
                $this->redirect('vet-messages');
            }
        }

        $inbox = $msgModel->inboxForUser($uid);
        $msgModel->markAllRead($uid);

        $this->render('vet/vet-messages', [
            'inbox'    => $inbox,
            'sent'     => $msgModel->sentByUser($uid),
            'contacts' => $userModel->listByRoles(['owner', 'shelter']),
            'errors'   => $errors,
            'old'      => $old,
        ]);
    }
}
