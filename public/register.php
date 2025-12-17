<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

if (currentUser()) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$errors = [];
$form = [
    'username' => trim($_POST['username'] ?? ''),
    'password' => $_POST['password'] ?? '',
    'full_name' => trim($_POST['full_name'] ?? ''),
    'birth_date' => $_POST['birth_date'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$errors, $userId] = createUser($form['username'], $form['password'], $form['full_name'], $form['birth_date']);
    if (!$errors) {
        header('Location: ' . appUrl('index.php?registered=1'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Bahay Utang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { brand: '#2563eb', brandDark: '#1d4ed8' } } } }</script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 text-slate-50">
<div class="mx-auto flex min-h-screen max-w-6xl items-center justify-center px-6 py-12">
    <div class="grid w-full gap-10 lg:grid-cols-[1.1fr_0.9fr] items-center">
        <div class="space-y-4">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-sky-100">Loan Desk</span>
            <h1 class="text-4xl font-semibold leading-tight text-white">Create an account to manage loan applications.</h1>
            <p class="text-slate-200/80">Usernames must be unique. Passwords require 8+ chars with uppercase, number, and special character.</p>
        </div>
        <div class="rounded-2xl bg-white/10 p-8 shadow-2xl shadow-sky-900/30 backdrop-blur">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-2xl font-semibold text-white">Register</h2>
                <a class="text-xs font-medium uppercase tracking-wide text-slate-200/70 hover:text-white" href="<?php echo appUrl('index.php'); ?>">Back to login</a>
            </div>
            <?php if ($errors): ?>
                <div class="mb-4 rounded-lg border border-rose-400/60 bg-rose-500/10 px-4 py-3 text-sm text-rose-50 shadow-sm">Please fix the errors below.</div>
            <?php endif; ?>
            <form method="post" class="space-y-4" novalidate>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-100">Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($form['username']); ?>" class="w-full rounded-lg border <?php echo isset($errors['username']) ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                    <?php if (isset($errors['username'])): ?><p class="mt-1 text-sm text-rose-200"><?php echo htmlspecialchars($errors['username']); ?></p><?php else: ?><p class="mt-1 text-xs text-slate-200/70">Must be unique; no duplicate usernames.</p><?php endif; ?>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-100">Password</label>
                    <div class="relative">
                        <input id="register-password" type="password" name="password" class="w-full rounded-lg border <?php echo isset($errors['password']) ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 pr-12 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                        <button type="button" id="toggle-register-password" class="absolute inset-y-0 right-0 flex items-center px-3 text-xs font-semibold text-slate-200/80 hover:text-white">Show</button>
                    </div>
                    <?php if (isset($errors['password'])): ?><p class="mt-1 text-sm text-rose-200"><?php echo htmlspecialchars($errors['password']); ?></p><?php else: ?><p class="mt-1 text-xs text-slate-200/70">8+ chars, 1 uppercase, 1 number, 1 special.</p><?php endif; ?>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-100">Full name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($form['full_name']); ?>" class="w-full rounded-lg border <?php echo isset($errors['full_name']) ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                    <?php if (isset($errors['full_name'])): ?><p class="mt-1 text-sm text-rose-200"><?php echo htmlspecialchars($errors['full_name']); ?></p><?php else: ?><p class="mt-1 text-xs text-slate-200/70">Enter your complete name.</p><?php endif; ?>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-100">Birth date</label>
                    <input type="date" name="birth_date" value="<?php echo htmlspecialchars($form['birth_date']); ?>" class="w-full rounded-lg border <?php echo isset($errors['birth_date']) ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                    <?php if (isset($errors['birth_date'])): ?><p class="mt-1 text-sm text-rose-200"><?php echo htmlspecialchars($errors['birth_date']); ?></p><?php else: ?><p class="mt-1 text-xs text-slate-200/70">Must be 18 years or older.</p><?php endif; ?>
                </div>
                <button class="w-full rounded-lg bg-sky-500 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-300" type="submit">Create account</button>
            </form>
        </div>
    </div>
</div>
</body>
<script>
function setupToggle(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn = document.getElementById(btnId);
    if (!input || !btn) return;
    btn.addEventListener('click', () => {
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.textContent = isPassword ? 'Hide' : 'Show';
    });
}
setupToggle('register-password', 'toggle-register-password');
</script>
</html>
