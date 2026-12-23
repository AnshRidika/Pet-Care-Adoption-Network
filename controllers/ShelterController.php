<?php
declare(strict_types=1);

class ShelterController extends Controller
{
    public function dashboard(): void
    {
        $sid = $this->currentUserId();
        $listModel = new AdoptionListing($this->db);

        $this->render('shelter/shelter-dashboard', [
            'profile'  => (new ShelterProfile($this->db))->findByUserId($sid),
            'animals'  => $listModel->availableForShelter($sid),
            'outcomes' => $listModel->shelterOutcomeStats($sid),
        ]);
    }

    public function success(): void
    {
        $sid = $this->currentUserId();
        $spModel = new ShelterProfile($this->db);
        $storyModel = new SuccessStory($this->db);
        $msgModel = new Message($this->db);
        $userModel = new User($this->db);
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formType = trim((string)($_POST['form_type'] ?? ''));

            if ($formType === 'bio') {
                $bio = trim((string)($_POST['bio'] ?? ''));
                $v = (new Validator())->required('bio', $bio, 'Shelter Bio')->maxLen('bio', $bio, 1000, 'Shelter Bio');
                if (!$v->passes()) {
                    $errors = $v->errors();
                } else {
                    $spModel->updateBio($sid, $bio);
                    $this->logActivity('shelter_bio_update', 'Updated shelter public bio');
                    flash_set('success', 'Public shelter bio updated.');
                    $this->redirect('shelter-success');
                }
            } elseif ($formType === 'story') {
                $petName = trim((string)($_POST['pet_name'] ?? ''));
                $breed = trim((string)($_POST['breed'] ?? ''));
                $adopter = trim((string)($_POST['adopter_name'] ?? ''));
                $adoptedOn = trim((string)($_POST['adopted_on'] ?? ''));
                $quote = trim((string)($_POST['quote'] ?? ''));

                $v = (new Validator())
                    ->required('pet_name', $petName, 'Pet Name')
                    ->required('breed', $breed, 'Breed')
                    ->required('adopter_name', $adopter, 'Adopter Name')
                    ->required('adopted_on', $adoptedOn, 'Adoption Date')
                    ->date('adopted_on', $adoptedOn, 'Adoption Date')
                    ->required('quote', $quote, 'Story Quote')
                    ->file('photo', $_FILES, true, false, MAX_IMAGE_BYTES);

                if (!$v->passes()) {
                    $errors = $v->errors();
                } else {
                    $photo = Upload::store($_FILES['photo'], 'stories', false, false);
                    $storyModel->create([
                        'shelter_id'   => $sid,
                        'pet_name'     => $petName,
                        'breed'        => $breed,
                        'adopter_name' => $adopter,
                        'adopted_on'   => $adoptedOn,
                        'quote'        => $quote,
                        'photo'        => $photo,
                    ]);
                    $this->logActivity('story_add', "Published success story for {$petName}");
                    flash_set('success', "Success story for {$petName} published!");
                    $this->redirect('shelter-success');
                }
            } elseif ($formType === 'message') {
                $rcvId = (int)($_POST['receiver_id'] ?? 0);
                $subject = trim((string)($_POST['subject'] ?? 'Shelter Message'));
                $body = trim((string)($_POST['body'] ?? ''));

                $v = (new Validator())
                    ->required('receiver_id', (string)$rcvId, 'Recipient')
                    ->required('body', $body, 'Message')
                    ->minLen('body', $body, 10, 'Message');

                $rcv = $rcvId > 0 ? $userModel->find($rcvId) : null;
                if ($rcv === null || $rcv['status'] !== 'active') {
                    $v->addError('receiver_id', 'Please choose a valid recipient.');
                }

                if (!$v->passes()) {
                    $errors = $v->errors();
                } else {
                    $msgModel->send($sid, $rcvId, $subject, $body);
                    $this->logActivity('message_send', "Shelter messaged user #{$rcvId}");
                    flash_set('success', "Message sent to {$rcv['name']}.");
                    $this->redirect('shelter-success');
                }
            }
        }

        $inbox = $msgModel->inboxForUser($sid);
        $msgModel->markAllRead($sid);

        $this->render('shelter/shelter-success', [
            'profile'  => $spModel->findByUserId($sid),
            'stories'  => $storyModel->forShelter($sid),
            'inbox'    => $inbox,
            'contacts' => $userModel->listByRoles(['owner', 'vet']),
            'errors'   => $errors,
        ]);
    }
}
