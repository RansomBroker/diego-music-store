<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200">
    <!-- Sidebar -->
    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <!-- Main Content -->
    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
        <!-- Toast Notification Listener -->
        <x-pos.toast />

        <!-- Navbar -->
        <x-pos.navbar
            pageTitle="Tugas Karyawan"
            backLabel="Dashboard"
        />

        <!-- Main Scrollable Area -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-6">
            <div class="w-full space-y-6">
                
                <!-- Page Header (Title & Breadcrumbs) & Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <!-- Breadcrumbs -->
                        <nav class="text-xs font-semibold text-slate-400 dark:text-slate-500 mb-1.5" aria-label="Breadcrumb">
                            <ol class="inline-flex items-center space-x-1 md:space-x-2">
                                <li class="inline-flex items-center">
                                    <a href="/pos/front-office" class="hover:text-primary dark:hover:text-blue-400 transition-colors">POS</a>
                                </li>
                                <li>
                                    <div class="flex items-center">
                                        <i class="ph ph-caret-right text-[10px] text-slate-350 dark:text-slate-650 mx-1"></i>
                                        <span class="text-slate-650 dark:text-slate-300 font-bold">Tugas Karyawan</span>
                                    </div>
                                </li>
                            </ol>
                        </nav>
                        <!-- Page Title -->
                        <h1 class="text-2xl font-black text-slate-900 dark:text-white leading-tight">Manajemen Tugas Karyawan</h1>
                    </div>
                    
                    @if (\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.employee_tasks.create'))
                        <div class="flex flex-wrap items-center gap-2">
                            <x-pos.utility.button
                                type="button"
                                variant="info"
                                size="sm"
                                icon="ph-megaphone"
                                wire:click="openModal('announcement')"
                            >
                                Buat Informasi
                            </x-pos.utility.button>
                            <x-pos.utility.button
                                type="button"
                                variant="primary"
                                size="sm"
                                icon="ph-plus"
                                wire:click="openModal('task')"
                            >
                                Buat Tugas Baru
                            </x-pos.utility.button>
                        </div>
                    @endif
                </div>

                <!-- Table Card Wrapper (Filament Style) -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm rounded-xl overflow-hidden transition-colors duration-200">
                    
                    <!-- Toolbar (Filters & Search) -->
                    <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row gap-4">
                        <div class="flex-1 relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari judul tugas atau nama karyawan..." class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium focus:ring-2 focus:ring-primary focus:border-primary transition-all dark:text-white placeholder-slate-400">
                        </div>
                        <div class="sm:w-44">
                            <select wire:model.live="typeFilter" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium focus:ring-2 focus:ring-primary focus:border-primary transition-all dark:text-white">
                                <option value="">Semua Tipe</option>
                                <option value="task">Tugas Karyawan</option>
                                <option value="announcement">Informasi / Pengumuman</option>
                            </select>
                        </div>
                        <div class="sm:w-48">
                            <select wire:model.live="statusFilter" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium focus:ring-2 focus:ring-primary focus:border-primary transition-all dark:text-white">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Selesai (Menunggu Approve)</option>
                                <option value="approved">Disetujui</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="pos-fo-table w-full text-left text-sm text-slate-600 dark:text-slate-300">
                            <thead class="bg-slate-50/50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold border-b border-slate-200 dark:border-slate-700">
                                <tr>
                                    <th class="px-6 py-4 whitespace-nowrap">Tugas</th>
                                    <th class="px-6 py-4 whitespace-nowrap">Ditugaskan Kepada</th>
                                    <th class="px-6 py-4 whitespace-nowrap">Status</th>
                                    <th class="px-6 py-4 whitespace-nowrap text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/50">
                                @forelse($tasks as $task)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                @if($task->isAnnouncement())
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                        <i class="ph-bold ph-megaphone"></i> Informasi
                                                    </span>
                                                @endif
                                                <div class="font-bold text-slate-900 dark:text-white">{{ $task->title }}</div>
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1 max-w-md truncate">{{ $task->description ?? '-' }}</div>
                                            <div class="text-[10px] text-slate-400 mt-1">{{ $task->created_at->format('d M Y H:i') }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($task->isAnnouncement())
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/60">
                                                    <i class="ph-bold ph-users-three"></i> Semua Karyawan
                                                </span>
                                            @else
                                                <div class="font-semibold text-slate-700 dark:text-slate-300">{{ $task->employee->name ?? 'Unknown' }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($task->isAnnouncement())
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                                    <i class="ph-bold ph-megaphone"></i> Informasi Global
                                                </span>
                                            @elseif($task->status === 'pending')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">Pending</span>
                                            @elseif($task->status === 'completed')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">Menunggu Approve</span>
                                            @elseif($task->status === 'approved')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">Disetujui</span>
                                            @elseif($task->status === 'rejected')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400">Ditolak</span>
                                            @endif

                                            @if (! $task->isAnnouncement() && in_array($task->status, ['completed', 'approved'], true))
                                                <div class="mt-1.5 flex items-center gap-2">
                                                    @if ($task->completion_photo_url)
                                                        <button
                                                            type="button"
                                                            wire:click="openPhotoPreviewModal({{ $task->id }})"
                                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2 py-1 text-[11px] font-bold text-primary dark:text-blue-400 hover:bg-slate-50 cursor-pointer"
                                                            title="Lihat Foto Bukti"
                                                        >
                                                            <img src="{{ $task->completion_photo_url }}" alt="Bukti" class="w-5 h-5 rounded object-cover">
                                                            <span>Lihat Bukti</span>
                                                        </button>
                                                    @else
                                                        <span class="text-[11px] text-slate-400 italic">Tanpa foto bukti</span>
                                                    @endif
                                                </div>
                                                @if ($task->completed_at)
                                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                                        Selesai: {{ $task->completed_at->format('d/m/Y H:i:s') }} WIB
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            @php
                                                $canManageTaskEdit = \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.employee_tasks.edit');
                                                $canManageTaskDelete = \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.employee_tasks.delete');
                                                $isOwnTask = $task->employee && (int) $task->employee->user_id === (int) auth()->id();
                                            @endphp
                                            <div class="flex items-center justify-end gap-2">
                                                @if(! $task->isAnnouncement() && ($task->status === 'pending' || $task->status === 'rejected') && $isOwnTask)
                                                    <button wire:click="markAsDone({{ $task->id }})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors cursor-pointer" title="Selesaikan dengan Kamera">
                                                        <i class="ph-bold ph-camera text-lg"></i>
                                                    </button>
                                                @endif
                                                @if(! $task->isAnnouncement() && $task->status === 'completed' && $canManageTaskEdit)
                                                    <button wire:click="openPhotoPreviewModal({{ $task->id }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 rounded-lg transition-colors cursor-pointer" title="Review Hasil & Setujui">
                                                        <i class="ph-bold ph-eye text-sm"></i>
                                                        <span>Review</span>
                                                    </button>
                                                @endif
                                                
                                                @if ($canManageTaskEdit)
                                                    <button wire:click="editTask({{ $task->id }})" class="p-2 text-slate-400 hover:text-primary hover:bg-primary-50 rounded-lg transition-colors" title="Edit Tugas">
                                                        <i class="ph-bold ph-pencil-simple text-lg"></i>
                                                    </button>
                                                @endif

                                                @if ($canManageTaskDelete)
                                                    <button wire:click="confirmDelete({{ $task->id }})" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus Tugas">
                                                        <i class="ph-bold ph-trash text-lg"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center text-slate-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="ph-duotone ph-clipboard-text text-4xl mb-3 text-slate-300 dark:text-slate-600"></i>
                                                <p class="font-medium">Belum ada data tugas.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($tasks->hasPages())
                        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
                            {{ $tasks->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Form -->
    <x-pos.modal wire:model="showModal" title="{{ $isEdit ? ($taskType === 'announcement' ? 'Edit Informasi' : 'Edit Tugas') : ($taskType === 'announcement' ? 'Buat Informasi / Pengumuman' : 'Buat Tugas Baru') }}">
        <form wire:submit.prevent="saveTask" class="space-y-4">
            @if(! $isEdit)
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tipe</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            wire:click="$set('taskType', 'task')"
                            class="px-3 py-2.5 rounded-xl border text-xs font-bold flex items-center justify-center gap-2 transition-colors cursor-pointer {{ $taskType === 'task' ? 'bg-primary/10 border-primary text-primary dark:text-blue-400' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}"
                        >
                            <i class="ph-bold ph-clipboard-text text-base"></i> Tugas Karyawan
                        </button>
                        <button
                            type="button"
                            wire:click="$set('taskType', 'announcement')"
                            class="px-3 py-2.5 rounded-xl border text-xs font-bold flex items-center justify-center gap-2 transition-colors cursor-pointer {{ $taskType === 'announcement' ? 'bg-blue-50 dark:bg-blue-950/50 border-blue-500 text-blue-700 dark:text-blue-300' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300' }}"
                        >
                            <i class="ph-bold ph-megaphone text-base"></i> Informasi Global
                        </button>
                    </div>
                </div>
            @endif

            <div>
                <x-pos.form.input 
                    label="{{ $taskType === 'announcement' ? 'Judul Informasi' : 'Judul Tugas' }}" 
                    model="title" 
                    placeholder="{{ $taskType === 'announcement' ? 'Contoh: Briefing Pagi Pukul 09.00' : 'Contoh: Rapikan display gitar' }}" 
                    required="true"
                    rounded="rounded-xl"
                />
            </div>
            
            <div>
                <x-pos.form.textarea 
                    label="{{ $taskType === 'announcement' ? 'Isi Informasi / Pengumuman' : 'Deskripsi' }}" 
                    model="description" 
                    placeholder="{{ $taskType === 'announcement' ? 'Tulis detail informasi yang akan dikirim ke semua karyawan...' : 'Detail instruksi...' }}" 
                    rounded="rounded-xl"
                    rows="3"
                />
            </div>

            @if($taskType === 'task')
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tugaskan Kepada <span class="text-rose-500">*</span></label>
                    <x-pos.form.multiselect 
                        model="employee_ids" 
                        :options="$employees"
                        rounded="rounded-xl" 
                        icon="ph-users" 
                        placeholder="Pilih Karyawan"
                    />
                    @error('employee_ids') <span class="text-xs text-rose-500 mt-1">{{ $message }}</span> @enderror
                </div>
            @else
                <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-900/50 text-xs text-blue-700 dark:text-blue-300 flex items-center gap-2">
                    <i class="ph-bold ph-info text-base flex-shrink-0"></i>
                    <span>Informasi ini bersifat global untuk seluruh karyawan aktif di cabang ini dan akan langsung muncul di tab <strong>Tugas &amp; Informasi</strong> pada Notifikasi.</span>
                </div>
            @endif

            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end gap-3">
                <button type="button" wire:click="closeModal" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl font-bold bg-primary text-white hover:bg-primary-600 transition-colors shadow-sm">
                    {{ $isEdit ? 'Simpan Perubahan' : ($taskType === 'announcement' ? 'Kirim Informasi' : 'Kirim Tugas') }}
                </button>
            </div>
        </form>
    </x-pos.modal>

    <!-- Modal Konfirmasi Hapus -->
    <x-pos.modal wire:model="showDeleteModal" title="Konfirmasi Hapus" maxWidth="md">
        <div class="text-center p-4">
            <div class="w-16 h-16 rounded-full bg-rose-100 dark:bg-rose-900/30 text-rose-500 flex items-center justify-center mx-auto mb-4">
                <i class="ph-bold ph-trash text-3xl"></i>
            </div>
            <h3 class="text-lg font-black text-slate-800 dark:text-slate-100 mb-2">Hapus Tugas Ini?</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
                Apakah Anda yakin ingin menghapus tugas ini? Tindakan ini tidak dapat dibatalkan.
            </p>
            <div class="flex items-center justify-center gap-3">
                <button wire:click="$set('showDeleteModal', false)" type="button" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    Batal
                </button>
                <button wire:click="destroyTask" type="button" class="px-5 py-2.5 rounded-xl font-bold bg-rose-500 text-white hover:bg-rose-600 transition-colors shadow-sm">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </x-pos.modal>

    @include('livewire.pos-employee-tasks.components.camera-completion-modal')
    @include('livewire.pos-employee-tasks.components.photo-preview-modal')
</div>
