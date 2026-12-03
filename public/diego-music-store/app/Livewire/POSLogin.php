<?php

namespace App\Livewire;

use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class POSLogin extends Component
{
    public $email = '';
    public $password = '';
    public $remember = false;

    // Branch selection state for multi-branch users
    public bool $showBranchSelectStep = false;
    public $availableBranches = [];
    public ?int $selectedBranchId = null;

    #[Locked]
    public ?int $pendingUserId = null;

    protected $rules = [
        'email'    => 'required|string',
        'password' => 'required|min:4',
    ];

    protected $messages = [
        'email.required'    => 'Username atau email wajib diisi.',
        'password.required' => 'Password wajib diisi.',
        'password.min'      => 'Password minimal terdiri dari 4 karakter.',
    ];

    public function mount()
    {
        if (Auth::check() && PermissionHelper::canAccessFrontoffice(Auth::user())) {
            return redirect()->route('pos.front-office');
        }
    }

    public function login()
    {
        $this->validate();

        $throttleKey = Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.");
            return;
        }

        $loginType = filter_var($this->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($loginType, $this->email)->first();

        if ($user && Hash::check($this->password, $user->password)) {
            RateLimiter::clear($throttleKey);

            if (! $user->is_active || ! PermissionHelper::canAccessFrontoffice($user)) {
                $message = ! $user->is_active
                    ? 'Akun Anda sedang nonaktif.'
                    : 'Akun Anda tidak memiliki hak akses ke Front Office.';
                $this->addError('email', $message);
                $this->dispatch('toast', type: 'danger', title: 'Akses Ditolak', body: $message);
                return;
            }

            $branches = BranchHelper::getAllowedBranchesQuery($user)->get();

            // Owner always sees branch select step (when active branches exist),
            // as do staff assigned to 2+ branches. Single-branch staff skip straight to dashboard.
            // Defer Auth::login() until Step 2 so CSRF token is NOT rotated before the second Livewire request!
            if ($branches->count() > 1 || (PermissionHelper::isOwner($user) && $branches->isNotEmpty())) {
                $this->pendingUserId = (int) $user->id;
                $this->availableBranches = $branches;
                $this->selectedBranchId = $branches->first()->id;
                $this->showBranchSelectStep = true;
                return;
            }

            // Single branch fallback
            $activeBranchId = $branches->first()?->id;
            if (! $activeBranchId) {
                $message = 'Akun belum ditetapkan ke cabang aktif.';
                $this->addError('email', $message);
                $this->dispatch('toast', type: 'danger', title: 'Akses Ditolak', body: $message);
                return;
            }

            Auth::login($user, (bool) $this->remember);
            session()->regenerate();
            session(['pos_active_branch_id' => $activeBranchId]);

            Notification::make()
                ->title('Berhasil Masuk')
                ->body('Selamat datang kembali di sistem kasir.')
                ->success()
                ->send();
            $this->dispatch('toast', type: 'success', title: 'Berhasil Masuk', body: 'Selamat datang kembali di sistem kasir.');

            return $this->redirect('/pos/front-office');
        }

        RateLimiter::hit($throttleKey, 60);

        $this->addError('email', 'Kredensial yang dimasukkan tidak cocok dengan data kami.');
        $this->dispatch('toast', type: 'danger', title: 'Gagal Masuk', body: 'Kredensial yang dimasukkan tidak cocok dengan data kami.');
    }

    public function selectBranchAndCompleteLogin()
    {
        $user = $this->pendingUserId ? User::find($this->pendingUserId) : Auth::user();

        if (! $user || ! $user->is_active || ! PermissionHelper::canAccessFrontoffice($user)) {
            $this->backToCredentials();
            return $this->redirect('/pos/login');
        }

        $branch = BranchHelper::getAllowedBranchesQuery($user)
            ->where('branches.id', $this->selectedBranchId)
            ->first();

        if (! $branch) {
            $this->addError('selectedBranchId', 'Anda tidak memiliki hak akses ke lokasi cabang ini.');
            $this->dispatch('toast', type: 'danger', title: 'Akses Ditolak', body: 'Anda tidak memiliki hak akses ke lokasi cabang ini.');
            return;
        }

        Auth::login($user, (bool) $this->remember);
        session()->regenerate();
        session(['pos_active_branch_id' => $branch->id]);

        Notification::make()
            ->title('Berhasil Masuk')
            ->body('Cabang Aktif: ' . $branch->name)
            ->success()
            ->send();
        $this->dispatch('toast', type: 'success', title: 'Berhasil Masuk', body: 'Cabang Aktif: ' . $branch->name);

        return $this->redirect('/pos/front-office');
    }

    public function backToCredentials()
    {
        $this->showBranchSelectStep = false;
        $this->availableBranches = [];
        $this->selectedBranchId = null;
        $this->pendingUserId = null;
        if (Auth::check()) {
            Auth::logout();
        }
    }

    public function render()
    {
        return view('livewire.pos-login')
            ->layout('layouts.pos-auth');
    }
}
