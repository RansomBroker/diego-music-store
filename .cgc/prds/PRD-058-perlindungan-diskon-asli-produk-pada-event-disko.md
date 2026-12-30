---
id: PRD-058-perlindungan-diskon-asli-produk-pada-event-disko
task_id: TASK-058
title: Perlindungan Diskon Asli Produk pada Event Diskon
task_type: improvement
mode: existing
entities:
- DiscountEvent
- ProductVariant
- ProductBranchPrice
fields:
- discount_value
- discount_type
- min_margin_percent
- max_discount_percent
- max_discount_amount
keywords:
- Perlindungan Diskon Asli Produk pada Event Diskon
affected_pages: []
new_screens: []
updated_at: '2026-12-30T04:20:50.063233+00:00'
---

# Perlindungan Diskon Asli Produk pada Event Diskon

## 1. Problem & Goal
Produk yang sudah memiliki diskon asli lebih besar di Menu Produk justru turun diskonnya saat terkena rumus Event Diskon (yang dibatasi minimal margin atau batas nominal). Sistem harus otomatis melindungi diskon asli produk per cabang agar tidak pernah tertimpa oleh Event Diskon yang nilainya lebih kecil atau sama.

## 2. User Flow & Actors


## 3. Data / Entity & Business Rules
1. Tanpa kolom atau migrasi DB baru; aturan selalu aktif otomatis untuk semua DiscountEvent.
2. Perbandingan berbasis nominal potongan efektif (Rp) terhadap harga jual aktif ($basePrice / tier price): event hanya berlaku jika $eventDiscountAmount > $staticDiscountAmount.
3. Isolasi per cabang: diskon asli dibaca dari product_branch_prices cabang aktif ($variant->getBranchPricing($branchId)).
4. Badge POS dibedakan secara visual: Event = bg-rose-500, Diskon Produk Asli = bg-amber-500. Tetap menghormati sensor harga ($isCensored / $this->shouldCensorPrices).

## 4. Affected Pages / Impact Map
- app/Actions/DiscountEvent/CalculateVariantEventDiscount.php
- app/Helpers/ProductHelper.php
- app/Livewire/PosBarcodePrint.php
- app/Livewire/Traits/POS/WithCartManagement.php
- resources/views/components/pos/product-card.blade.php
- resources/views/components/pos/product-list-item.blade.php
- resources/views/livewire/pos/product-search-modal.blade.php
- app/Filament/Resources/DiscountEvents/Schemas/DiscountEventForm.php
- tests/Unit/CalculateVariantEventDiscountTest.php
- tests/Feature/DiscountEventTest.php

## 5. Edge Cases
- Diskon event sama persis dengan diskon asli (==): tetap pakai diskon asli tanpa badge Event.
- Diskon asli bertipe nominal tetap (fixed Rp): dibandingkan dalam nilai nominal Rp efektif terhadap $basePrice.
- Diskon event terkena cap max_discount_amount sehingga lebih kecil/sama dari diskon asli: skip event, pakai diskon asli.
- Diskon asli berupa persen desimal/pecahan (mis. 7.5%): dihitung akurat dan dibandingkan nominal Rp terhadap event hasil floor bulat.
- Perubahan pricing tier di keranjang POS yang membuat hasil event <= diskon asli: otomatis kembali memakai diskon asli.
- Eager loading product:id,name,type,category pada WithCartManagement::updateItemPricingTier agar filter kategori Event tetap akurat.

## 6. Acceptance Criteria & Test Plan
- Event discount hanya aktif jika nominal potongan efektif event > nominal potongan diskon asli produk per cabang (strictly greater).
- Jika event <= diskon asli (persen maupun fixed Rp, termasuk saat kena cap max_discount_amount atau pecahan persen), produk tetap memakai diskon asli tanpa nama/badge Event.
- Kartu/List/Modal Pencarian POS menampilkan harga coret & badge diskon asli (bg-amber-500) saat tidak terkena Event, dan badge Event (bg-rose-500) saat terkena Event, serta menghormati sensor harga.
- Isolasi 2 cabang teruji: cabang dengan diskon asli lebih besar tetap memakai diskon asli, sementara cabang lain memakai Event.
- Semua unit test & feature test lulus 0 kegagalan.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Catat task PRD di CGC Control Center & ubah status ke in_progress
- [ ] Tambah calculateStaticDiscount() dan guard perlindungan diskon asli di CalculateVariantEventDiscount
- [ ] Tambah resolvePosItemDisplayDiscount() di ProductHelper, reuse calculateStaticDiscount() di ProductHelper & PosBarcodePrint, tambah category eager load di WithCartManagement
- [ ] Perbarui product-card, product-list-item, product-search-modal (grid & list), dan helperText di DiscountEventForm
- [ ] Perbarui unit & feature tests termasuk isolasi 2 cabang dan perbaiki assertion barcode non-qualifying
- [ ] Jalankan test suite, syntax check, view:clear, dan submit evidence ke CGC Control Center
