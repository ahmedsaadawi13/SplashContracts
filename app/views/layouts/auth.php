<?php
// FILE: /app/views/layouts/auth.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? $this->e($title) . ' - ' : ''; ?>SplashContracts</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <?php if (isset($flash) && $flash): ?>
                <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'error' : $flash['type']; ?>">
                    <?php echo $this->e($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php echo $content; ?>
        </div>
    </div>
</body>
</html>
