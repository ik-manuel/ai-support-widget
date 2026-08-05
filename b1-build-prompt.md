# Build Prompt — B1: AI Customer Support Chat Widget
*Paste this whole prompt into Claude Code, Cursor, or another AI coding agent, in an empty working directory.*

---

## Context

Build a production-ready, reusable Laravel application called an "AI Customer Support Chat Widget." It is a single-tenant-per-deployment template: one Laravel install serves one client, and reusability comes from `.env` config plus an admin settings panel — NOT from multi-tenant database scoping. Do not add tenant_id/multi-tenant logic anywhere.

Start from a fresh Laravel installation (`composer create-project laravel/laravel .`, latest stable Laravel 11+, PHP 8.2+). Use MySQL. Use Tailwind CSS (via Laravel's default Vite setup) and Alpine.js for the admin panel — do NOT install Filament, Nova, Livewire, or Bootstrap.

## 1. Database — create these migrations exactly

```sql
admin_users
  id, name (120), email (190, unique), password, role enum('owner','agent') default 'agent', timestamps

widgets
  id, public_key (char 32, unique), name (120), allowed_domains (json),
  brand_color (varchar 7, default '#002147'), welcome_message (varchar 500, default 'Hi! How can I help you today?'),
  system_prompt (text), ai_provider enum('openai','gemini','claude') default 'openai',
  ai_model (varchar 60, default 'gpt-4o-mini'), is_active (boolean default true),
  rate_limit_per_min (smallint unsigned default 20),
  show_pre_chat_form (boolean default false),
  personality enum('professional','friendly','casual','custom') default 'friendly',
  personality_custom (text, nullable, used only when personality = 'custom'),
  avatar_path (varchar 255, nullable, storage path for uploaded avatar image),
  avatar_url (varchar 500, nullable, external image URL — alternative to upload; only one of avatar_path/avatar_url populated at a time),
  position enum('left','right') default 'right',
  retention_days_identified (smallint unsigned, nullable, default 30 — conversations with visitor_name/visitor_email; null = keep forever),
  retention_days_anonymous (smallint unsigned, nullable, default 50 — conversations with neither; null = keep forever),
  context_window_messages (smallint unsigned, default 10 — how many recent messages are replayed to the AI per request),
  max_messages_per_conversation (smallint unsigned, default 50 — conversation auto-closes once this many stored messages is hit),
  timestamps

widget_credentials
  id, widget_id (FK -> widgets, cascade delete), provider enum('openai','gemini','claude'),
  api_key_enc (text, store via Laravel Crypt::encryptString()), timestamps
  unique (widget_id, provider)

conversations
  id, widget_id (FK -> widgets, cascade delete), session_uuid (char 36),
  visitor_name (varchar 120, nullable), visitor_email (varchar 190, nullable),
  page_url (varchar 500, nullable), status enum('open','closed') default 'open', timestamps
  index on session_uuid

messages
  id, conversation_id (FK -> conversations, cascade delete), role enum('user','assistant','system'),
  content (mediumtext), tokens_used (int unsigned, nullable), created_at
  index on (conversation_id, created_at)

usage_logs
  id, widget_id (FK -> widgets, cascade delete), date (date), message_count (int unsigned default 0),
  tokens_used (int unsigned default 0), unique_sessions (int unsigned default 0)
  unique (widget_id, date)
```

Create Eloquent models for all six tables with correct relationships (`Widget hasMany Conversation`, `Conversation hasMany Message`, `Widget hasMany WidgetCredential`, `Widget hasMany UsageLog`). Cast `allowed_domains` as `array`, `is_active`/`show_pre_chat_form` as `boolean`. On `WidgetCredential`, add an accessor/mutator so `api_key_enc` is transparently encrypted/decrypted through `Crypt::encryptString()` / `Crypt::decryptString()` — never store or return a raw key elsewhere.

Add a `DemoWidgetSeeder` that creates one demo widget with a placeholder `public_key`, a reasonable default `system_prompt`, and one demo admin user, so the app is demoable immediately after `php artisan migrate --seed`.

## 2. AI Provider Adapter

Create `app/Contracts/AIProvider.php`:
```php
interface AIProvider {
    public function streamChat(array $messages, array $options): \Generator;
}
```

Implement three classes in `app/Services/AI/`: `OpenAIProvider`, `GeminiProvider`, `ClaudeProvider` — each implementing `streamChat()` by calling the respective provider's chat/completions streaming endpoint over HTTP (use Laravel's `Http` facade with a raw streamed response, or the official SDK if you prefer — your choice, but keep the public interface identical across all three). Each should yield incremental text chunks.

Create `AIProviderFactory` with a static `make(Widget $widget): AIProvider` method that:
- Reads `$widget->ai_provider` to pick the implementation
- Loads the matching `WidgetCredential` for that widget/provider, decrypts the key
- Falls back to a master key in `.env` (e.g. `OPENAI_API_KEY`) if no per-widget credential exists
- Throws a clear exception if neither is present

