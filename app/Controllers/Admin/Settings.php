<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Settings extends BaseController
{
    public function index(): string
    {
        $settings = service('settings');

        $tab = (string) $this->request->getGet('tab');

        if (! in_array($tab, ['prices', 'prizes', 'images', 'pay'], true)) {
            $tab = 'prices';
        }

        return view('admin/settings/index', [
            'title'  => 'Settings',
            'tab'    => $tab,
            'prices' => $settings->prices(),
            'prizes' => $settings->prizes(),
            'images' => $settings->images(),
            'pay'    => $settings->payForm(),
        ]);
    }

    public function addPrice(): ResponseInterface
    {
        $saved = service('settings')->addPrice(
            (string) $this->request->getPost('name'),
            (int) $this->request->getPost('amount')
        );

        if ($saved !== true) {
            return redirect()->to(site_url('admin/settings?tab=prices'))->with('errors', [is_string($saved) ? $saved : 'That price type could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=prices'))->with('ok', 'Price type added.');
    }

    public function updatePrice(int $id): ResponseInterface
    {
        $saved = service('settings')->updatePrice(
            $id,
            (string) $this->request->getPost('name'),
            (int) $this->request->getPost('amount')
        );

        if ($saved !== true) {
            return redirect()->to(site_url('admin/settings?tab=prices'))->with('errors', [is_string($saved) ? $saved : 'That price type could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=prices'))->with('ok', 'Price type updated.');
    }

    public function deletePrice(int $id): ResponseInterface
    {
        if (! service('settings')->deletePrice($id)) {
            return redirect()->to(site_url('admin/settings?tab=prices'))->with('errors', ['That price type is not in Settings.']);
        }

        return redirect()->to(site_url('admin/settings?tab=prices'))->with('ok', 'Price type removed.');
    }

    public function addPrize(): ResponseInterface
    {
        $file = $this->prizeFile(true);

        if (is_string($file) && ! str_starts_with($file, 'uploads/prizes/')) {
            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', [$file]);
        }

        $saved = service('settings')->addPrize(
            (int) $this->request->getPost('place'),
            (int) $this->request->getPost('amount'),
            (string) $this->request->getPost('description'),
            (string) $file
        );

        if ($saved !== true) {
            $this->dropPrizeFile((string) $file);

            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', [is_string($saved) ? $saved : 'That prize could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=prizes'))->with('ok', 'Prize added.');
    }

    public function updatePrize(int $id): ResponseInterface
    {
        $current = service('settings')->prize($id);

        if ($current === null) {
            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', ['That prize is not in Settings.']);
        }

        $file = $this->prizeFile(false);

        if (is_string($file) && $file !== '' && ! str_starts_with($file, 'uploads/prizes/')) {
            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', [$file]);
        }

        $saved = service('settings')->updatePrize(
            $id,
            (int) $this->request->getPost('place'),
            (int) $this->request->getPost('amount'),
            (string) $this->request->getPost('description'),
            (string) ($file ?? '')
        );

        if ($saved !== true) {
            $this->dropPrizeFile((string) ($file ?? ''));

            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', [is_string($saved) ? $saved : 'That prize could not be saved.']);
        }

        if (is_string($file) && $file !== '' && str_starts_with((string) $current['file'], 'uploads/prizes/')) {
            $this->dropPrizeFile((string) $current['file']);
        }

        return redirect()->to(site_url('admin/settings?tab=prizes'))->with('ok', 'Prize updated.');
    }

    public function deletePrize(int $id): ResponseInterface
    {
        $file = service('settings')->deletePrize($id);

        if ($file === false) {
            return redirect()->to(site_url('admin/settings?tab=prizes'))->with('errors', ['That prize is not in Settings.']);
        }

        $this->dropPrizeFile($file);

        return redirect()->to(site_url('admin/settings?tab=prizes'))->with('ok', 'Prize removed.');
    }

    public function addImage(): ResponseInterface
    {
        $file = $this->request->getFile('image');

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', ['Choose a picture to add.']);
        }

        if (! $file->isValid()) {
            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', ['That picture could not be uploaded. Use a JPG, PNG, or WEBP under 2 MB.']);
        }

        $rules = [
            'image' => 'uploaded[image]|max_size[image,2048]|ext_in[image,jpg,jpeg,png,webp]|mime_in[image,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', ['Use a JPG, PNG, or WEBP picture under 2 MB.']);
        }

        $name = $file->getRandomName();
        $file->move(service('settings')->slideDir(), $name);
        $saved = service('settings')->addImage('uploads/slides/' . $name, (string) $this->request->getPost('caption'));

        if ($saved !== true) {
            $path = service('settings')->slideDir() . DIRECTORY_SEPARATOR . $name;

            if (is_file($path)) {
                unlink($path);
            }

            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', [is_string($saved) ? $saved : 'That picture could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=images'))->with('ok', 'Picture added to the homepage.');
    }

    public function updateImage(int $id): ResponseInterface
    {
        $saved = service('settings')->updateImage($id, (string) $this->request->getPost('caption'));

        if ($saved !== true) {
            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', [is_string($saved) ? $saved : 'That picture could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=images'))->with('ok', 'Picture caption updated.');
    }

    public function deleteImage(int $id): ResponseInterface
    {
        $file = service('settings')->deleteImage($id);

        if ($file === false) {
            return redirect()->to(site_url('admin/settings?tab=images'))->with('errors', ['That picture is not in Settings.']);
        }

        if ($file !== '') {
            $path = FCPATH . $file;

            if (is_file($path)) {
                unlink($path);
            }
        }

        return redirect()->to(site_url('admin/settings?tab=images'))->with('ok', 'Picture removed from the homepage.');
    }

    public function savePay(): ResponseInterface
    {
        $saved = service('settings')->savePay(
            (string) $this->request->getPost('telebirr'),
            (string) $this->request->getPost('cbe'),
            (string) $this->request->getPost('boa'),
            (string) $this->request->getPost('telegram'),
            (string) $this->request->getPost('whatsapp'),
            (string) $this->request->getPost('imo'),
            (string) $this->request->getPost('awash')
        );

        if ($saved !== true) {
            return redirect()->to(site_url('admin/settings?tab=pay'))->with('errors', [is_string($saved) ? $saved : 'Those payment numbers could not be saved.']);
        }

        return redirect()->to(site_url('admin/settings?tab=pay'))->with('ok', 'Payment numbers saved.');
    }

    /**
     * @return string|null A stored path, an error message, or null when no new picture was chosen.
     */
    private function prizeFile(bool $required): string|null
    {
        $upload = $this->request->getFile('image');

        if ($upload === null || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return $required ? 'Choose a picture for this prize.' : null;
        }

        if (! $upload->isValid()) {
            return 'That picture could not be uploaded. Use a JPG, PNG, or WEBP under 2 MB.';
        }

        $rules = [
            'image' => 'uploaded[image]|max_size[image,2048]|ext_in[image,jpg,jpeg,png,webp]|mime_in[image,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return 'Use a JPG, PNG, or WEBP picture under 2 MB.';
        }

        $name = $upload->getRandomName();
        $upload->move(service('settings')->prizeDir(), $name);

        return 'uploads/prizes/' . $name;
    }

    private function dropPrizeFile(string $file): void
    {
        if (preg_match('#\Auploads/prizes/[A-Za-z0-9._-]+\z#', $file) !== 1) {
            return;
        }

        $path = FCPATH . $file;

        if (is_file($path)) {
            unlink($path);
        }
    }
}
