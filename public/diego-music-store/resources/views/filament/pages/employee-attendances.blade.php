<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::tabs label="Presensi & Backdate">
            <x-filament::tabs.item
                :active="$activeTab === 'attendances'"
                wire:click="switchTab('attendances')"
                icon="heroicon-o-clipboard-document-list"
            >
                Riwayat Presensi Karyawan
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$activeTab === 'backdate_requests'"
                wire:click="switchTab('backdate_requests')"
                icon="heroicon-o-clock"
                :badge="$pendingBackdateCount > 0 ? $pendingBackdateCount : null"
                badge-color="danger"
            >
                Persetujuan Request Backdate
            </x-filament::tabs.item>
        </x-filament::tabs>

        {{ $this->table }}
    </div>
</x-filament-panels::page>

