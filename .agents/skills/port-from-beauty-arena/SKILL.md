---
name: port-from-beauty-arena
description: >-
  Inspect recent commits or specific features in the sibling project Arena Beauty Klinik
  (/home/skylantern/Projects/beauty-arena-klinik) and port selected business logic, RBAC,
  or workflow enhancements into Diego Music Store while strictly preserving Diego Music Store
  UI styling, colors, and branding. Use when the user asks to follow, sync, check, or port
  changes from Arena Beauty Klinik / beauty-arena-klinik.
---

# Port Features from Arena Beauty Klinik to Diego Music Store

## Reference Paths
- **Source project**: `/home/skylantern/Projects/beauty-arena-klinik` (Laravel app: `public/beauty-arena-klinik`)
- **Target project**: `/home/skylantern/Projects/diego-music-store-project` (Laravel app: `public/diego-music-store`)

## Mandatory Steps

1. **Inspect & Report First (Before Editing)**:
   - Check recent commits (`git log -n 10 --stat --oneline`) and diffs in `/home/skylantern/Projects/beauty-arena-klinik`.
   - Exclude clinic-specific branding commits (logos, favicons, pink theme colors, clinic copy/terms).
   - Summarize the eligible technical/feature changes to the user and confirm which items to port (unless the user explicitly says to port immediately).

2. **Route Target Context via CodeGraphContext**:
   - Before editing files in `diego-music-store`, call MCP `codegraphcontext` → `resolve_feature_context` for the affected feature(s) in `public/diego-music-store`.

3. **Port Business Logic & RBAC Cleanly**:
   - Port Actions (`app/Actions/`), Helpers, Filament Pages/Resources, Livewire logic, migrations, and `config/permissions.php` following Diego Music Store's Action Pattern and naming conventions.
   - Replace any `beauty-arena-klinik` paths, namespaces, store names, or domain terminology with Diego Music Store equivalents.

4. **Preserve Diego Music Store UI Style (Strict)**:
   - **Never** copy pink/rose clinic theme classes, clinic logos, or clinic branding from `beauty-arena-klinik`.
   - Always adapt Blade views to Diego Music Store's existing palette (`primary` / `blue` / `slate`, standard Filament Backoffice components, and existing `x-pos.*` components).

5. **Update Registry & Verify**:
   - Update `docs/cgc-features.yaml` for any new pages/actions/keywords.
   - Run relevant PHPUnit Feature/Unit tests via `./docker-artisan.sh test ...` and clear views (`./docker-artisan.sh view:clear`).

