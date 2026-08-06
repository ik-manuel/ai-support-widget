/**
 * AI Support Widget — Embeddable Chat Script
 *
 * Reads data-key from its own <script> tag, injects a Shadow DOM chat bubble + panel,
 * fetches config, handles SSE streaming, and supports pre-chat forms.
 *
 * Target: < 15kb minified.
 */
(function () {
  'use strict';

  // ─── Find our script tag and extract config ────────────────────────
  const scriptTag = document.currentScript || document.querySelector('script[data-key]');
  if (!scriptTag) {
    console.error('AI Widget: Could not find script tag with data-key attribute.');
    return;
  }

  const DEBUG = scriptTag.getAttribute('data-debug') === 'true';
  const debugLog = (...args) => DEBUG && console.log(...args);
  const debugWarn = (...args) => DEBUG && console.warn(...args);

  const PUBLIC_KEY = scriptTag.getAttribute('data-key');
  if (!PUBLIC_KEY) {
    console.error('AI Widget: data-key attribute is missing or empty.');
    return;
  }
  
  debugLog('AI Widget: Initializing with key', PUBLIC_KEY);

  const BASE_URL = scriptTag.getAttribute('data-url') || scriptTag.src.replace(/\/api\/widget\/.*$/, '').replace(/\/build\/widget\.js.*$/, '');

  // ─── Session management ────────────────────────────────────────────
  const STORAGE_KEY = `ai_widget_session_${PUBLIC_KEY}`;

  function getSessionId() {
    let id = localStorage.getItem(STORAGE_KEY);
    if (!id) {
      id = crypto.randomUUID();
      localStorage.setItem(STORAGE_KEY, id);
    }
    return id;
  }

  function resetSession() {
    const id = crypto.randomUUID();
    localStorage.setItem(STORAGE_KEY, id);
    return id;
  }

  // ─── Widget styles (injected into Shadow DOM) ──────────────────────
  const WIDGET_CSS = `
    :host {
      all: initial;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      font-size: 14px;
      line-height: 1.5;
      color: #1a1a1a;
    }

    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    .ai-widget-bubble {
      position: fixed;
      bottom: 20px;
      z-index: 2147483647;
      width: 60px;
      height: 60px;
      border-radius: 50%;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      border: none;
      outline: none;
    }

    .ai-widget-bubble:hover {
      transform: scale(1.08);
      box-shadow: 0 6px 24px rgba(0, 0, 0, 0.2);
    }

    .ai-widget-bubble.right { right: 20px; }
    .ai-widget-bubble.left { left: 20px; }

    .ai-widget-bubble svg {
      width: 28px;
      height: 28px;
      fill: #fff;
    }

    .ai-widget-bubble .bubble-avatar {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      object-fit: cover;
    }

    /* ─── Chat Panel ────────────────────────────────────── */
    .ai-widget-panel {
      position: fixed;
      bottom: 90px;
      z-index: 2147483647;
      width: 380px;
      max-width: calc(100vw - 32px);
      height: 520px;
      max-height: calc(100vh - 120px);
      border-radius: 16px;
      background: #fff;
      box-shadow: 0 8px 40px rgba(0, 0, 0, 0.15);
      display: flex;
      flex-direction: column;
      overflow: hidden;
      opacity: 0;
      transform: translateY(20px) scale(0.95);
      pointer-events: none;
      transition: opacity 0.25s ease, transform 0.25s ease;
    }

    .ai-widget-panel.open {
      opacity: 1;
      transform: translateY(0) scale(1);
      pointer-events: auto;
    }

    .ai-widget-panel.right { right: 20px; }
    .ai-widget-panel.left { left: 20px; }

    /* ─── Header ────────────────────────────────────────── */
    .ai-widget-header {
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      color: #fff;
      flex-shrink: 0;
    }

    .ai-widget-header-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      object-fit: cover;
      flex-shrink: 0;
    }

    .ai-widget-header-icon {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.2);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .ai-widget-header-icon svg {
      width: 20px;
      height: 20px;
      fill: #fff;
    }

    .ai-widget-header-text {
      flex: 1;
    }

    .ai-widget-header-title {
      font-size: 15px;
      font-weight: 600;
    }

    .ai-widget-header-subtitle {
      font-size: 12px;
      opacity: 0.85;
    }

    .ai-widget-close {
      background: none;
      border: none;
      color: #fff;
      cursor: pointer;
      padding: 4px;
      border-radius: 6px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.15s ease;
    }

    .ai-widget-close:hover {
      background: rgba(255, 255, 255, 0.15);
    }

    .ai-widget-close svg {
      width: 20px;
      height: 20px;
      fill: #fff;
    }

    /* ─── Messages ──────────────────────────────────────── */
    .ai-widget-messages {
      flex: 1;
      overflow-y: auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ai-widget-messages::-webkit-scrollbar {
      width: 5px;
    }

    .ai-widget-messages::-webkit-scrollbar-track {
      background: transparent;
    }

    .ai-widget-messages::-webkit-scrollbar-thumb {
      background: #d0d0d0;
      border-radius: 3px;
    }

    .ai-widget-msg {
      max-width: 85%;
      padding: 10px 14px;
      border-radius: 14px;
      font-size: 14px;
      line-height: 1.5;
      word-wrap: break-word;
      white-space: pre-wrap;
    }

    .ai-widget-msg.user {
      align-self: flex-end;
      color: #fff;
      border-bottom-right-radius: 4px;
    }

    .ai-widget-msg.assistant {
      align-self: flex-start;
      background: #f0f0f0;
      color: #1a1a1a;
      border-bottom-left-radius: 4px;
    }

    .ai-widget-msg.welcome {
      align-self: flex-start;
      background: #f0f0f0;
      color: #1a1a1a;
      border-bottom-left-radius: 4px;
    }

    .ai-widget-msg.error {
      align-self: center;
      background: #fee;
      color: #c00;
      font-size: 13px;
      text-align: center;
      max-width: 90%;
    }

    /* Typing indicator */
    .ai-widget-typing {
      display: flex;
      gap: 4px;
      padding: 12px 16px;
      align-self: flex-start;
      background: #f0f0f0;
      border-radius: 14px;
      border-bottom-left-radius: 4px;
    }

    .ai-widget-typing span {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #999;
      animation: typing 1.2s ease-in-out infinite;
    }

    .ai-widget-typing span:nth-child(2) { animation-delay: 0.15s; }
    .ai-widget-typing span:nth-child(3) { animation-delay: 0.3s; }

    @keyframes typing {
      0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
      30% { transform: translateY(-4px); opacity: 1; }
    }

    /* ─── Input Area ────────────────────────────────────── */
    .ai-widget-input-area {
      padding: 12px 16px;
      border-top: 1px solid #eee;
      display: flex;
      gap: 8px;
      align-items: flex-end;
      flex-shrink: 0;
    }

    .ai-widget-input {
      flex: 1;
      border: 1px solid #ddd;
      border-radius: 12px;
      padding: 10px 14px;
      font-size: 14px;
      font-family: inherit;
      resize: none;
      outline: none;
      max-height: 100px;
      line-height: 1.4;
      transition: border-color 0.15s ease;
    }

    .ai-widget-input:focus {
      border-color: var(--brand-color, #002147);
    }

    .ai-widget-input::placeholder {
      color: #999;
    }

    .ai-widget-send {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      transition: opacity 0.15s ease;
    }

    .ai-widget-send:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .ai-widget-send svg {
      width: 18px;
      height: 18px;
      fill: #fff;
    }

    /* ─── Pre-chat Form ─────────────────────────────────── */
    .ai-widget-prechat {
      padding: 24px 20px;
      display: flex;
      flex-direction: column;
      gap: 14px;
      flex: 1;
      justify-content: center;
    }

    .ai-widget-prechat h3 {
      font-size: 16px;
      font-weight: 600;
      color: #333;
      margin-bottom: 4px;
    }

    .ai-widget-prechat p {
      font-size: 13px;
      color: #666;
      margin-bottom: 8px;
    }

    .ai-widget-prechat label {
      font-size: 13px;
      font-weight: 500;
      color: #555;
    }

    .ai-widget-prechat input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 14px;
      font-family: inherit;
      outline: none;
      transition: border-color 0.15s;
    }

    .ai-widget-prechat input:focus {
      border-color: var(--brand-color, #002147);
    }

    .ai-widget-prechat-submit {
      padding: 10px 20px;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: opacity 0.15s;
      margin-top: 4px;
    }

    .ai-widget-prechat-submit:hover {
      opacity: 0.9;
    }

    /* ─── 5 px padding ─── */
    .ml-4 {margin-left: 4px}

    /* ─── Powered By ────────────────────────────────────── */
    .ai-widget-powered {
      text-align: center;
      padding: 6px;
      margin-bottom: 10px;
      font-size: 11px;
      color: #aaa;
      flex-shrink: 0;
    }
  `;

  // ─── SVG Icons ─────────────────────────────────────────────────────
  const ICONS = {
    chat: '<svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.17L4 17.17V4h16v12z"/><path d="M7 9h2v2H7zm4 0h2v2h-2zm4 0h2v2h-2z"/></svg>',
    close: '<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>',
    send: '<svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>',
    bot: '<svg viewBox="0 0 24 24"><path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1.17A7 7 0 0 1 14 22h-4a7 7 0 0 1-6.83-3H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2zm-4 13a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>',
    // Simple green circle indicating online status
    online: '<svg viewBox="0 0 10 10" width="10" height="10"><circle cx="5" cy="5" r="5" fill="#0f0"/></svg>',
  };

  // ─── Widget Class ──────────────────────────────────────────────────
  class AIWidget {
    constructor(publicKey, baseUrl) {
      this.publicKey = publicKey;
      this.baseUrl = baseUrl;
      this.sessionId = getSessionId();
      this.isOpen = false;
      this.isSending = false;
      this.config = {};
      this.preChatCompleted = false;
      this.visitorName = null;
      this.visitorEmail = null;

      this.init();
    }

    async init() {
      debugLog('AI Widget: init start');
      await this.fetchConfig();
      debugLog('AI Widget: config loaded', this.config);
      this.createWidget();
    }

    async fetchConfig() {
      try {
        debugLog('AI Widget: fetching config from', `${this.baseUrl}/api/widget/${this.publicKey}/config`);
        const res = await fetch(`${this.baseUrl}/api/widget/${this.publicKey}/config`);
        debugLog('AI Widget: config response', res.status, res.ok);
        if (res.ok) {
          this.config = await res.json();
        }
      } catch (e) {
        debugWarn('AI Widget: Failed to fetch config', e);
        this.config = {
          widget_name: 'AI Support',
          brand_color: '#002147',
          welcome_message: 'Hi! How can I help you today?',
          position: 'right',
          show_pre_chat_form: false,
        };
      }
    }

    createWidget() {
      // Create host element
      this.host = document.createElement('div');
      this.host.id = 'ai-support-widget';
      this.host.dataset.widgetRendered = 'true';
      document.body.appendChild(this.host);

      // Attach Shadow DOM
      this.shadow = this.host.attachShadow({ mode: 'closed' });

      // Inject styles
      const style = document.createElement('style');
      style.textContent = WIDGET_CSS;
      this.shadow.appendChild(style);

      // Set CSS custom property for brand color
      const brandColor = this.config.brand_color || '#002147';

      // Create bubble
      this.bubble = document.createElement('button');
      this.bubble.className = `ai-widget-bubble ${this.config.position || 'right'}`;
      this.bubble.style.backgroundColor = brandColor;
      this.bubble.setAttribute('aria-label', 'Open chat');

      if (this.config.avatar_url) {
        const img = document.createElement('img');
        img.src = this.config.avatar_url;
        img.className = 'bubble-avatar';
        img.alt = 'Chat';
        this.bubble.appendChild(img);
      } else {
        this.bubble.innerHTML = ICONS.chat;
      }

      this.bubble.addEventListener('click', () => this.toggle());
      this.shadow.appendChild(this.bubble);

      // Create panel
      this.panel = document.createElement('div');
      this.panel.className = `ai-widget-panel ${this.config.position || 'right'}`;
      this.panel.style.setProperty('--brand-color', brandColor);
      this.panel.innerHTML = this.buildPanelHTML(brandColor);
      this.shadow.appendChild(this.panel);

      // Bind events
      this.bindEvents();

      // Show welcome message if not showing pre-chat form
      if (!this.config.show_pre_chat_form) {
        this.preChatCompleted = true;
        this.addMessage('assistant', this.config.welcome_message || 'Hi! How can I help you today?');
      }
    }

    buildPanelHTML(brandColor) {
      const avatarHTML = this.config.avatar_url
        ? `<img src="${this.config.avatar_url}" class="ai-widget-header-avatar" alt="Support">`
        : `<div class="ai-widget-header-icon">${ICONS.bot}</div>`;

      let bodyHTML;

      if (this.config.show_pre_chat_form && !this.preChatCompleted) {
        bodyHTML = `
          <div class="ai-widget-prechat" id="prechat-form">
            <h3>Before we start</h3>
            <p>Please tell us a bit about yourself so we can help you better.</p>
            <div>
              <label for="prechat-name">Name</label>
              <input type="text" id="prechat-name" placeholder="Your name" autocomplete="name">
            </div>
            <div>
              <label for="prechat-email">Email</label>
              <input type="email" id="prechat-email" placeholder="your@email.com" autocomplete="email">
            </div>
            <button class="ai-widget-prechat-submit" style="background:${brandColor}">Start Chat</button>
          </div>
        `;
      } else {
        bodyHTML = `
          <div class="ai-widget-messages" id="messages"></div>
          <div class="ai-widget-input-area">
            <textarea class="ai-widget-input" id="message-input" placeholder="Type your message..." rows="1"></textarea>
            <button class="ai-widget-send" id="send-btn" style="background:${brandColor}">${ICONS.send}</button>
          </div>
          <div class="ai-widget-powered">Powered by ${this.config.widget_name}</div>
        `;
      }

        // Use the widget name from config if provided, otherwise fallback to "Support"
        const title = this.config.widget_name || 'Support';
        return `
          <div class="ai-widget-header" style="background:${brandColor}">
            ${avatarHTML}
            <div class="ai-widget-header-text">
              <div class="ai-widget-header-title">${title}</div>
              <div class="ai-widget-header-subtitle">${ICONS.online}<span class"ml-4">We typically reply instantly</span></div>
            </div>
            <button class="ai-widget-close" id="close-btn">${ICONS.close}</button>
          </div>
          ${bodyHTML}
      `;
    }

    bindEvents() {
      // Close button
      const closeBtn = this.shadow.getElementById('close-btn');
      if (closeBtn) {
        closeBtn.addEventListener('click', () => this.toggle());
      }

      // Pre-chat form
      if (this.config.show_pre_chat_form && !this.preChatCompleted) {
        const form = this.shadow.getElementById('prechat-form');
        if (form) {
          const submitBtn = form.querySelector('.ai-widget-prechat-submit');
          submitBtn.addEventListener('click', () => this.handlePreChatSubmit());

          // Enter key on inputs
          form.querySelectorAll('input').forEach(input => {
            input.addEventListener('keydown', (e) => {
              if (e.key === 'Enter') this.handlePreChatSubmit();
            });
          });
        }
        return;
      }

      // Message input
      const input = this.shadow.getElementById('message-input');
      const sendBtn = this.shadow.getElementById('send-btn');

      if (input) {
        input.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            this.handleSend();
          }
        });

        // Auto-resize textarea
        input.addEventListener('input', () => {
          input.style.height = 'auto';
          input.style.height = Math.min(input.scrollHeight, 100) + 'px';
        });
      }

      if (sendBtn) {
        sendBtn.addEventListener('click', () => this.handleSend());
      }
    }

    handlePreChatSubmit() {
      const nameInput = this.shadow.getElementById('prechat-name');
      const emailInput = this.shadow.getElementById('prechat-email');

      this.visitorName = nameInput?.value?.trim() || null;
      this.visitorEmail = emailInput?.value?.trim() || null;
      this.preChatCompleted = true;

      // Rebuild panel body to show chat interface
      const brandColor = this.config.brand_color || '#002147';
      this.panel.innerHTML = this.buildPanelHTML(brandColor);
      this.bindEvents();
      this.addMessage('assistant', this.config.welcome_message || 'Hi! How can I help you today?');
    }

    toggle() {
      this.isOpen = !this.isOpen;
      this.panel.classList.toggle('open', this.isOpen);
      this.bubble.innerHTML = this.isOpen ? ICONS.close : (
        this.config.avatar_url
          ? `<img src="${this.config.avatar_url}" class="bubble-avatar" alt="Chat">`
          : ICONS.chat
      );

      if (this.isOpen) {
        const input = this.shadow.getElementById('message-input');
        if (input) setTimeout(() => input.focus(), 300);
      }
    }

    addMessage(role, content) {
      const messages = this.shadow.getElementById('messages');
      if (!messages) return;

      const msg = document.createElement('div');
      msg.className = `ai-widget-msg ${role}`;

      if (role === 'user') {
        msg.style.backgroundColor = this.config.brand_color || '#002147';
      }

      msg.textContent = content;
      messages.appendChild(msg);
      messages.scrollTop = messages.scrollHeight;

      return msg;
    }

    showTyping() {
      const messages = this.shadow.getElementById('messages');
      if (!messages) return null;

      const typing = document.createElement('div');
      typing.className = 'ai-widget-typing';
      typing.innerHTML = '<span></span><span></span><span></span>';
      messages.appendChild(typing);
      messages.scrollTop = messages.scrollHeight;

      return typing;
    }

    async handleSend() {
      if (this.isSending) return;

      const input = this.shadow.getElementById('message-input');
      if (!input) return;

      const message = input.value.trim();
      if (!message) return;

      input.value = '';
      input.style.height = 'auto';

      // Show user message
      this.addMessage('user', message);

      // Show typing indicator
      const typing = this.showTyping();

      this.isSending = true;
      const sendBtn = this.shadow.getElementById('send-btn');
      if (sendBtn) sendBtn.disabled = true;

      try {
        const res = await fetch(`${this.baseUrl}/api/widget/${this.publicKey}/messages`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'text/event-stream' },
          body: JSON.stringify({
            session_id: this.sessionId,
            message: message,
            visitor_name: this.visitorName,
            visitor_email: this.visitorEmail,
            page_url: window.location.href,
          }),
        });

        // Remove typing indicator
        if (typing) typing.remove();

        if (!res.ok) {
          const errorData = await res.json().catch(() => null);
          this.addMessage('error', errorData?.message || 'Something went wrong. Please try again.');
          return;
        }

        // Read SSE stream
        const reader = res.body.getReader();
        const decoder = new TextDecoder();
        let assistantMsg = null;
        let buffer = '';

        while (true) {
          const { done, value } = await reader.read();
          if (done) break;

          buffer += decoder.decode(value, { stream: true });

          const lines = buffer.split('\n');
          buffer = lines.pop() || '';

          for (const line of lines) {
            const trimmed = line.trim();
            if (!trimmed || !trimmed.startsWith('data: ')) continue;

            try {
              const data = JSON.parse(trimmed.slice(6));

              if (data.error) {
                this.addMessage('error', data.error);
                // Check if it's a conversation-full error and reset session
                if (data.error.includes('start a new conversation')) {
                  this.sessionId = resetSession();
                }
                continue;
              }

              if (data.done) continue;

              if (data.text) {
                if (!assistantMsg) {
                  assistantMsg = this.addMessage('assistant', '');
                }
                assistantMsg.textContent += data.text;
                const messages = this.shadow.getElementById('messages');
                if (messages) messages.scrollTop = messages.scrollHeight;
              }
            } catch (e) {
              // Ignore parse errors in stream
            }
          }
        }
      } catch (e) {
        if (typing) typing.remove();
        this.addMessage('error', 'Failed to connect. Please check your internet and try again.');
      } finally {
        this.isSending = false;
        if (sendBtn) sendBtn.disabled = false;
        const input2 = this.shadow.getElementById('message-input');
        if (input2) input2.focus();
      }
    }
  }

  // ─── Initialize ────────────────────────────────────────────────────
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => new AIWidget(PUBLIC_KEY, BASE_URL));
  } else {
    new AIWidget(PUBLIC_KEY, BASE_URL);
  }
})();
