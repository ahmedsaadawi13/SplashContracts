<?php
// FILE: /app/views/auth/login.php
?>
<div class="auth-header">
    <h1 class="auth-title">SplashContracts</h1>
    <p>Sign in to your account</p>
</div>

<form method="POST" action="/login">
    <input type="hidden" name="csrf_token" value="<?php echo $this->e($csrf_token); ?>">

    <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-input" required autofocus>
    </div>

    <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-input" required>
    </div>

    <button type="submit" class="btn btn-primary" style="width: 100%;">Sign In</button>
</form>

<div class="text-center mt-20">
    <p style="font-size: 14px; color: var(--gray-600);">
        Demo credentials:<br>
        Email: admin@demo.com<br>
        Password: password
    </p>
</div>
