<?php
declare(strict_types=1);

class ReviewController extends Controller
{
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }

        $ownerId = $this->currentUserId();
        $targetId = (int)($_POST['target_id'] ?? 0);
        $rating = trim((string)($_POST['rating'] ?? ''));
        $comment = trim((string)($_POST['comment'] ?? ''));

        $v = (new Validator())
            ->required('target_id', (string)$targetId, 'Provider / Shelter')
            ->required('rating', $rating, 'Rating')
            ->in('rating', $rating, ['1', '2', '3', '4', '5'], 'Rating')
            ->required('comment', $comment, 'Review')
            ->minLen('comment', $comment, 10, 'Review')
            ->maxLen('comment', $comment, 1000, 'Review');

        $revModel = new Review($this->db);
        if ($targetId <= 0 || !$revModel->canReview($ownerId, $targetId)) {
            $v->addError('target_id', 'You can only review a vet after a completed appointment, or a shelter after applying/donating.');
        } elseif ($revModel->hasReviewed($ownerId, $targetId)) {
            $v->addError('target_id', 'You have already submitted a review for this provider/shelter.');
        }

        if (!$v->passes()) {
            flash_set('error', implode(' ', $v->errors()));
            $this->redirect('owner-messages');
        }

        $revModel->create($ownerId, $targetId, (int)$rating, $comment);
        $this->logActivity('review_add', "Owner reviewed user #{$targetId} ({$rating} stars)");
        flash_set('success', 'Thank you! Your review has been published.');
        $this->redirect('owner-messages');
    }
}
