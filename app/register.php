<?php
// register.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . APP_URL . '/app/index.php');
    exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — TaskMaster</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body data-page="auth">

<div class="auth-wrap">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="logo-icon">✅</div>
      <h1>TaskMaster</h1>
    </div>

    <h2>Create your account</h2>
    <p class="sub">Free forever. No credit card needed.</p>

    <div id="form-alert" class="alert alert-error"></div>

    <form id="register-form" novalidate autocomplete="off">

      <div class="form-row">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 placeholder="janedoe"
                 autocomplete="username">
          <div id="un-err" class="field-error"></div>
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email"
                 placeholder="you@example.com"
                 autocomplete="email">
          <div id="em-err" class="field-error"></div>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password"
                 placeholder="Min 8 characters"
                 autocomplete="new-password">
          <div id="pw-err" class="field-error"></div>
        </div>
        <div class="form-group">
          <label for="confirm">Confirm Password</label>
          <input type="password" id="confirm" name="confirm"
                 placeholder="Repeat password"
                 autocomplete="new-password">
          <div id="cf-err" class="field-error"></div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-full" style="margin-top:.4rem">
        Create Account
      </button>
    </form>

    <p style="text-align:center;margin-top:1.2rem;font-size:.9rem;color:var(--muted)">
      Already have an account?
      <a href="login.php">Sign in &rarr;</a>
    </p>
  </div>
</div>

<div id="toast-container"></div>
<script src="js/app.js"></script>
</body>
</html>
