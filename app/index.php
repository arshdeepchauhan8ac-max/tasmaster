<?php
// index.php — Protected Dashboard
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_login();  // redirects to login.php if not logged in

$user    = current_user();
$initial = strtoupper(substr($user['username'] ?? 'U', 0, 1));
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — TaskMaster</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body data-page="dashboard">

<!-- ── Page Loader ── -->
<div id="page-loader">
  <div class="big-spinner"></div>
</div>

<div class="layout">

  <!-- ══════════════ SIDEBAR ══════════════ -->
  <aside class="sidebar" id="sidebar">

    <div class="sidebar-logo">
      <div class="logo-icon">✅</div>
      <span>TaskMaster</span>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-label">Views</div>

      <div class="nav-item active" data-filter-status="">
        <span class="icon">🗂</span> All Tasks
      </div>
      <div class="nav-item" data-filter-status="todo">
        <span class="icon">📋</span> To Do
      </div>
      <div class="nav-item" data-filter-status="in_progress">
        <span class="icon">⚡</span> In Progress
      </div>
      <div class="nav-item" data-filter-status="done">
        <span class="icon">✅</span> Done
      </div>
    </nav>

    <div class="sidebar-footer">
      <div class="user-chip">
        <div class="user-avatar"><?= htmlspecialchars($initial) ?></div>
        <div class="user-info">
          <div class="name"><?= htmlspecialchars($user['username'] ?? 'User') ?></div>
          <div class="role"><?= htmlspecialchars($user['email'] ?? '') ?></div>
        </div>
      </div>
      <button id="btn-logout" class="btn btn-ghost btn-sm btn-full" style="margin-top:.55rem">
        🚪 Sign Out
      </button>
    </div>
  </aside>

  <!-- ══════════════ MAIN CONTENT ══════════════ -->
  <div class="main">

    <!-- Top Bar -->
    <header class="topbar">
      <button class="hamburger" id="hamburger" aria-label="Toggle menu">☰</button>
      <h2>My Tasks</h2>
      <button id="btn-add-task" class="btn btn-primary btn-sm">＋ New Task</button>
    </header>

    <div class="content">

      <!-- Stats Row -->
      <div class="stats-grid">
        <div class="stat-card blue">
          <div class="stat-label">Total</div>
          <div class="stat-value" id="stat-total">–</div>
        </div>
        <div class="stat-card yellow">
          <div class="stat-label">To Do</div>
          <div class="stat-value" id="stat-todo">–</div>
        </div>
        <div class="stat-card blue">
          <div class="stat-label">In Progress</div>
          <div class="stat-value" id="stat-progress">–</div>
        </div>
        <div class="stat-card green">
          <div class="stat-label">Done</div>
          <div class="stat-value" id="stat-done">–</div>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="filter-bar">
        <input  id="filter-search"   type="text"   placeholder="🔍 Search tasks…">
        <select id="filter-status">
          <option value="">All Status</option>
          <option value="todo">To Do</option>
          <option value="in_progress">In Progress</option>
          <option value="done">Done</option>
        </select>
        <select id="filter-priority">
          <option value="">All Priority</option>
          <option value="urgent">Urgent</option>
          <option value="high">High</option>
          <option value="medium">Medium</option>
          <option value="low">Low</option>
        </select>
        <input  id="filter-category" type="text"   placeholder="📁 Category…">
      </div>

      <!-- Task List -->
      <div id="task-list" class="task-list">
        <!-- Populated by JS -->
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->


<!-- ══════════════ TASK MODAL (Add / Edit) ══════════════ -->
<div id="task-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <div class="modal">

    <div class="modal-header">
      <h3 id="modal-title">New Task</h3>
      <button class="modal-close" id="modal-close" aria-label="Close modal">✕</button>
    </div>

    <div id="task-alert" class="alert alert-error"></div>
    <input type="hidden" id="task-id">

    <form id="task-form" novalidate>

      <div class="form-group">
        <label for="field-title">Title <span style="color:var(--danger)">*</span></label>
        <input type="text" id="field-title" name="title"
               placeholder="What needs to be done?">
        <div id="title-err" class="field-error"></div>
      </div>

      <div class="form-group">
        <label for="field-desc">Description</label>
        <textarea id="field-desc" name="description"
                  placeholder="Add more details (optional)…"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="field-status">Status</label>
          <select id="field-status" name="status">
            <option value="todo">To Do</option>
            <option value="in_progress">In Progress</option>
            <option value="done">Done</option>
          </select>
        </div>
        <div class="form-group">
          <label for="field-priority">Priority</label>
          <select id="field-priority" name="priority">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="field-category">Category</label>
          <input type="text" id="field-category" name="category"
                 placeholder="e.g. Work, Personal…">
        </div>
        <div class="form-group">
          <label for="field-due">Due Date</label>
          <input type="date" id="field-due" name="due_date">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" id="modal-cancel" class="btn btn-ghost">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Save Task</button>
      </div>

    </form>
  </div>
</div>


<!-- ══════════════ CONFIRM DELETE MODAL ══════════════ -->
<div id="confirm-overlay" class="modal-overlay" role="alertdialog" aria-modal="true">
  <div class="modal" style="max-width:380px">
    <div class="confirm-body">
      <div class="confirm-icon">🗑️</div>
      <h3>Delete Task</h3>
      <p id="confirm-msg">Are you sure you want to delete this task?</p>
    </div>
    <div class="modal-footer" style="justify-content:center; gap:.75rem">
      <button id="confirm-no"  class="btn btn-ghost">Cancel</button>
      <button id="confirm-yes" class="btn btn-danger">Yes, Delete</button>
    </div>
  </div>
</div>


<!-- Toast container -->
<div id="toast-container"></div>

<script src="js/app.js"></script>
</body>
</html>