**System message composition:** when building the message array to send to the provider, compose the system message as: the tone text for `$widget->personality` (look up "professional"/"friendly"/"casual" preset strings from `config('ai.personalities')`, or use `$widget->personality_custom` verbatim if `personality === 'custom'`) concatenated with `$widget->system_prompt` on a new line. Define the three preset strings in `config/ai.php`, e.g.:
```php
'personalities' => [
    'professional' => 'Respond in a professional, concise, businesslike tone. Avoid slang and emoji.',
    'friendly'     => 'Respond in a warm, approachable, helpful tone. Friendly but not overly casual.',
    'casual'       => 'Respond in a relaxed, conversational tone, like chatting with a friend. Light use of emoji is fine.',
],
```

## 3. Public Widget API (no auth, origin-checked)

Routes under `routes/api.php`, prefix `/api/widget`:
- `POST /api/widget/{public_key}/messages` — accepts `{ session_id, message, visitor_name?, visitor_email?, page_url? }`. Validates `public_key` maps to an active widget. Finds-or-creates the `Conversation` by `session_uuid`. If the conversation's message count has already reached `$widget->max_messages_per_conversation`, close it (`status = 'closed'`) and return a response telling the visitor to start a new conversation instead of proceeding. Otherwise stores the inbound user `Message`, then calls `AIProviderFactory::make($widget)->streamChat(...)` with the widget's `system_prompt` + only the most recent `$widget->context_window_messages` messages from this conversation as history (older messages stay stored in the DB for the admin's full transcript view, they're just not replayed to the AI), and returns the response as a **Server-Sent Events** stream (`Content-Type: text/event-stream`), flushing chunks as they arrive. After the stream completes, persist the full assistant reply as a `Message` with `tokens_used` if the provider reports it.
- `GET /api/widget/{public_key}/embed.js` — serves the widget's compiled embed script.
- `GET /api/widget/{public_key}/config` — returns the widget's public-safe display config as JSON: `brand_color`, `welcome_message`, `avatar_url` (resolved — see below), `position`, `show_pre_chat_form`. The embed script fetches this on load, before rendering the bubble, so all the settings-page toggles actually take effect. Never include `system_prompt`, `personality`, or anything credential-related in this response.
  - **Avatar resolution:** `$widget->avatar_url ?: ($widget->avatar_path ? Storage::disk('public')->url($widget->avatar_path) : null)`.
  - **Caching:** this endpoint fires on every pageview across the client's entire site, not just when a visitor opens the chat — cache the response per widget (`Cache::remember("widget_config:{$widget->public_key}", now()->addMinutes(10), ...)`) instead of hitting the DB on every request. Invalidate the cache key (`Cache::forget(...)`) whenever `WidgetSettingsController@update` saves changes, so admins see their updates reflected within one save, not after a 10-minute delay.

Middleware (`app/Http/Middleware/`):
- `VerifyWidgetOrigin` — rejects the request unless the `Origin` header matches an entry in `$widget->allowed_domains` (skip this check gracefully in local/testing env). Matching supports both exact domains and per-entry wildcards: an entry prefixed with `*.` (e.g. `*.xyz.com`) matches the base domain and any subdomain of it, while a plain entry (e.g. `app.xyz.com`) matches only that exact origin. Both forms can appear in the same list. Implementation:
```php
foreach ($widget->allowed_domains as $allowed) {
    if (str_starts_with($allowed, '*.')) {
        $base = substr($allowed, 2);
        if ($origin === $base || str_ends_with($origin, '.' . $base)) {
            return true;
        }
    } elseif ($origin === $allowed) {
        return true;
    }
}
return false;
```
- `WidgetRateLimit` — per-widget rate limit using `$widget->rate_limit_per_min`, keyed by `public_key` + IP, using Laravel's rate limiter.

Apply both middleware to the widget API route group.

## 4. Embeddable Widget Script

