# B1 — AI Customer Support Chat Widget
## Technical Architecture & Database Schema (v1)

---

## 1. Architecture Overview

**Core design constraint:** this is a template redeployed per client (one Laravel instance = one client), not a multi-tenant SaaS. Reusability comes from config, not from a shared multi-tenant DB. This keeps the codebase simple, keeps each client's data fully isolated (important for a Fiverr buyer who wants "their own system"), and avoids the extra complexity of tenant scoping on every query. If you later want a hosted SaaS version, S2/P1 are better places to introduce multi-tenancy — flagged as a "v2" note below.

### 1.1 Components

```
┌─────────────────────────┐
│  Embed Script (JS)      │  <script src="widget.js" data-key="...">
│  - injects chat bubble   │  Vanilla JS, no framework, <15kb gzipped
│  - opens iframe/shadow   │  Loaded on ANY client website
│  DOM widget UI            │
└───────────┬──────────────┘
            │ HTTPS (fetch + SSE)
            ▼
┌─────────────────────────┐
│  Laravel API              │
│  - /api/widget/*  (public,│  Rate-limited, CORS-scoped to
│    signed token auth)     │  registered domain only
│  - /admin/*  (session auth│  Filament or Blade+Livewire
│    for dashboard)         │  admin panel
└───────────┬──────────────┘
            │
   ┌────────┼─────────┐
   ▼        ▼         ▼
┌──────┐ ┌───────┐ ┌────────────┐
│MySQL │ │ Queue │ │ AI Provider │
│      │ │(Redis)│ │ Adapter     │──▶ OpenAI / Gemini / Claude
└──────┘ └───────┘ └────────────┘
```

### 1.2 Request flow (a chat message)

