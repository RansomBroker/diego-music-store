<div>
    <x-pos.modal
        wire:model="show"
        title="Profil & Keamanan Akun"
        subtitle="Perbarui informasi dasar atau ganti password akun Anda"
        icon="ph-user-circle"
        maxWidth="md"
    >
        <!-- Tab Switcher -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 dark:bg-slate-800/80 rounded-xl mb-4">
            <button
                type="button"
                wire:click="$set('activeTab', 'profile')"
                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer {{ $activeTab === 'profile' ? 'bg-white dark:bg-slate-900 text-primary dark:text-blue-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}"
            >
                <i class="ph-bold ph-identification-card text-sm"></i>
                <span>Profil Dasar</span>
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'password')"
                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer {{ $activeTab === 'password' ? 'bg-white dark:bg-slate-900 text-primary dark:text-blue-400 shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}"
            >
                <i class="ph-bold ph-lock-key text-sm"></i>
                <span>Ganti Password</span>
            </button>
        </div>

        @if ($activeTab === 'profile')
            <form wire:submit.prevent="saveProfile" class="space-y-3.5">
                <x-pos.form.input
                    label="Nama Lengkap"
                    type="text"
                    model="name"
                    icon="ph-user"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-pos.form.input
                        label="Username"
                        type="text"
                        model="username"
                        icon="ph-at"
                        required
                    />
                    <x-pos.form.input
                        label="Email"
                        type="email"
                        model="email"
                        icon="ph-envelope"
                        required
                    />
                </div>

                @if ($hasEmployeeProfile)
                    <x-pos.form.input
                        label="No. Telepon / WhatsApp"
                        type="text"
                        model="phone"
                        icon="ph-phone"
                        placeholder="08xxxxxxxxxx"
                    />

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200 mb-1.5">
                            Alamat
                        </label>
                        <textarea
                            wire:model="address"
                            rows="2"
                            placeholder="Alamat domisili..."
                            class="w-full px-3.5 py-2 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl outline-hidden font-semibold text-sm focus:ring-2 focus:ring-primary dark:focus:ring-blue-500 text-slate-800 dark:text-slate-100"
                        ></textarea>
                        @error('address') <span class="text-xs text-rose-500 font-semibold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/70 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-slate-500 font-semibold">NIK:</span>
                            <span class="font-extrabold text-slate-800 dark:text-slate-200 ml-1">{{ $employeeNik }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-lock-simple text-slate-400"></i>
                            <span class="text-slate-500 font-semibold">Kuota Off:</span>
                            <span class="font-extrabold text-slate-800 dark:text-slate-200">{{ $monthlyOffDaysQuota }} hari/bln</span>
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <x-pos.utility.button variant="secondary" size="sm" wire:click="close">
                        Batal
                    </x-pos.utility.button>
                    <x-pos.utility.button type="submit" variant="primary" size="sm" icon="ph-check">
                        Simpan Profil
                    </x-pos.utility.button>
                </div>
            </form>
        @else
            <form wire:submit.prevent="savePassword" class="space-y-3.5">
                <x-pos.form.input
                    label="Password Saat Ini"
                    type="password"
                    model="current_password"
                    icon="ph-key"
                    placeholder="Masukkan password saat ini"
                    required
                />

                <x-pos.form.input
                    label="Password Baru"
                    type="password"
                    model="new_password"
                    icon="ph-lock"
                    placeholder="Minimal 6 karakter"
                    required
                />

                <x-pos.form.input
                    label="Konfirmasi Password Baru"
                    type="password"
                    model="new_password_confirmation"
                    icon="ph-lock-key"
                    placeholder="Ulangi password baru"
                    required
                />

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <x-pos.utility.button variant="secondary" size="sm" wire:click="close">
                        Batal
                    </x-pos.utility.button>
                    <x-pos.utility.button type="submit" variant="primary" size="sm" icon="ph-check">
                        Ganti Password
                    </x-pos.utility.button>
                </div>
            </form>
        @endif
    </x-pos.modal>
</div>

