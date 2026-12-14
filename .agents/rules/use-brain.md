---
trigger: always_on
description: Enforce checking and maintaining the Project Registry (Brain)
---

# Use Brain (Project Registry)

Before starting any task and after completing any architectural change, follow these steps:

1. **ALWAYS ROUTE VIA CODEGRAPHCONTEXT FIRST (MANDATORY)**: At the start of **EVERY** coding, debugging, analysis, or UI task — **before** running `grep`, `find`, or manual file scans — you **MUST** call the `codegraphcontext` MCP tool `resolve_feature_context` (with `repo_path: "/home/skylantern/Projects/diego-music-store-project/public/diego-music-store"` and `manifest_path: "/home/skylantern/Projects/diego-music-store-project/docs/cgc-features.yaml"`):
   - Use `expand_graph: true, compact: true, top_k: 2` for business logic, bug tracing, impact analysis, cross-layer features, or refactors.
   - Use `expand_graph: false, top_k: 1` for PRD drafting or quick/simple UI tweaks where the target file is already obvious — **never skip calling `resolve_feature_context`**.
   - On follow-up calls in the same session (after the first call or after `/compact`), pass `include_project_brief: false, guardrails_mode: "ids_only"` (and `include_ui_components: false` for backend-only tasks) to avoid repeating static brief/guardrail paragraphs.
   - Only fall back to CLI (`/home/skylantern/Projects/codegraphcontext-laravel/.venv/bin/cgc feature resolve ...`) if the MCP server is unavailable.
2. **READ ARCHITECTURE REGISTRY**: Read `docs/project-registry.md` to see existing Action domains and patterns before writing new code. Avoid duplicate logic.
3. **RESPECT PATTERNS**: Diego Music Store uses the **Action Pattern** (`app/Actions/<Domain>/`). Do not introduce unnecessary Repositories or bloated Services.
4. **KEEP REGISTRIES & GRAPH UPDATED**: Whenever adding a new feature, Action, Resource, or business term, immediately update its entry/keywords in `docs/cgc-features.yaml` (and keep `docs/project-registry.md` as a single-line domain summary without listing individual methods), and re-index via `add_code_to_graph` when new files are added.
5. **USE JIT FOR SCHEMA**: Do not document table columns or relationships in registries. Inspect them via:
   `./docker-artisan.sh model:show <ModelName>`