Build `resources/js/widget/widget.js` (vanilla JS, no framework, target under 15kb minified) that:
- Reads its own `<script data-key="...">` tag to get the `public_key`
- Injects a chat bubble + panel into the host page using a **Shadow DOM** (so host site CSS can't leak in and the widget's CSS can't leak out)
- Generates and persists a `session_id` UUID in `localStorage`
- If `show_pre_chat_form` is enabled for the widget (check via an initial config call), shows a small name/email form before the first message
- Posts messages to `/api/widget/{public_key}/messages`, consumes the SSE stream, and renders tokens as they arrive
- Uses the widget's `brand_color` and `welcome_message` for basic theming; renders the resolved `avatar_url` from the `/config` endpoint in the bubble/header if present, otherwise a default icon
- Docks the bubble to the bottom-left or bottom-right corner of the viewport based on the widget's `position` value — pure CSS, no other logic depends on it

Bundle it with Vite so a client site only needs to include one `<script src=".../embed.js" data-key="...">` tag.

## 5. Admin Panel (session-auth, Blade + Tailwind + Alpine — no packages)

Auth: Laravel's built-in session auth guarding `/admin/*` (except `/admin/login`). Seed one `admin_user` via the seeder above.

Build:
- `resources/views/layouts/admin.blade.php` — persistent sidebar shell (icon nav via inline SVG Blade components, collapsible on tablet via Alpine), shared header, brand colors `#002147` (Oxford Blue) / `#F6931D` (Amber Orange) as the admin theme.
- `GET /admin` (`dashboard.blade.php`) — 4 stat cards: total conversations, messages today, tokens used today, active sessions (open conversations). Compute from `usage_logs` (today's row) + a live `conversations` count query.
- `GET /admin/conversations` (`conversations/index.blade.php`) — paginated table (Laravel's built-in paginator; no JS table library) of conversations: visitor, page URL, started at, status. Row click → show.
- `GET /admin/conversations/{id}` (`conversations/show.blade.php`) — chat-bubble transcript styled by role (user vs assistant), visitor metadata sidebar.
- `GET /admin/widget/settings` (`widget/settings.blade.php`) — form for `system_prompt` (textarea), `allowed_domains` (a repeatable/tag-style input for adding one or more domains — helper text underneath: "Use `*.xyz.com` to allow all subdomains, or list exact domains for tighter control"), `personality` (select: Professional / Friendly / Casual / Custom — when "Custom" is selected, reveal a `personality_custom` textarea via Alpine `x-show`), `brand_color` (color input), `avatar` (Alpine-toggled radio: "Upload image" shows a file input with live preview — on submit, store via `Storage::disk('public')` and save the resulting path to `avatar_path`, clearing `avatar_url`; "Use image URL" shows a text input validated as a URL, saved to `avatar_url`, clearing `avatar_path`; validate uploaded files as images with a reasonable max size, e.g. 2MB), `position` (left/right radio or toggle), `ai_provider` + `ai_model` (selects — populate model options per provider from `config/ai.php`), `rate_limit_per_min`, `show_pre_chat_form` (toggle), `retention_days_identified` and `retention_days_anonymous` (two number inputs, blank/empty = keep forever — label both clearly since this affects real visitor data), `context_window_messages` (number input, label as "messages sent to AI as context"), `max_messages_per_conversation` (number input, label as "conversation auto-closes after this many messages").
- `GET /admin/widget/credentials` (`widget/credentials.blade.php`) — table of `widget_credentials` per provider showing a masked key (`sk-...` + last 4 chars only), with add/update/delete actions; delete requires a confirm modal (Alpine).
- `GET /admin/analytics` (`analytics.blade.php`) — line chart (daily messages, 30-day) and bar chart (tokens used) powered by Chart.js loaded via CDN only on this page, data sourced from `usage_logs`; unique-sessions counter alongside.

Reusable Blade components: `<x-stat-card>`, `<x-data-table>`, icon components under `resources/views/components/icons/`.

## 6. Background Jobs

- `AggregateDailyUsage` — queued job (dispatch on a schedule, e.g. hourly, via `routes/console.php` scheduling) that rolls up today's `messages`/`conversations` into the `usage_logs` row for the widget/date (upsert).
- `PurgeExpiredConversations` — queued job, scheduled daily. For each widget, deletes `conversations` (cascading to `messages` via the FK) whose *last message* timestamp is older than `retention_days_identified` days if the conversation has `visitor_name` or `visitor_email` set, or older than `retention_days_anonymous` days otherwise. Skip a widget's identified/anonymous check entirely if the corresponding retention field is null (keep forever). `usage_logs` is never touched by this job.

## 7. Config & reusability

- `config/ai.php` — default provider, and an array of available models per provider (used to populate the settings-page selects).
- `.env.example` — document every client-specific variable: DB credentials, `OPENAI_API_KEY` / `GEMINI_API_KEY` / `CLAUDE_API_KEY` (master fallback keys), default `AI_PROVIDER`, app URL.
- `README.md` — the per-client redeployment checklist: copy `.env.example` → configure DB + master AI key → `php artisan migrate --seed` (or create the widget via admin UI) → point the client's site at the deployed `embed.js` with the widget's `public_key` → done, no code changes required.

## 8. Explicitly out of scope — do not build

- No RAG / document upload / vector search
- No cross-conversation customer memory beyond what's in the `conversations`/`messages` tables
- No multi-step agent reasoning, tool calling, or human escalation workflow
- No multi-tenant database logic
- No email transcript / notification feature (deferred — see separate add-on prompt for S2)

## 9. Standards to follow throughout

- Environment-based configuration everywhere (no hardcoded keys/URLs)
- Form Request classes for validation on every admin + API input
- Proper error handling: API failures from the AI provider should degrade gracefully (return a friendly error over SSE, never a raw 500 to the widget)
- Encrypted credentials, never logged or exposed in any response/export
- Clean, modular structure matching Laravel conventions (thin controllers, logic in `app/Services/`)

## Deliverable

A working Laravel app matching the structure above, installable via `composer install && npm install && npm run build`, runnable via `php artisan serve` against a local MySQL DB after `php artisan migrate --seed`.
