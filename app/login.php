<?php
// login.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — TaskMaster</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body data-page="auth">

<div class="auth-wrap">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="logo-icon">✅</div>
      <h1>TaskMaster</h1>
    </div>

    <h2>Welcome back</h2>
    <p class="sub">Sign in to manage your tasks.</p>

    <div id="form-alert" class="alert alert-error"></div>

    <form id="login-form" novalidate autocomplete="on">
      <div class="form-group">
        <label for="login">Username or Email</label>
        <input type="text" id="login" name="login"
               placeholder="you@example.com"
               autocomplete="username">
        <div id="login-err" class="field-error"></div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="••••••••"
               autocomplete="current-password">
        <div id="pass-err" class="field-error"></div>
      </div>

      <button type="submit" class="btn btn-primary btn-full" style="margin-top:.4rem">
        Sign In
      </button>
    </form>

    <p style="text-align:center;margin-top:1.2rem;font-size:.9rem;color:var(--muted)">
      Don't have an account?
      <a href="register.php">Create one &rarr;</a>
    </p>
  </div>
</div>

<div id="toast-container"></div>
<script src="js/app.js"></script>
</body>
</html>
