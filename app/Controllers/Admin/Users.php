<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Users extends BaseController
{
    public function index(): string
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);
        $users = service('office')->users();

        if ($q !== '') {
            $users = array_values(array_filter(
                $users,
                static function (array $user) use ($q): bool {
                    $haystack = mb_strtolower(implode(' ', [
                        $user['name'], $user['email'], $user['phone'], $user['city'], $user['role'],
                    ]));

                    return mb_stripos($haystack, mb_strtolower($q)) !== false;
                }
            ));
        }

        return view('admin/users/index', [
            'title'  => 'Users',
            'q'      => $q,
            'users'  => $users,
            'ok'     => session('ok'),
            'errors' => session('errors') ?? [],
        ]);
    }

    public function create(): string
    {
        return view('admin/users/form', [
            'title'  => 'New user',
            'user'   => null,
            'errors' => session('errors') ?? [],
        ]);
    }

    public function save(): ResponseInterface
    {
        return $this->persist(null);
    }

    public function edit(int $id): string|ResponseInterface
    {
        $user = service('office')->user($id);

        if ($user === null) {
            return redirect()->to(site_url('admin/users'))->with('errors', ['That person is not on the desk.']);
        }

        return view('admin/users/form', [
            'title'  => $user['name'],
            'user'   => $user,
            'errors' => session('errors') ?? [],
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        if (service('office')->user($id) === null) {
            return redirect()->to(site_url('admin/users'))->with('errors', ['That person is not on the desk.']);
        }

        return $this->persist($id);
    }

    public function delete(int $id): ResponseInterface
    {
        if ((int) session('admin_id') === $id) {
            return redirect()->back()->with('errors', ['You cannot remove the account you are using.']);
        }

        if (! service('office')->deleteUser($id)) {
            return redirect()->back()->with('errors', ['Keep at least one active desk admin.']);
        }

        return redirect()->to(site_url('admin/users'))->with('ok', 'User removed. Their tickets are back in the available pile.');
    }

    private function persist(?int $id): ResponseInterface
    {
        $rules = [
            'name'   => 'required|min_length[2]|max_length[80]',
            'phone'  => 'required|min_length[7]|max_length[20]',
            'email'  => 'required|valid_email|max_length[120]',
            'city'   => 'required|min_length[2]|max_length[60]',
            'role'   => 'required|in_list[admin,player]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if ($id === null) {
            $rules['password'] = 'required|min_length[6]|max_length[80]';
        } else {
            $rules['password'] = 'permit_empty|min_length[6]|max_length[80]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = mb_strtolower(trim((string) $this->request->getPost('email')));

        if (service('office')->emailTaken($email, $id)) {
            return redirect()->back()->withInput()->with('errors', ['That email is already on the desk.']);
        }

        service('office')->saveUser([
            'name'     => trim((string) $this->request->getPost('name')),
            'phone'    => trim((string) $this->request->getPost('phone')),
            'email'    => $email,
            'city'     => trim((string) $this->request->getPost('city')),
            'role'     => (string) $this->request->getPost('role'),
            'status'   => (string) $this->request->getPost('status'),
            'password' => (string) $this->request->getPost('password'),
        ], $id);

        return redirect()->to(site_url('admin/users'))->with('ok', $id === null ? 'User added.' : 'User updated.');
    }
}
