<?php
declare(strict_types=1);

class FileController extends Controller
{
    /**
     * Authenticated streaming of private files in storage/private/.
     * Supports ?page=file&type=license|certificate|prescription&id=<record_or_user_id>
     */
    public function download(): void
    {
        $type = trim((string)($_GET['type'] ?? ''));
        $id = (int)($_GET['id'] ?? 0);
        $uid = $this->currentUserId();
        $role = (string)Auth::role();

        if ($id <= 0 || !in_array($type, ['license', 'certificate', 'prescription'], true)) {
            $this->abort(404);
        }

        $relativePath = null;
        $allowed = false;

        if ($type === 'license') {
            $vp = (new VetProfile($this->db))->findByUserId($id);
            if ($vp === null || empty($vp['license_file'])) {
                $this->abort(404);
            }
            $relativePath = (string)$vp['license_file'];
            $allowed = ($role === 'manager') || ($role === 'vet' && $uid === $id);
        } elseif ($type === 'certificate') {
            $sp = (new ShelterProfile($this->db))->findByUserId($id);
            if ($sp === null || empty($sp['certificate_file'])) {
                $this->abort(404);
            }
            $relativePath = (string)$sp['certificate_file'];
            $allowed = ($role === 'manager') || ($role === 'shelter' && $uid === $id);
        } else { // prescription
            $mr = (new MedicalRecord($this->db))->find($id);
            if ($mr === null || empty($mr['file'])) {
                $this->abort(404);
            }
            $relativePath = (string)$mr['file'];
            $allowed = ($role === 'owner' && (int)$mr['owner_id'] === $uid)
                || ($role === 'vet' && (int)$mr['vet_id'] === $uid);
        }

        if (!$allowed) {
            $this->abort(403);
        }

        if (str_contains($relativePath, '..') || str_contains($relativePath, '\\')) {
            $this->abort(400);
        }

        $fullPath = STORAGE_ROOT . '/private/' . ltrim($relativePath, '/');
        if (!is_file($fullPath)) {
            $this->abort(404);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($fullPath) ?: 'application/octet-stream';
        $safeName = basename($fullPath);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($fullPath));
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('Cache-Control: private, max-age=0, no-store');
        readfile($fullPath);
        exit;
    }
}