1. Visitor types a message in the embedded widget.
2. Widget JS POSTs to `/api/widget/{public_key}/messages` with the message + `session_id` (a client-side UUID stored in `localStorage`, not a cookie — avoids CORS/cookie issues on third-party sites).
3. Laravel validates the `public_key` (maps to a `widgets` row), checks the request `Origin` header against `allowed_domains`, and checks rate limits.
4. Laravel loads the conversation (or creates one), checks it hasn't hit `max_messages_per_conversation` (if it has, closes it and prompts the visitor to start a new one instead of proceeding), stores the inbound message, then calls the **AI Provider Adapter** with only the most recent `context_window_messages` messages from this conversation as history.
5. Response streams back to the client via **Server-Sent Events** (SSE) — simplest reliable streaming transport for a cross-domain embeddable widget (WebSockets need extra infra and don't add value here).
6. Assistant message is persisted once the stream completes; token usage is logged.

### 1.3 AI Provider Adapter (the reusability core)

A single interface, one implementation per provider, selected via `.env`:

```php
interface AIProvider {
    public function streamChat(array $messages, array $options): Generator;
}

class OpenAIProvider implements AIProvider {}
class GeminiProvider implements AIProvider {}
class ClaudeProvider implements AIProvider {}
```

`AIProviderFactory::make()` resolves the active provider from a `settings` DB row (editable in the admin panel) rather than only `.env`, so a client can switch providers or paste in their own API key without a redeploy. `.env` holds only the *default/fallback* provider and Anthropic/OpenAI/Google master keys if you're managing billing on their behalf.

### 1.4 Why this shape

| Decision | Reason |
|---|---|
| SSE instead of WebSockets | One-directional streaming is all a chat widget needs; SSE works over plain HTTPS, survives corporate proxies better, and needs zero extra server infra (no Pusher/Soketi required unless you want it). |
| Queue (Redis) for logging/usage, not for the chat response itself | The reply must be synchronous+streamed for UX; usage aggregation is a fire-and-forget job. |
| Public API keyed by `public_key`, not client auth | The widget runs on the *visitor's* browser on the *client's* site — there's no user login. Origin allowlisting + rate limiting is the security boundary. |
| `allowed_domains` supports per-entry wildcards (`*.xyz.com`) alongside exact domains | A client's widget often needs to run on more than one subdomain (`app.xyz.com`, a staging environment, etc). Exact-match-only would force the admin to know and list every subdomain up front, and a global "wildcard mode" toggle can't express "lock down this one, open up that one" in the same list — per-entry syntax gives full control without a second setting. |
| Settings table over pure `.env` | Lets the admin panel change AI provider, system prompt, brand color, and business hours without touching the server. |

---

## 2. Database Schema (MySQL)

```sql
-- Admin users (the CLIENT's staff who manage the widget, not end visitors)
CREATE TABLE admin_users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120)        NOT NULL,
    email           VARCHAR(190)        NOT NULL UNIQUE,
    password        VARCHAR(255)        NOT NULL,
    role            ENUM('owner','agent') DEFAULT 'agent',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);

-- One widget per install by default; table kept plural/ID-based
-- so a single codebase COULD host >1 widget per client later (v2 multi-tenant path)
CREATE TABLE widgets (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_key          CHAR(32)         NOT NULL UNIQUE,      -- embedded in <script data-key>
    name                VARCHAR(120)     NOT NULL,
    allowed_domains     JSON             NOT NULL,             -- ["clientsite.com","app.clientsite.com","*.staging.clientsite.com"]
    brand_color         VARCHAR(7)       DEFAULT '#002147',
    welcome_message     VARCHAR(500)     DEFAULT 'Hi! How can I help you today?',
    system_prompt       TEXT             NOT NULL,             -- business context / tone / rules
    ai_provider         ENUM('openai','gemini','claude')  DEFAULT 'openai',
    ai_model            VARCHAR(60)      DEFAULT 'gpt-4o-mini',
    is_active           BOOLEAN          DEFAULT TRUE,
    rate_limit_per_min  SMALLINT UNSIGNED DEFAULT 20,
    show_pre_chat_form  BOOLEAN          DEFAULT FALSE,       -- off by default; toggle in admin settings
    personality         ENUM('professional','friendly','casual','custom') DEFAULT 'friendly',
    personality_custom  TEXT             NULL,                -- used only when personality = 'custom'
    avatar_path         VARCHAR(255)     NULL,                -- storage path for uploaded avatar image
    avatar_url          VARCHAR(500)     NULL,                -- external image URL, alternative to upload
    position             ENUM('left','right') DEFAULT 'right',
    retention_days_identified  SMALLINT UNSIGNED NULL DEFAULT 30,   -- conversations with visitor_name/visitor_email; null = keep forever
    retention_days_anonymous   SMALLINT UNSIGNED NULL DEFAULT 50,   -- conversations with neither; null = keep forever
    context_window_messages    SMALLINT UNSIGNED DEFAULT 10,        -- how many recent messages are replayed to the AI per request
    max_messages_per_conversation SMALLINT UNSIGNED DEFAULT 50,     -- conversation auto-closes once this many stored messages is hit
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL
);

-- Encrypted per-widget provider credentials (Laravel encrypted cast)
-- kept separate from widgets so it's excluded from any debug/export dump
CREATE TABLE widget_credentials (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    widget_id       BIGINT UNSIGNED NOT NULL,
    provider        ENUM('openai','gemini','claude') NOT NULL,
    api_key_enc     TEXT             NOT NULL,          -- Laravel Crypt::encryptString()
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    FOREIGN KEY (widget_id) REFERENCES widgets(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_widget_provider (widget_id, provider)
);

-- Anonymous visitor sessions (identified by client-side UUID, no PII required)
CREATE TABLE conversations (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    widget_id       BIGINT UNSIGNED NOT NULL,
    session_uuid    CHAR(36)         NOT NULL,
    visitor_name    VARCHAR(120)     NULL,       -- optional, if pre-chat form is enabled
    visitor_email   VARCHAR(190)     NULL,
    page_url        VARCHAR(500)     NULL,       -- page the chat was opened from
    status          ENUM('open','closed') DEFAULT 'open',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    FOREIGN KEY (widget_id) REFERENCES widgets(id) ON DELETE CASCADE,
    INDEX idx_session (session_uuid)
);

CREATE TABLE messages (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id     BIGINT UNSIGNED NOT NULL,
    role                ENUM('user','assistant','system') NOT NULL,
    content             MEDIUMTEXT       NOT NULL,
    tokens_used         INT UNSIGNED     NULL,
    created_at          TIMESTAMP NULL,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    INDEX idx_conversation (conversation_id, created_at)
);

-- Daily rollups for the admin dashboard (populated by a queued job, not on every request)
CREATE TABLE usage_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    widget_id       BIGINT UNSIGNED NOT NULL,
    date            DATE             NOT NULL,
    message_count   INT UNSIGNED     DEFAULT 0,
    tokens_used     INT UNSIGNED     DEFAULT 0,
    unique_sessions INT UNSIGNED     DEFAULT 0,
    FOREIGN KEY (widget_id) REFERENCES widgets(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_widget_date (widget_id, date)
);
```

**Notes**
- `widget_credentials` is separate from `widgets` purely so API keys never get pulled in accidentally by an eager-loaded `Widget::with(...)` call or an admin export.
- No PII is required to start a conversation — `visitor_email`/`visitor_name` are only populated if you turn on an optional pre-chat form, keeping the base template usable in regions with strict data rules.
- `usage_logs` is denormalized on purpose: the admin dashboard should never run `COUNT()` over raw `messages` at read time once a client has months of history.
- `personality` and `system_prompt` are kept as separate fields on purpose: `system_prompt` holds business-specific facts/rules, `personality` (+`personality_custom` when set to "custom") holds tone/response style. This lets a non-technical admin pick a tone from a dropdown instead of having to write prompt-engineering text themselves. At request time the app composes the final system message as `[preset tone text or personality_custom] + "\n\n" + system_prompt`. The three preset tone strings (professional/friendly/casual) live in `config/ai.php`, not the database.
- Avatar supports two sources: `avatar_path` (uploaded file, resolved via `Storage::disk('public')->url()`) or `avatar_url` (an external image link, e.g. the client's own hosted logo) — only one is populated at a time; saving one from the settings form clears the other. Resolution order at read time: `avatar_url` if set, else `avatar_path` resolved to a storage URL, else null (embed script falls back to a default icon).
- `position` only affects the embed script's CSS (which corner the bubble docks to); no backend logic depends on it.
- **Domain matching:** `allowed_domains` entries are matched exactly by default (`app.xyz.com` only matches `app.xyz.com`, not `xyz.com` or other subdomains). An entry prefixed with `*.` matches that domain and all its subdomains (`*.xyz.com` matches `xyz.com`, `app.xyz.com`, `blog.xyz.com`, etc). Both forms can be mixed freely in the same list — e.g. `["xyz.com", "*.staging.xyz.com"]` locks the main domain down exactly while opening the whole staging environment.
- **Retention** is split by whether a conversation is identified (has `visitor_name`/`visitor_email` — real personal data, shorter default window) vs. anonymous (neither — lower privacy risk, longer default window). Both are `null`-able meaning "keep forever," but that's a conscious admin choice, not the shipped default, since this template goes to clients in different jurisdictions and unlimited retention of identified conversations is a real compliance exposure the admin should decide on deliberately, not inherit silently. A daily scheduled job (`PurgeExpiredConversations`) deletes `conversations` (cascading to `messages` via the FK) past the applicable threshold for that conversation, measured from the *last message's* timestamp, not the conversation's creation date — so an actively-referenced conversation isn't deleted mid-use. `usage_logs` is unaffected — it's aggregate, PII-free counts, fine to keep indefinitely for analytics.
- **`context_window_messages`** governs in-session memory only — how many of the most recent messages in the *current* conversation get replayed to the AI on each request. This is not cross-conversation memory (recognizing a returning visitor from a past session) — that's explicitly out of scope for B1 (see S2).
- **`max_messages_per_conversation`** is a hard ceiling on stored messages per conversation (abuse/spam guard + bounded row growth). Once hit, the conversation auto-closes (`status = 'closed'`) and the widget prompts the visitor to start a new conversation rather than silently dropping messages.
- **`GET /api/widget/{public_key}/config`** is the endpoint the embed script calls on load to get `brand_color`, `welcome_message`, `avatar_url` (resolved), `position`, and `show_pre_chat_form` — never `system_prompt`, `personality`, or anything credential-related. Because this fires on every pageview across the client's entire site (not just when a visitor opens the chat), the response is cached per widget (`Cache::remember`, ~10 min) rather than hitting the DB every time, with the cache invalidated whenever the widget's settings are saved from the admin panel.

---

## 3. Feature Scope (MVP for Week 1)

**In scope:**
- Embeddable widget (vanilla JS, single `<script>` tag, Shadow DOM to avoid CSS collisions with host site)
- Streaming AI responses (SSE) via OpenAI/Gemini/Claude adapter
- Conversation + message persistence, resumable within the same browser session
- Admin panel: widget settings (system prompt, brand color, provider, model), conversation viewer, basic usage dashboard
- Origin allowlisting + per-widget rate limiting
- Encrypted, swappable API keys per widget

**Explicitly out of scope for B1** (these are what differentiate S1/S2/P1 — don't scope-creep into them):
- Document-grounded answers / RAG (→ S1)
- Persistent cross-conversation customer memory (→ S2)
- Multi-step reasoning, tool calling, human escalation workflow (→ P1)

---

## 4. Admin Panel Design (Blade + Tailwind, no package)

Built as a standard Laravel Blade admin — session-guarded `/admin/*` routes, no Filament/Nova/Bootstrap. Layout is a persistent sidebar shell with a `<x-admin-layout>` Blade component wrapping each page, so every screen shares nav, header, and transition styling from one place.

**Pages / routes**

| Route | Purpose | Key UI elements |
|---|---|---|
| `GET /admin/login` | Session auth | Centered card, brand color accent |
| `GET /admin` (dashboard) | At-a-glance health | 4 stat cards (total conversations, messages today, tokens used today, active sessions right now) pulled from `usage_logs` + a live count on `conversations.status = 'open'` |
| `GET /admin/conversations` | List + drill-in | Paginated table (visitor, page URL, started, status), row click → thread view |
| `GET /admin/conversations/{id}` | Thread view | Chat-bubble transcript (user vs assistant styling), visitor metadata sidebar |
| `GET /admin/widget/settings` | Widget config | Form: system prompt (textarea), allowed domains (repeatable input, supports `*.xyz.com` wildcards alongside exact domains — helper text explains the syntax), personality (select: Professional/Friendly/Casual/Custom, with a conditional textarea for custom tone text shown only when "Custom" is selected), brand color (color picker), avatar (radio: Upload image / Use image URL — file input with preview or URL text input shown conditionally, optional either way), widget position (left/right toggle), AI provider (select), model (select, options depend on provider), rate limit, pre-chat form toggle, retention days for identified/anonymous conversations (two number inputs, blank = keep forever), context window size (messages replayed to the AI per request), max messages per conversation (auto-close threshold) |
| `GET /admin/widget/credentials` | Key management | Table of providers with masked keys (`sk-...ab12`), add/update/delete; delete requires confirm modal |
| `GET /admin/analytics` | Usage trends | Line chart (daily messages, 30-day), bar chart (tokens used), unique sessions counter — powered by `usage_logs` |

**Frontend approach**
- Tailwind only, using the existing brand tokens (Oxford Blue `#002147` / Amber Orange `#F6931D`) as the default admin theme, overridable per-widget in settings for the *visitor-facing* widget bubble only — the admin shell itself stays on one consistent brand so it still feels like "your" product across every client deployment.
- Sidebar: icon set via Blade SVG components (no icon font dependency) — collapses to icon-only on tablet widths.
- Data tables: server-side pagination via Laravel's built-in paginator, no JS table library needed.
- Charts: Chart.js loaded via CDN for the analytics page only — kept out of the base bundle for every other admin page.
- Transitions: Alpine.js (already a Laravel-ecosystem default, no build step) for sidebar collapse, modal open/close, and toast notifications — avoids pulling in a full JS framework for what's a handful of interactive bits.

---

## 5. Folder Structure

```
b1-ai-support-widget/
├── app/
│   ├── Contracts/
│   │   └── AIProvider.php
│   ├── Services/
│   │   └── AI/
│   │       ├── AIProviderFactory.php
│   │       ├── OpenAIProvider.php
│   │       ├── GeminiProvider.php
│   │       └── ClaudeProvider.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Widget/
│   │   │   │   ├── ChatController.php        (public API, streaming endpoint)
│   │   │   │   └── EmbedController.php        (serves widget.js)
│   │   │   └── Admin/
│   │   │       ├── WidgetSettingsController.php
│   │   │       └── ConversationController.php
│   │   ├── Middleware/
│   │   │   ├── VerifyWidgetOrigin.php
│   │   │   └── WidgetRateLimit.php
│   │   └── Requests/
│   ├── Models/
│   │   ├── Widget.php
│   │   ├── WidgetCredential.php
│   │   ├── Conversation.php
│   │   ├── Message.php
│   │   └── UsageLog.php
│   └── Jobs/
│       ├── AggregateDailyUsage.php
│       └── PurgeExpiredConversations.php
├── database/
│   ├── migrations/
│   └── seeders/
│       └── DemoWidgetSeeder.php     -- lets you demo the template instantly
├── resources/
│   ├── js/widget/                  -- the embeddable script, built separately
│   │   ├── widget.js
│   │   └── widget.css
│   └── views/
│       ├── layouts/
│       │   └── admin.blade.php      -- sidebar shell, shared header, Alpine setup
│       ├── components/
│       │   ├── stat-card.blade.php
│       │   ├── data-table.blade.php
│       │   └── icons/                -- inline SVG icon components
│       └── admin/
│           ├── dashboard.blade.php
│           ├── conversations/
│           │   ├── index.blade.php
│           │   └── show.blade.php
│           ├── widget/
│           │   ├── settings.blade.php
│           │   └── credentials.blade.php
│           └── analytics.blade.php
├── routes/
│   ├── api.php      -- /api/widget/*
│   └── web.php       -- /admin/*
├── config/
│   └── ai.php         -- default provider, model list per provider
└── .env.example        -- documents every client-specific variable
```

**Per-client reconfiguration checklist** (the "minimal changes" promise): copy `.env.example`, set DB creds + default AI provider + master API key, run migrations + `DemoWidgetSeeder` (or create the widget row via admin UI), point the client's DNS/embed script at the new deployment, done. No code changes required.

---

## Planning status

Architecture, database schema, feature scope, folder structure, and admin panel design are now locked for B1.
