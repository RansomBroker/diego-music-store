@php
    $isAuthPage = request()->routeIs('filament.backoffice.auth.*') || request()->is('backoffice/login*') || ! auth()->check();
    $branch = null;
    if (auth()->check()) {
        try {
            $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            $branch = \App\Models\Branch::find($branchId);
        } catch (\Throwable $e) {
            $branch = null;
        }
    }
    if (!$branch) {
        $branch = \App\Models\Branch::first();
    }
    $storeName = $branch ? ($branch->store_name ?: "Diego Music Store ({$branch->name})") : 'Diego Music Store';
    $loginLogoUrl = asset('images/d-music-hub-logo.png');
    $logoUrl = ($branch && !empty($branch->logo_path)) ? \Illuminate\Support\Facades\Storage::url($branch->logo_path) : $loginLogoUrl;
@endphp

@if ($isAuthPage)
    <div class="flex flex-col items-center justify-center mb-1">
        <div class="relative p-2 rounded-2xl group">
            <div class="absolute inset-0 bg-blue-500/10 dark:bg-blue-400/15 rounded-2xl blur-xl transition-all duration-300 group-hover:scale-125"></div>
            <img src="{{ $loginLogoUrl }}" alt="D Music Hub Logo" class="h-16 w-auto object-contain relative z-10 drop-shadow-sm transition-transform duration-300 group-hover:scale-105">
        </div>
    </div>
@else
    <div class="flex items-center gap-3">
        <div class="h-18 w-18 flex items-center justify-center flex-shrink-0">
            <img src="{{ $logoUrl }}" alt="Diego Music Logo" class="w-full h-full object-contain">
        </div>
        <div class="flex flex-col text-left min-w-0">
            <span class="font-extrabold text-slate-900 dark:text-white tracking-tight text-sm leading-tight truncate max-w-[170px] uppercase">
                {{ $branch?->store_name ?: ($branch?->name ?: 'DIEGO MUSIC') }}
            </span>
            <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium leading-tight truncate max-w-[170px]">
                {{ $branch?->name ?: $storeName }}
            </span>
        </div>
    </div>
@endif
