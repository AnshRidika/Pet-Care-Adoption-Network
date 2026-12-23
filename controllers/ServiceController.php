<?php
declare(strict_types=1);

class ServiceController extends Controller
{
    public function index(): void
    {
        $vetId = $this->currentUserId();
        $srvModel = new Service($this->db);
        $errors = [];
        $old = ['name' => '', 'price' => '', 'duration_min' => '30'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'         => trim((string)($_POST['name'] ?? '')),
                'price'        => trim((string)($_POST['price'] ?? '')),
                'duration_min' => trim((string)($_POST['duration_min'] ?? '30')),
            ];
            $v = (new Validator())
                ->required('name', $old['name'], 'Service Name')
                ->maxLen('name', $old['name'], 100, 'Service Name')
                ->required('price', $old['price'], 'Price')
                ->numeric('price', $old['price'], 'Price')
                ->minValue('price', $old['price'], 0.0, 'Price')
                ->in('duration_min', $old['duration_min'], ['15', '30', '45', '60'], 'Duration');

            if ($old['name'] !== '' && $srvModel->existsForVet($vetId, $old['name'])) {
                $v->addError('name', 'You already offer a service with this name.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $srvModel->create($vetId, $old['name'], (float)$old['price'], (int)$old['duration_min']);
                $this->logActivity('service_add', "Vet added service: {$old['name']} (৳{$old['price']})");
                flash_set('success', "Service \"{$old['name']}\" added with upfront fee ৳{$old['price']}.");
                $this->redirect('vet-services');
            }
        }

        $this->render('vet/vet-services', [
            'services' => $srvModel->forVet($vetId),
            'errors'   => $errors,
            'old'      => $old,
        ]);
    }

    public function edit(): void
    {
        $vetId = $this->currentUserId();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $srvModel = new Service($this->db);
        $service = $id > 0 ? $srvModel->findOwned($id, $vetId) : null;
        if ($service === null) {
            $this->abort(404);
        }

        $errors = [];
        $old = ['price' => (string)$service['price']];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['price'] = trim((string)($_POST['price'] ?? ''));
            $v = (new Validator())
                ->required('price', $old['price'], 'New Price')
                ->numeric('price', $old['price'], 'New Price')
                ->minValue('price', $old['price'], 0.0, 'New Price');

            if (is_numeric($old['price']) && (float)$old['price'] === (float)$service['price']) {
                $v->addError('price', 'New price must be different from the current price.');
            }

            if (!$v->passes()) {
                $errors = $v->errors();
            } else {
                $srvModel->updatePriceOwned($id, $vetId, (float)$old['price']);
                $this->logActivity('service_edit_price', "Updated service #{$id} price to ৳{$old['price']}");
                flash_set('success', "Updated {$service['name']} price to ৳{$old['price']}.");
                $this->redirect('vet-services');
            }
        }

        $this->render('vet/vet-editprice', ['service' => $service, 'errors' => $errors, 'old' => $old]);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405);
        }
        $vetId = $this->currentUserId();
        $id = (int)($_POST['id'] ?? 0);
        $srvModel = new Service($this->db);
        if ($srvModel->findOwned($id, $vetId) === null) {
            $this->abort(404);
        }
        $srvModel->deleteOwned($id, $vetId);
        $this->logActivity('service_delete', "Deleted service #{$id}");
        flash_set('success', 'Service removed.');
        $this->redirect('vet-services');
    }
}
