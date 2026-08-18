# AI Customer Support Chat Widget

Production-ready, reusable single-tenant Laravel template for embedding an AI-powered support chat widget on any website.

## 🚀 Features

- **Embeddable Chat Widget**: Vanilla JS (<15KB) with Shadow DOM encapsulation to prevent style leakages.
- **Multi-Provider AI Engine**: OpenAI (GPT-4o/Mini), Google Gemini (2.0/2.5 Flash), and Anthropic Claude (Sonnet 4/Haiku) support.
- **Real-Time Streaming**: Server-Sent Events (SSE) stream AI responses incrementally.
- **Admin Control Panel**: Blade + Tailwind + Alpine.js admin dashboard to manage system prompts, brand colors, avatar images/URLs, rate limits, domain allowlists, and key credentials.
- **Security**: Encrypted per-widget API keys, origin matching (`*.subdomain.com` wildcards + exact match), and per-IP rate limiting.
- **Analytics & Transcripts**: Usage charts (Chart.js), token tracking, and full transcript history viewer.
- **Automated Data Retention**: Scheduled job purges expired identified vs. anonymous visitor chats according to customizable retention windows.

---

## 📋 Per-Client Deployment Checklist

1. **Clone repository & install dependencies**:
   ```bash
   composer install --no-dev
   npm install
   ```

2. **Configure environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Set your MySQL credentials and master AI provider key (`OPENAI_API_KEY`, `GEMINI_API_KEY`, or `CLAUDE_API_KEY`) in `.env`.

3. **Run database migrations & seed demo data**:
   ```bash
   php artisan migrate --seed
   ```
   *Creates a demo admin (`admin@example.com`) with a **randomly generated password printed to the console** and a demo widget. Change the password immediately after first login.*

4. **Build assets**:
   ```bash
   npm run build
   ```

5. **Link storage**:
   ```bash
   php artisan storage:link
   ```

6. **Embed the widget on client site**:
   In the admin panel under **Dashboard**, copy the generated script snippet and add it to your website's HTML:
   ```html
   <script src="https://your-domain.com/api/widget/{PUBLIC_KEY}/embed.js" data-key="{PUBLIC_KEY}"></script>
   ```

7. **Run local dev server**:
   ```bash
   php artisan serve
   ```
