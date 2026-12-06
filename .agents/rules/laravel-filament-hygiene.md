---
trigger: always_on
description: Laravel, Filament, and Livewire architecture & impact hygiene
---

# Laravel / Filament / Livewire Guidelines

1. Pisahkan business logic kompleks ke Action class (`app/Actions/<Domain>/`) daripada menumpuk di Controller atau Livewire component.
2. Setiap perubahan kolom/relasi Eloquent wajib memeriksa semua Filament Resource (`Form`, `Table`, `Infolist`), Widget, Livewire component, dan Export/PDF terkait.
3. Jalankan test terkait (`php artisan test --filter=...`) sebelum memindahkan task ke `testing` / `done`.
