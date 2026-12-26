(function () {
  'use strict';
  const config = window.websoftrix || {};
  const $ = (selector, root) => (root || document).querySelector(selector);
  const $$ = (selector, root) => Array.from((root || document).querySelectorAll(selector));
  const make = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  };
  const clear = (node) => { while (node.firstChild) node.removeChild(node.firstChild); };
  const status = (form, message, type) => {
    const node = $('[data-form-status]', form);
    if (node) {
      node.textContent = message || '';
      node.classList.toggle('is-error', type === 'error');
      node.classList.toggle('is-success', type === 'success');
    }
  };
  const request = async (path, body) => {
    if (!config.restUrl || !config.nonce) throw new Error(config.strings?.error || 'The secure endpoint is unavailable.');
    const response = await fetch(config.restUrl + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
      body: JSON.stringify(body || {})
    });
    let data;
    try { data = await response.json(); } catch (error) { data = {}; }
    if (!response.ok || data.code) {
      const message = data.message || config.strings?.error || 'The request could not be completed.';
      const error = new Error(message);
      error.status = response.status;
      throw error;
    }
    return data;
  };

  // Navigation and scroll affordances.
  const toggle = $('.ws-menu-toggle');
  const nav = $('#ws-primary-nav');
  if (toggle && nav) {
    const setMenu = (open) => {
      toggle.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('ws-menu-open', open);
    };
    toggle.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));
    nav.addEventListener('click', (event) => { if (event.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setMenu(false); });
  }
  const progress = $('.ws-scroll-progress span');
  const backToTop = $('.ws-back-to-top');
  const onScroll = () => {
    const top = window.scrollY || document.documentElement.scrollTop;
    const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    if (progress) progress.style.width = Math.min(100, (top / max) * 100) + '%';
    if (backToTop) backToTop.hidden = top < 500;
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (backToTop) backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

  // Command palette / quick search.
  const command = $('[data-command-dialog]');
  const commandInput = $('[data-command-input]');
  const commandResults = $('[data-command-results]');
  let commandReturnFocus = null;
  const closeCommand = () => {
    if (!command) return;
    command.hidden = true;
    document.body.classList.remove('ws-menu-open');
    if (commandReturnFocus) commandReturnFocus.focus();
  };
  const openCommand = () => {
    if (!command) return;
    commandReturnFocus = document.activeElement;
    command.hidden = false;
    document.body.classList.add('ws-menu-open');
    if (commandInput) { commandInput.value = ''; renderCommand(''); commandInput.focus(); }
  };
  const renderCommand = (query) => {
    if (!commandResults) return;
    clear(commandResults);
    const needle = query.trim().toLowerCase();
    const entries = (config.searchIndex || []).filter((entry) => !needle || (entry.label + ' ' + (entry.sublabel || '') + ' ' + (entry.group || '')).toLowerCase().includes(needle)).slice(0, 12);
    if (!entries.length) { commandResults.appendChild(make('p', 'ws-command-empty', config.strings?.noResults || 'No matching results.')); return; }
    entries.forEach((entry) => {
      const link = make('a', 'ws-command-result');
      link.href = entry.href;
      link.appendChild(make('strong', '', entry.label));
      link.appendChild(make('small', '', (entry.group ? entry.group + ' · ' : '') + (entry.sublabel || '')));
      commandResults.appendChild(link);
    });
  };
  $$('.ws-command-trigger').forEach((button) => button.addEventListener('click', openCommand));
  if (commandInput) commandInput.addEventListener('input', () => renderCommand(commandInput.value));
  if (command) {
    $$('[data-command-close]', command).forEach((node) => node.addEventListener('click', closeCommand));
    command.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeCommand();
      if (event.key === 'Tab') {
        const focusable = $$('input, a[href], button', command).filter((node) => !node.hidden);
        if (!focusable.length) return;
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    });
  }
  document.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); openCommand(); }
  });
  renderCommand('');

  // Standard enquiry forms use a normal POST, so they also work without JS.
  $$('[data-enquiry-form]').forEach((form) => form.addEventListener('submit', () => {
    status(form, 'Sending your enquiry…');
    const button = $('button[type="submit"]', form);
    if (button) { button.disabled = true; button.textContent = 'Sending…'; }
  }));

  // Diagnostic Lab: render only the response returned by the live inspection.
  const diagnosticForm = $('[data-diagnostic-form]');
  const diagnosticResults = $('[data-diagnostic-results]');
  if (diagnosticForm && diagnosticResults) {
    diagnosticForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = $('button[type="submit"]', diagnosticForm);
      if (button) button.disabled = true;
      status(diagnosticForm, 'Inspecting the public response…');
      clear(diagnosticResults);
      diagnosticResults.hidden = false;
      try {
        const data = await request('diagnostic', { url: diagnosticForm.elements.url.value, depth: diagnosticForm.elements.depth?.value || 'standard' });
        const scan = data.scan || data;
        clear(diagnosticResults);
        const summary = make('div', 'ws-result-summary');
        summary.appendChild(make('p', 'ws-eyebrow', 'Live HTTP inspection'));
        summary.appendChild(make('h3', '', scan.targetUrl || 'Inspection complete'));
        const meta = make('div', 'ws-result-meta');
        meta.appendChild(make('span', '', 'HTTP ' + (scan.httpStatus || '—')));
        meta.appendChild(make('span', '', (scan.latencyMs || 0) + ' ms response time'));
        meta.appendChild(make('span', '', scan.detectedStack || 'Stack not determined'));
        summary.appendChild(meta);
        summary.appendChild(make('p', '', scan.methodology || 'Single bounded HTTP document inspection.'));
        diagnosticResults.appendChild(summary);
        (scan.findings || []).forEach((finding) => {
          const item = make('article', 'ws-finding');
          const header = make('div', 'ws-finding-header');
          header.appendChild(make('strong', '', finding.title || finding.layer || 'Finding'));
          header.appendChild(make('span', 'ws-finding-status ' + (finding.status || ''), finding.status || finding.layer || ''));
          item.appendChild(header);
          item.appendChild(make('p', '', finding.detail || ''));
          diagnosticResults.appendChild(item);
        });
        if ((scan.recommendedServices || []).length) {
          const recommendations = make('div', 'ws-recommendations');
          recommendations.appendChild(make('h3', '', 'Suggested next steps'));
          scan.recommendedServices.forEach((item) => {
            if (!item) return;
            const link = make('a', '', item.title || 'Discuss this service');
            link.href = item.href || config.urls.contact;
            recommendations.appendChild(link);
            if (item.reason) recommendations.appendChild(make('p', '', item.reason));
          });
          diagnosticResults.appendChild(recommendations);
        }
        status(diagnosticForm, 'Inspection complete. Review the evidence below.', 'success');
      } catch (error) {
        clear(diagnosticResults);
        diagnosticResults.appendChild(make('div', 'ws-error-box', error.message));
        status(diagnosticForm, error.message, 'error');
      } finally { if (button) button.disabled = false; }
    });
  }

  // Solution Architect: deterministic, editable scoping blueprint.
  const architectForm = $('[data-architect-form]');
  const architectResults = $('[data-architect-results]');
  if (architectForm && architectResults) {
    const goalButtons = $$('[data-architect-goal]', architectForm);
    goalButtons.forEach((button) => button.addEventListener('click', () => {
      goalButtons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
      architectForm.elements.goal.value = button.dataset.architectGoal;
    }));
    architectForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const selected = $$('input[name="modules[]"]:checked', architectForm).map((input) => input.value);
      if (!selected.length) { status(architectForm, 'Select at least one module.', 'error'); return; }
      const modules = (config.architect?.modules || []).filter((module) => selected.includes(module.id));
      const goal = (config.architect?.goals || []).find((item) => item.id === architectForm.elements.goal.value) || { label: architectForm.elements.goal.value };
      const lines = [
        'SOLUTION ARCHITECTURE BLUEPRINT',
        'Goal: ' + goal.label,
        'Primary service: ' + (architectForm.elements.service.value || 'To be confirmed'),
        '',
        'Modules:'
      ];
      modules.forEach((module) => lines.push('- ' + module.layer + ': ' + module.name + ' — ' + module.stack + ' (indicative planning: ' + module.weeks + ' weeks, not a quote)'));
      lines.push('', 'Goals and constraints: ' + architectForm.elements.goals.value, '', 'Next step: validate scope, dependencies and a fixed proposal before delivery.');
      const blueprint = lines.join('\n');
      clear(architectResults);
      const panel = make('div', 'ws-blueprint');
      panel.appendChild(make('p', 'ws-eyebrow', 'Generated scoping blueprint'));
      panel.appendChild(make('h2', '', goal.label));
      const list = make('ul', 'ws-blueprint-lines');
      modules.forEach((module) => {
        const item = make('li');
        item.appendChild(make('span', '', module.layer));
        item.appendChild(make('strong', '', module.name + ' — ' + module.stack));
        list.appendChild(item);
      });
      panel.appendChild(list);
      panel.appendChild(make('p', '', 'Indicative planning weeks are estimates only. Validate scope, dependencies and a fixed proposal before delivery.'));
      const actions = make('div', 'ws-blueprint-actions');
      const params = new URLSearchParams();
      params.set('service', architectForm.elements.service.value || 'Solution Architect');
      params.set('blueprint', blueprint);
      ['name', 'email', 'company'].forEach((field) => { if (architectForm.elements[field]?.value) params.set(field, architectForm.elements[field].value); });
      const contact = make('a', 'ws-button', 'Attach to project enquiry');
      contact.href = (config.urls?.contact || '/contact/') + '?' + params.toString();
      actions.appendChild(contact);
      const copy = make('button', 'ws-button ws-button-outline', 'Copy blueprint');
      copy.type = 'button';
      copy.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(blueprint); copy.textContent = 'Copied'; }
        catch (error) { copy.textContent = 'Select the blueprint text to copy'; }
      });
      actions.appendChild(copy);
      panel.appendChild(actions);
      architectResults.appendChild(panel);
      architectResults.hidden = false;
      status(architectForm, 'Blueprint generated. Review it before sending.', 'success');
      architectResults.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }
}());
