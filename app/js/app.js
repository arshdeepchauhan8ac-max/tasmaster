// js/app.js — TaskMaster (matched to your DB schema)

const API_TASKS = 'php/tasks.php';
const API_AUTH  = 'php/auth.php';

const $id = id => document.getElementById(id);

const toast = (msg, type = 'success') => {
  const c = $id('toast-container');
  if (!c) return;
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<span>${type === 'success' ? '✓' : '✕'}</span> ${msg}`;
  c.appendChild(t);
  setTimeout(() => t.remove(), 3500);
};

async function apiFetch(url, opts = {}) {
  const res = await fetch(url, { headers: { 'Content-Type': 'application/json' }, ...opts });
  return res.json();
}

function fmtDate(s) {
  if (!s) return '';
  return new Date(s + 'T00:00:00').toLocaleDateString('en-GB',
    { day: '2-digit', month: 'short', year: 'numeric' });
}
function isOverdue(s) { return s && new Date(s + 'T00:00:00') < new Date(); }

/* ══════════════════════════════════════════════════════
   AUTH  (login.php / register.php)
══════════════════════════════════════════════════════ */
function initAuthPage() {
  const loginForm = $id('login-form');
  const regForm   = $id('register-form');

  loginForm?.addEventListener('submit', async e => {
    e.preventDefault();
    clearErrors(loginForm);
    const login    = loginForm.querySelector('[name=login]').value.trim();
    const password = loginForm.querySelector('[name=password]').value;
    let ok = true;
    if (!login)    { showFieldErr('login-err', 'Required.'); ok = false; }
    if (!password) { showFieldErr('pass-err',  'Required.'); ok = false; }
    if (!ok) return;
    const btn = loginForm.querySelector('[type=submit]');
    setLoading(btn, true);
    const data = await apiFetch(`${API_AUTH}?action=login`,
      { method: 'POST', body: JSON.stringify({ login, password }) });
    setLoading(btn, false);
    data.success ? (window.location = data.redirect) : showAlert('form-alert', data.message);
  });

  regForm?.addEventListener('submit', async e => {
    e.preventDefault();
    clearErrors(regForm);
    const username = regForm.querySelector('[name=username]').value.trim();
    const email    = regForm.querySelector('[name=email]').value.trim();
    const password = regForm.querySelector('[name=password]').value;
    const confirm  = regForm.querySelector('[name=confirm]').value;
    let ok = true;
    if (!username)  { showFieldErr('un-err', 'Required.'); ok = false; }
    if (!email || !/\S+@\S+\.\S+/.test(email)) { showFieldErr('em-err', 'Valid email required.'); ok = false; }
    if (password.length < 8) { showFieldErr('pw-err', 'Min 8 chars.'); ok = false; }
    if (password !== confirm) { showFieldErr('cf-err', 'Passwords do not match.'); ok = false; }
    if (!ok) return;
    const btn = regForm.querySelector('[type=submit]');
    setLoading(btn, true);
    const data = await apiFetch(`${API_AUTH}?action=register`,
      { method: 'POST', body: JSON.stringify({ username, email, password, confirm }) });
    setLoading(btn, false);
    data.success ? (window.location = data.redirect) : showAlert('form-alert', data.message);
  });
}

/* ══════════════════════════════════════════════════════
   DASHBOARD  (index.php)
══════════════════════════════════════════════════════ */
let allTasks = [];

async function initDashboard() {
  hideLoader();
  await loadStats();
  await loadTasks();
  bindFilters();
  bindAddBtn();
  bindSidebarNav();
  bindLogout();
  bindTaskModal();
  initHamburger();
}

async function loadStats() {
  const d = await apiFetch(`${API_TASKS}?action=stats`);
  if (!d.success) return;
  const s = d.stats;
  setText('stat-total',    s.total       || 0);
  setText('stat-todo',     s.todo        || 0);
  setText('stat-progress', s.in_progress || 0);
  setText('stat-done',     s.done        || 0);
}

async function loadTasks(filters = {}) {
  const p = new URLSearchParams({ action: 'list', ...filters });
  const d = await apiFetch(`${API_TASKS}?${p}`);
  if (!d.success) return;
  allTasks = d.tasks;
  renderTasks(allTasks);
}

function renderTasks(tasks) {
  const list = $id('task-list');
  if (!list) return;
  if (!tasks.length) {
    list.innerHTML = `<div class="empty-state"><div class="icon">📭</div>
      <h3>No tasks found</h3><p>Click "＋ New Task" to get started.</p></div>`;
    return;
  }
  list.innerHTML = tasks.map((t, i) => buildCard(t, i)).join('');
  list.querySelectorAll('.btn-edit').forEach(b => b.addEventListener('click', () => openEditModal(+b.dataset.id)));
  list.querySelectorAll('.btn-del').forEach(b  => b.addEventListener('click', () => confirmDelete(+b.dataset.id, b.dataset.title)));
  list.querySelectorAll('.task-check input').forEach(c => c.addEventListener('change', () => quickToggle(+c.dataset.id, c.checked)));
}

function buildCard(t, i) {
  // NOTE: your tasks table uses 'id' as primary key
  const over = isOverdue(t.due_date) && t.status !== 'done';
  return `<div class="task-card ${t.status === 'done' ? 'done-card' : ''}" id="task-${t.id}" style="animation-delay:${i * .04}s">
    <div class="task-check"><input type="checkbox" data-id="${t.id}" ${t.status === 'done' ? 'checked' : ''}></div>
    <div class="task-body">
      <div class="task-title">${esc(t.title)}</div>
      ${t.description ? `<div class="task-desc">${esc(t.description)}</div>` : ''}
      <div class="task-meta">
        <span class="badge badge-${t.status}">${statusLabel(t.status)}</span>
        <span class="badge badge-${t.priority}">${cap(t.priority)}</span>
        ${t.category ? `<span class="badge badge-category">📁 ${esc(t.category)}</span>` : ''}
        ${t.due_date ? `<span class="task-due ${over ? 'overdue' : ''}">📅 ${fmtDate(t.due_date)}${over ? ' · Overdue' : ''}</span>` : ''}
      </div>
    </div>
    <div class="task-actions">
      <button class="btn btn-ghost btn-sm btn-edit" data-id="${t.id}" title="Edit">✏️</button>
      <button class="btn btn-danger btn-sm btn-del" data-id="${t.id}" data-title="${esc(t.title)}" title="Delete">🗑</button>
    </div>
  </div>`;
}

async function quickToggle(id, checked) {
  const task = allTasks.find(t => t.id === id);
  if (!task) return;
  // send update with new status only (keep other fields)
  const payload = { ...task, status: checked ? 'done' : 'todo' };
  const d = await apiFetch(`${API_TASKS}?action=update`, { method: 'POST', body: JSON.stringify(payload) });
  if (d.success) { toast(checked ? 'Marked done!' : 'Task reopened.'); await loadStats(); await applyFilters(); }
}

/* ── Filters ─────────────────────────────────────────── */
function bindFilters() {
  ['filter-search','filter-status','filter-priority','filter-category'].forEach(id => {
    $id(id)?.addEventListener('input', debounce(applyFilters, 220));
  });
}
async function applyFilters() {
  const f = {};
  const s = $id('filter-search')?.value.trim();    if (s) f.search = s;
  const st= $id('filter-status')?.value;           if (st) f.status = st;
  const p = $id('filter-priority')?.value;         if (p) f.priority = p;
  const c = $id('filter-category')?.value.trim();  if (c) f.category = c;
  await loadTasks(f);
}

/* ── Task Modal ──────────────────────────────────────── */
function bindAddBtn() {
  $id('btn-add-task')?.addEventListener('click', () => openTaskModal());
}

function openTaskModal(task = null) {
  const modal = $id('task-modal');
  const form  = $id('task-form');
  if (!modal || !form) return;
  form.reset(); clearErrors(form);
  $id('modal-title').textContent = task ? 'Edit Task' : 'New Task';
  $id('task-id').value          = task?.id          || '';
  $id('field-title').value      = task?.title        || '';
  $id('field-desc').value       = task?.description  || '';
  $id('field-status').value     = task?.status       || 'todo';
  $id('field-priority').value   = task?.priority     || 'medium';
  $id('field-category').value   = task?.category     || '';
  $id('field-due').value        = task?.due_date      || '';
  modal.classList.add('open');
  setTimeout(() => $id('field-title').focus(), 80);
}

async function openEditModal(id) {
  const d = await apiFetch(`${API_TASKS}?action=get&id=${id}`);
  if (!d.success) { toast('Could not load task.', 'error'); return; }
  openTaskModal(d.task);
}

function bindTaskModal() {
  const modal = $id('task-modal');
  const form  = $id('task-form');
  if (!modal || !form) return;

  $id('modal-close')?.addEventListener('click',  () => modal.classList.remove('open'));
  $id('modal-cancel')?.addEventListener('click', () => modal.classList.remove('open'));
  modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    clearErrors(form);
    const title = $id('field-title').value.trim();
    if (!title) { showFieldErr('title-err', 'Title is required.'); return; }

    const taskId = +$id('task-id').value || null;
    const payload = {
      id:          taskId,          // matches your 'id' column
      title,
      description: $id('field-desc').value.trim(),
      status:      $id('field-status').value,
      priority:    $id('field-priority').value,
      category:    $id('field-category').value.trim(),
      due_date:    $id('field-due').value || null,
    };

    const action = taskId ? 'update' : 'create';
    const btn    = form.querySelector('[type=submit]');
    setLoading(btn, true);
    const d = await apiFetch(`${API_TASKS}?action=${action}`, { method: 'POST', body: JSON.stringify(payload) });
    setLoading(btn, false);

    if (d.success) {
      modal.classList.remove('open');
      toast(action === 'create' ? 'Task created!' : 'Task updated!');
      await loadStats(); await applyFilters();
    } else {
      showAlert('task-alert', d.message);
    }
  });
}

/* ── Delete ──────────────────────────────────────────── */
function confirmDelete(id, titleText) {
  const overlay = $id('confirm-overlay');
  if (!overlay) return;
  const msg = $id('confirm-msg');
  if (msg) msg.textContent = `Delete "${titleText}"? This cannot be undone.`;
  overlay.classList.add('open');

  const yes = $id('confirm-yes');
  const ny  = yes.cloneNode(true);
  yes.replaceWith(ny);
  ny.addEventListener('click', async () => {
    overlay.classList.remove('open');
    const d = await apiFetch(`${API_TASKS}?action=delete`, { method: 'POST', body: JSON.stringify({ id }) });
    if (d.success) {
      document.getElementById(`task-${id}`)?.remove();
      allTasks = allTasks.filter(t => t.id !== id);
      if (!allTasks.length) renderTasks([]);
      toast('Task deleted.');
      await loadStats();
    } else {
      toast(d.message, 'error');
    }
  });
  $id('confirm-no')?.addEventListener('click', () => overlay.classList.remove('open'), { once: true });
  overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); }, { once: true });
}

/* ── Sidebar filter ──────────────────────────────────── */
function bindSidebarNav() {
  document.querySelectorAll('[data-filter-status]').forEach(item => {
    item.addEventListener('click', () => {
      document.querySelectorAll('[data-filter-status]').forEach(i => i.classList.remove('active'));
      item.classList.add('active');
      const sel = $id('filter-status');
      if (sel) { sel.value = item.dataset.filterStatus; applyFilters(); }
    });
  });
}

/* ── Logout ──────────────────────────────────────────── */
function bindLogout() {
  $id('btn-logout')?.addEventListener('click', async () => {
    const d = await apiFetch(`${API_AUTH}?action=logout`, { method: 'POST' });
    if (d.success) window.location = d.redirect;
  });
}

/* ── Hamburger ───────────────────────────────────────── */
function initHamburger() {
  $id('hamburger')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
  });
}

/* ══════════════════════════════════════════════════════
   Shared Helpers
══════════════════════════════════════════════════════ */
function showFieldErr(id, msg) { const e = $id(id); if(e){e.textContent=msg;e.classList.add('show');} }
function showAlert(id, msg, type='error') {
  const e = $id(id); if (!e) return;
  e.textContent = msg; e.className = `alert alert-${type} show`;
}
function clearErrors(form) {
  form.querySelectorAll('.field-error').forEach(e => e.classList.remove('show'));
  form.querySelectorAll('.alert').forEach(e => e.classList.remove('show'));
}
function setLoading(btn, on) {
  if (!btn) return;
  btn.disabled = on;
  btn.dataset.orig = btn.dataset.orig || btn.innerHTML;
  btn.innerHTML = on ? '<span class="spinner"></span> Please wait…' : btn.dataset.orig;
}
function setText(id, val) { const e = $id(id); if (e) e.textContent = val; }
function hideLoader() {
  const l = $id('page-loader');
  if (l) setTimeout(() => l.classList.add('hidden'), 200);
}
function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function cap(s) { return s ? s[0].toUpperCase() + s.slice(1) : ''; }
function statusLabel(s) { return {todo:'To Do',in_progress:'In Progress',done:'Done'}[s] || s; }
function debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

/* ── Boot ────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  const page = document.body.dataset.page;
  if (page === 'dashboard') initDashboard();
  else if (page === 'auth') initAuthPage();
});
