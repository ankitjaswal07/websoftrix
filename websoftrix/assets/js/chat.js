(function () {
  'use strict';
  const root = document.querySelector('[data-chat-root]');
  if (!root || !window.websoftrix) return;
  const config = window.websoftrix;
  const settings = config.chat?.settings || {};
  const launcher = root.querySelector('.ws-chat-launcher');
  const dialog = root.querySelector('[data-chat-dialog], .ws-chat-dialog');
  const messages = root.querySelector('[data-chat-messages]');
  const form = root.querySelector('[data-chat-form]');
  const input = form?.elements.message;
  const prompts = root.querySelector('[data-chat-prompts]');
  const closeButton = root.querySelector('[data-chat-close]');
  const speakButton = root.querySelector('[data-chat-speak]');
  const voiceButton = root.querySelector('[data-chat-voice]');
  const resetButton = root.querySelector('[data-chat-reset]');
  const storageKey = 'websoftrix.arun.session';
  let session = null;
  let lastReply = '';
  let loaded = false;
  let recognition = null;
  let listening = false;

  const random = (length) => {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_-';
    const values = new Uint32Array(length);
    if (window.crypto?.getRandomValues) window.crypto.getRandomValues(values);
    else for (let i = 0; i < length; i++) values[i] = Math.floor(Math.random() * 4294967296);
    return Array.from(values, (value) => alphabet[value % alphabet.length]).join('');
  };
  const getSession = () => {
    if (session) return session;
    try { session = JSON.parse(sessionStorage.getItem(storageKey) || 'null'); } catch (error) { session = null; }
    if (!session || !session.id || !session.secret) {
      session = { id: random(20), secret: random(40) };
      try { sessionStorage.setItem(storageKey, JSON.stringify(session)); } catch (error) { /* Storage can be disabled. */ }
    }
    return session;
  };
  const request = async (path, body) => {
    const response = await fetch(config.restUrl + path, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
      body: JSON.stringify(body)
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.code) throw new Error(data.message || config.strings?.chatUnavailable || 'Chat is unavailable.');
    return data;
  };
  const append = (sender, text) => {
    if (!messages || !text) return;
    const item = document.createElement('div');
    item.className = 'ws-chat-message ' + (sender === 'user' ? 'user' : 'arun');
    item.textContent = text;
    messages.appendChild(item);
    messages.scrollTop = messages.scrollHeight;
    if (sender !== 'user') lastReply = text;
  };
  const speak = () => {
    if (!settings.voiceEnabled || !lastReply || !('speechSynthesis' in window)) return;
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(lastReply);
    utterance.rate = Math.max(0.5, Math.min(2, parseFloat(settings.speechRate) || 1));
    utterance.pitch = Math.max(0, Math.min(2, parseFloat(settings.speechPitch) || 1));
    window.speechSynthesis.speak(utterance);
  };
  const setListening = (value) => {
    listening = value;
    if (voiceButton) {
      voiceButton.classList.toggle('is-listening', value);
      voiceButton.setAttribute('aria-label', value ? 'Stop voice input' : 'Start voice input');
      voiceButton.title = value ? 'Listening… click to stop' : 'Start voice input';
    }
    if (input) input.placeholder = value ? 'Listening to your voice…' : 'Ask about your project…';
  };
  const stopListening = () => {
    if (recognition && listening) recognition.stop();
    setListening(false);
  };
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (voiceButton) {
    if (!SpeechRecognition) {
      voiceButton.hidden = true;
    } else {
      recognition = new SpeechRecognition();
      recognition.continuous = false;
      recognition.interimResults = true;
      recognition.lang = 'en-US';
      recognition.onresult = (event) => {
        let transcript = '';
        for (let index = 0; index < event.results.length; index++) transcript += event.results[index][0].transcript;
        if (input) input.value = transcript;
      };
      recognition.onerror = () => setListening(false);
      recognition.onend = () => setListening(false);
      voiceButton.addEventListener('click', () => {
        if (listening) { stopListening(); return; }
        try { recognition.start(); setListening(true); }
        catch (error) { setListening(false); }
      });
    }
  }
  const loadHistory = async () => {
    if (loaded) return;
    loaded = true;
    try {
      const data = await request('chat/history', getSession());
      (data.messages || []).forEach((message) => append(message.sender, message.text));
    } catch (error) { /* A new local session can still send. */ }
    if (!messages.children.length) append('arun', settings.greeting || 'Hi there! How can I help with your digital project?');
  };
  const setOpen = (open) => {
    dialog.hidden = !open;
    launcher.setAttribute('aria-expanded', String(open));
    if (open) { loadHistory(); input?.focus(); }
    else { stopListening(); window.speechSynthesis?.cancel(); }
  };
  launcher?.addEventListener('click', () => setOpen(dialog.hidden));
  closeButton?.addEventListener('click', () => setOpen(false));
  resetButton?.addEventListener('click', () => {
    stopListening();
    window.speechSynthesis?.cancel();
    session = { id: random(20), secret: random(40) };
    try { sessionStorage.setItem(storageKey, JSON.stringify(session)); } catch (error) { /* Storage can be disabled. */ }
    lastReply = '';
    loaded = false;
    if (messages) messages.replaceChildren();
    if (input) input.value = '';
    append('arun', settings.greeting || 'Hi there! How can I help with your digital project?');
  });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !dialog.hidden) setOpen(false); });
  speakButton?.addEventListener('click', speak);
  if (speakButton && (!settings.voiceEnabled || !('speechSynthesis' in window))) { speakButton.hidden = true; }
  (settings.quickPrompts || []).forEach((prompt) => {
    const button = document.createElement('button');
    button.type = 'button'; button.textContent = prompt;
    button.addEventListener('click', () => { if (input) { input.value = prompt; input.focus(); } });
    prompts?.appendChild(button);
  });
  form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    stopListening();
    const message = input.value.trim();
    if (!message) return;
    const button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    append('user', message);
    input.value = '';
    try {
      const data = await request('chat', Object.assign(getSession(), { message }));
      append('arun', data.reply || config.strings?.chatUnavailable);
      if (settings.autoSpeak) speak();
    } catch (error) { append('arun', error.message); }
    finally { if (button) button.disabled = false; input?.focus(); }
  });
}());
