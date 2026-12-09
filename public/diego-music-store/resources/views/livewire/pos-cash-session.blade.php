<div class="flex h-screen w-full overflow-hidden bg-slate-50 dark:bg-slate-900 transition-colors duration-200" x-data="{ 
    openModal: @entangle('showSupervisorModal') 
}" @print-z-report.window="window.open($event.detail[0].url, '_blank')">
    <!-- Left Navigation Sidebar -->
    <x-pos-page::sidebar :selectedLogoUrl="$selectedLogoUrl" />

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 flex flex-col h-full overflow-hidden">
        <!-- Toast Notification Listener -->
        <x-pos.toast />

        <!-- Header — menggunakan komponen navbar POS global -->
        <x-pos.navbar
            pageTitle="Sesi Kasir"
            backLabel="Dashboard"
            :activeSessionInfo="$activeSession ? [
                'id'           => $activeSession->id,
                'opened_at'    => $activeSession->opened_at->format('d M Y H:i'),
                'opening_cash' => $activeSession->opening_cash,
                'opened_by'    => $activeSession->user?->name ?? (auth()->user()?->name ?? 'Kasir'),
            ] : null"
        >
            {{-- Tombol Kembali ke POS Kasir (hanya tampil jika sesi aktif) --}}
            @if ($activeSession)
                <a href="/pos" class="flex items-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 sm:py-2 text-xs sm:text-sm bg-primary hover:bg-primaryDark text-white font-bold rounded-xl shadow-sm transition-all flex-shrink-0" title="Ke POS Kasir">
                    <i class="ph-bold ph-squares-four text-base"></i>
                    <span class="hidden sm:inline">Ke POS Kasir</span>
                </a>
            @endif
        </x-pos.navbar>

        <!-- Tabs Sub-navigation -->
        @include('livewire.pos-cash-session.components.tabs-navigation')

        <!-- Main Scrollable Body -->
        <div class="flex-1 overflow-y-auto p-8 no-scrollbar">
            @if ($activeTab === 'sesi')
                @if ($activeSession)
                    @include('livewire.pos-cash-session.components.active-session-view')
                @else
                    @include('livewire.pos-cash-session.components.open-session-form')
                @endif
            @else
                @include('livewire.pos-cash-session.components.history-table')
            @endif
        </div>
    </main>

    <!-- ================= SUPERVISOR APPROVAL MODAL ================= -->
    @include('livewire.pos-cash-session.components.supervisor-modal')

    <!-- ================= TRANSACTIONS DETAILS MODAL ================= -->
    @include('livewire.pos-cash-session.components.transactions-modal')

    <!-- ================= SETOR / TRANSFER KAS MODAL ================= -->
    @include('livewire.pos-cash-session.components.transfer-modal')

    <!-- ================= DOUBLE KONFIRMASI TUTUP SESI KASIR ================= -->
    @include('livewire.pos-cash-session.components.close-confirm-modal')
</div>
