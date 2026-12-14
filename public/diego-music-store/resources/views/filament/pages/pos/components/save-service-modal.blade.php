@props([
    'showSaveServiceModal' => false,
    'serviceCustomerId' => null,
    'serviceCustomerSearch' => '',
    'serviceCustomerName' => '',
    'serviceCustomerPhone' => '',
    'serviceCreateNewCustomer' => false,
    'serviceDeviceName' => '',
    'serviceTechnicianId' => null,
    'serviceTechnicianName' => '',
    'serviceComplaint' => '',
    'serviceCustomers' => [],
    'technicians' => [],
])

<x-pos-page::modal
    :show="$showSaveServiceModal"
    title="Simpan sebagai Service (Inap)"
    closeAction="closeSaveServiceModal"
    maxWidth="md"
>
    @php
        $canCreateCustomer = \App\Helpers\PermissionHelper::can(Auth::user(), 'fo.customers.create');
    @endphp
    <form wire:submit.prevent="saveAsServiceOrder" class="space-y-4 text-xs">
        <!-- 1. Nama Pelanggan (Komponen Reusable Searchable + 1x Pakai + Quick Add Master) -->
        <x-pos.form.dropdown-searchable
            label="Nama Pelanggan"
            searchModel="serviceCustomerSearch"
            openModel="showServiceCustomerDropdown"
            placeholder="Ketik nama atau no HP pelanggan..."
            :items="$serviceCustomers"
            :selectedId="$serviceCustomerId"
            :selectedName="$serviceCustomerName"
            selectAction="selectServiceCustomer"
            clearAction="clearServiceCustomer"
            errorField="serviceCustomerName"
            selectedLabel="Pelanggan terpilih"
            changeLabel="Ganti Pelanggan"
            icon="ph-user"
            :minChars="0"
            :allowCustomText="true"
            customAction="useCustomServiceCustomerName"
            customLabel="Gunakan nama ini (1x Pakai)"
            customBadgeLabel="1x Pakai"
            :isCustomSelected="! $serviceCustomerId && filled($serviceCustomerName)"
            :secondaryAction="$canCreateCustomer ? 'quickCreateServiceCustomer' : null"
            :secondaryLabel="$canCreateCustomer ? 'Simpan ke Master Pelanggan' : null"
        />

        <!-- 2. Nomor Handphone -->
        <x-pos.form.input
            label="Nomor Handphone"
            model="serviceCustomerPhone"
            placeholder="Contoh: 081234567890"
            icon="ph-phone"
        />

        <!-- 3. Nama Alat / Barang yang Diservice -->
        <div>
            <x-pos.form.input
                label="Nama Alat / Barang yang Diservice"
                model="serviceDeviceName"
                placeholder="Contoh: Gitar Akustik Yamaha F310 / Mixer Behringer"
                icon="ph-guitar"
                required
            />
            @error('serviceDeviceName')
                <p class="text-[11px] text-red-500 font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- 4. Teknisi (Dropdown Karyawan Cabang + Manual Opsional dalam 1 Combobox) -->
        <x-pos.form.dropdown-searchable
            label="Teknisi (Opsional)"
            searchModel="serviceTechnicianSearch"
            openModel="showServiceTechnicianDropdown"
            placeholder="Cari karyawan cabang atau ketik nama teknisi manual..."
            :items="$technicians"
            :selectedId="$serviceTechnicianId"
            :selectedName="$serviceTechnicianName"
            selectAction="selectServiceTechnician"
            clearAction="clearServiceTechnician"
            errorField="serviceTechnicianName"
            selectedLabel="Teknisi terpilih"
            changeLabel="Ganti Teknisi"
            icon="ph-wrench"
            :minChars="0"
            :allowCustomText="true"
            customAction="useCustomServiceTechnicianName"
            customLabel="Gunakan teknisi manual"
            customBadgeLabel="Teknisi Manual"
            :isCustomSelected="! $serviceTechnicianId && filled($serviceTechnicianName)"
        />

        <!-- Catatan / Keluhan Singkat -->
        <div>
            <label class="block text-xs font-black text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-1.5">Keluhan / Catatan Awal (Opsional)</label>
            <textarea
                wire:model="serviceComplaint"
                rows="2"
                placeholder="Deskripsi kendala atau catatan service..."
                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white p-2.5 text-xs focus:outline-none focus:border-primary"
            ></textarea>
        </div>

        <!-- 5. Tombol Simpan -->
        <div class="pt-3 border-t border-slate-200 dark:border-slate-700 flex items-center justify-end gap-2">
            <x-pos.utility.button
                type="button"
                variant="secondary"
                size="sm"
                wire:click="closeSaveServiceModal"
            >
                Batal
            </x-pos.utility.button>
            <x-pos.utility.button
                type="submit"
                variant="primary"
                size="sm"
                icon="ph-qr-code"
            >
                Simpan & Cetak Tiket QR
            </x-pos.utility.button>
        </div>
    </form>
</x-pos-page::modal>

