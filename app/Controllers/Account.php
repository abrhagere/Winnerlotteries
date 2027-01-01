<?php

namespace App\Controllers;

use App\Services\Customers;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class Account extends BaseController
{
    public function register(): string|ResponseInterface
    {
        if ($this->customer() !== null) {
            return redirect()->to(site_url('account/tickets'));
        }

        return view('account/register', [
            'title'       => 'Register',
            'description' => 'Register with your phone number to see and book a Winner Lottery ticket.',
            'errors'      => session('errors') ?? [],
        ]);
    }

    public function sendRegister(): ResponseInterface
    {
        $name  = trim((string) $this->request->getPost('name'));
        $phone = Customers::canonical((string) $this->request->getPost('phone'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return redirect()->back()->withInput()->with('errors', ['Enter your name.']);
        }

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', ['Enter an Ethiopian mobile number, such as 0911000000.']);
        }

        $existing = service('customers')->findByPhone($phone);

        if ($existing !== null) {
            return $this->sendCode(
                $phone,
                'signin',
                (string) $existing['name'],
                'This number is already registered. Enter the code to sign in. You do not register again.'
            );
        }

        return $this->sendCode($phone, 'register', $name);
    }

    public function login(): string|ResponseInterface
    {
        if ($this->customer() !== null) {
            return redirect()->to($this->afterSignIn());
        }

        $next = (string) session('customer_next');

        if (str_starts_with($next, 'numbers')) {
            $prompt = 'Sign in with the phone you registered to see this ticket and book it. You only register once.';
        } elseif ($next !== '') {
            $prompt = 'Sign in with the phone you registered. You do not register again.';
        } else {
            $prompt = 'Enter the phone you registered. A code arrives by SMS. You only register once.';
        }

        return view('account/login', [
            'title'       => 'Sign in',
            'description' => 'Sign in with a code sent to your phone to see and book a ticket.',
            'errors'      => session('errors') ?? [],
            'prompt'      => $prompt,
        ]);
    }

    public function sendLogin(): ResponseInterface
    {
        $phone    = Customers::canonical((string) $this->request->getPost('phone'));
        $customer = $phone === null ? null : service('customers')->findByPhone($phone);

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', ['Enter an Ethiopian mobile number, such as 0911000000.']);
        }

        if ($customer === null) {
            return redirect()->back()->withInput()->with('errors', ['That number is not registered. Register first.']);
        }

        return $this->sendCode($phone, 'signin', (string) $customer['name']);
    }

    public function verify(): string|ResponseInterface
    {
        $phone = Customers::canonical((string) session('otp_phone'));

        if ($phone === null || ! in_array(session('otp_purpose'), ['register', 'signin'], true)) {
            return redirect()->to(site_url('account/login'));
        }

        return view('account/verify', [
            'title'       => 'Enter the code',
            'description' => 'Enter the Winner Lottery code sent to your phone.',
            'errors'      => session('errors') ?? [],
            'phone'       => Customers::local($phone),
            'purpose'     => (string) session('otp_purpose'),
        ]);
    }

    public function confirm(): ResponseInterface
    {
        $phone   = Customers::canonical((string) session('otp_phone'));
        $purpose = (string) session('otp_purpose');
        $code    = preg_replace('/\D/', '', (string) $this->request->getPost('code')) ?? '';

        if ($phone === null || ! in_array($purpose, ['register', 'signin'], true)) {
            return redirect()->to(site_url('account/login'));
        }

        if (! preg_match('/\A\d{6}\z/', $code)) {
            return redirect()->back()->with('errors', ['Enter the 6-digit code from the SMS.']);
        }

        $checked = service('customers')->consume($phone, $purpose, $code);

        if (is_string($checked)) {
            return redirect()->back()->with('errors', [$checked]);
        }

        if ($purpose === 'register') {
            $id = service('customers')->create((string) $checked['name'], $phone);
        } else {
            $existing = service('customers')->findByPhone($phone);
            $id       = $existing === null ? 0 : (int) $existing['id'];
        }

        $customer = $id > 0 ? service('customers')->find($id) : null;

        if ($customer === null) {
            return redirect()->to(site_url('account/login'))->with('errors', ['That account could not be opened. Try again.']);
        }

        session()->remove(['otp_phone', 'otp_purpose']);
        session()->regenerate(true);
        session()->set('customer_id', (int) $customer['id']);
        session()->set('customer_name', (string) $customer['name']);
        session()->set('customer_phone', (string) $customer['phone']);

        return redirect()->to($this->afterSignIn());
    }

    public function resend(): ResponseInterface
    {
        $phone   = Customers::canonical((string) session('otp_phone'));
        $purpose = (string) session('otp_purpose');

        if ($phone === null || ! in_array($purpose, ['register', 'signin'], true)) {
            return redirect()->to(site_url('account/login'));
        }

        $customer = service('customers')->findByPhone($phone);
        $name     = $purpose === 'register'
            ? trim((string) session('otp_name'))
            : (string) ($customer['name'] ?? '');

        if ($purpose === 'signin' && $customer === null) {
            return redirect()->to(site_url('account/register'));
        }

        if ($name === '') {
            $name = 'Customer';
        }

        return $this->sendCode($phone, $purpose, $name);
    }

    public function profile(): string
    {
        return view('account/profile', [
            'title'       => 'Profile',
            'description' => 'Update your Winner Lottery profile.',
            'customer'    => $this->customer(),
            'errors'      => session('errors') ?? [],
            'saved'       => session('ok'),
        ]);
    }

    public function saveProfile(): ResponseInterface
    {
        $customer = $this->customer();
        $name     = trim((string) $this->request->getPost('name'));
        $city     = trim((string) $this->request->getPost('city'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return redirect()->back()->withInput()->with('errors', ['Enter your name.']);
        }

        if (mb_strlen($city) > 60) {
            return redirect()->back()->withInput()->with('errors', ['City is too long.']);
        }

        $photo = $this->storePhoto($this->request->getFile('photo'));

        if (is_string($photo)) {
            return redirect()->back()->withInput()->with('errors', [$photo]);
        }

        $input = [
            'name' => $name,
            'city' => $city,
        ];

        if (is_array($photo)) {
            $input['photo'] = $photo['name'];
        }

        if (! service('customers')->update((int) $customer['id'], $input)) {
            if (is_array($photo)) {
                $path = service('customers')->photoPath($photo['name']);

                if ($path !== null) {
                    unlink($path);
                }
            }

            return redirect()->back()->withInput()->with('errors', ['That profile could not be saved.']);
        }

        if (is_array($photo) && ! empty($customer['photo'])) {
            $previous = service('customers')->photoPath((string) $customer['photo']);

            if ($previous !== null) {
                unlink($previous);
            }
        }

        session()->set('customer_name', $name);

        return redirect()->to(site_url('account/profile'))->with('ok', 'Profile saved.');
    }

    public function photo(): ResponseInterface
    {
        $customer = $this->customer();
        $path     = $customer === null ? null : service('customers')->photoPath((string) ($customer['photo'] ?? ''));

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            default       => '',
        };

        if ($mime === '') {
            throw PageNotFoundException::forPageNotFound();
        }

        $bytes = file_get_contents($path);

        if ($bytes === false) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody($bytes);
    }

    public function tickets(): string
    {
        $phone    = (string) session('customer_phone');
        $customer = $this->customer();
        $tickets  = [];

        if ($phone !== '') {
            $tickets = service('numberShop')->forBuyer((int) ($customer['id'] ?? 0), $phone);
        }

        return view('account/tickets', [
            'title'       => 'My tickets',
            'description' => 'Tickets booked with your phone number.',
            'customer'    => $customer,
            'phone'       => $phone !== '' ? Customers::local($phone) : '',
            'tickets'     => $tickets,
            'errors'      => session('errors') ?? [],
        ]);
    }

    public function findTickets(): ResponseInterface
    {
        $phone = Customers::canonical((string) $this->request->getPost('phone'));

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', ['Enter an Ethiopian mobile number, such as 0911000000.']);
        }

        $customer = service('customers')->findByPhone($phone);
        session()->set('customer_phone', $phone);
        session()->set('customer_name', (string) ($customer['name'] ?? ''));
        session()->set('customer_id', (int) ($customer['id'] ?? 0));

        return redirect()->to(site_url('account/tickets'));
    }

    public function notices(): string
    {
        $customer = $this->customer();
        $id       = (int) $customer['id'];
        $phone    = (string) $customer['phone'];
        $rows     = service('notices')->forCustomer($id, $phone);
        service('notices')->markAllRead($id, $phone);

        return view('account/notices', [
            'title'       => 'Notifications',
            'description' => 'Ticket ready and winning notices.',
            'notices'     => $rows,
        ]);
    }

    public function logout(): ResponseInterface
    {
        session()->remove(['customer_id', 'customer_name', 'customer_phone', 'customer_next', 'otp_phone', 'otp_purpose', 'otp_name']);
        session()->regenerate(true);

        return redirect()->to(site_url('/'));
    }

    /**
     * No file means the current picture stays. A string is an error.
     *
     * @return array{name: string}|string|null
     */
    private function storePhoto(?UploadedFile $file): array|string|null
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid()) {
            return 'That picture could not be uploaded. Use a JPG, PNG, or WEBP under 2 MB.';
        }

        $rules = [
            'photo' => 'uploaded[photo]|max_size[photo,2048]|ext_in[photo,jpg,jpeg,png,webp]|mime_in[photo,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return 'Use a JPG, PNG, or WEBP picture under 2 MB.';
        }

        $mime = (string) $file->getMimeType();

        if ($mime === 'image/jpg') {
            $mime = 'image/jpeg';
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Use a JPG, PNG, or WEBP picture.';
        }

        $name = $file->getRandomName();
        $file->move(service('customers')->photoDir(), $name);

        return ['name' => $name];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function customer(): ?array
    {
        $id = (int) session('customer_id');

        if ($id < 1) {
            return null;
        }

        $customer = service('customers')->find($id);

        if ($customer === null) {
            session()->remove(['customer_id', 'customer_name', 'customer_phone']);
        }

        return $customer;
    }

    private function sendCode(string $phone, string $purpose, string $name, ?string $notice = null): ResponseInterface
    {
        $issued = service('customers')->issue($phone, $purpose, $name);

        if (is_string($issued)) {
            return redirect()->back()->withInput()->with('errors', [$issued]);
        }

        $sent = service('smsEthiopia')->send(
            $phone,
            'Winner Lottery code: ' . $issued['code'] . '. It expires in 5 minutes.'
        );

        $this->rememberPhone($phone);

        if ($sent !== true) {
            service('customers')->clear($phone);

            return redirect()->back()->withInput()->with('errors', [$sent])->withCookies();
        }

        session()->set('otp_phone', $phone);
        session()->set('otp_purpose', $purpose);
        session()->set('otp_name', $name);

        if ($notice !== null) {
            session()->setFlashdata('notice', $notice);
        }

        return redirect()->to(site_url('account/verify'))->withCookies();
    }

    private function rememberPhone(string $phone): void
    {
        $this->response->setCookie([
            'name'     => 'winner_phone',
            'value'    => Customers::local($phone),
            'expire'   => 60 * 60 * 24 * 365,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function afterSignIn(): string
    {
        $next = (string) session('customer_next');
        session()->remove('customer_next');

        if (preg_match('#\A(?:numbers|account/(?:tickets|profile))(?:/|\z)#', $next)) {
            return site_url($next);
        }

        return site_url('account/tickets');
    }
}
