<?php
require_once __DIR__ . '/../includes/auth.php';

if (currentUser()) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$error = '';
$success = isset($_GET['registered']) ? 'Account created. You can now sign in.' : '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (login($username, $password)) {
        header('Location: ' . appUrl('dashboard.php'));
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bahay Utang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#2563eb',
                        brandDark: '#1d4ed8'
                    }
                }
            }
        }
    </script>
</head>

<body class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 text-slate-50">
    <div class="mx-auto flex min-h-screen max-w-6xl items-center justify-center px-6 py-12">
        <div class="grid w-full gap-10 lg:grid-cols-[1.1fr_0.9fr] items-center">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-sky-100">Bahay Utang</span>
                <h1 class="text-4xl font-semibold leading-tight text-white">Manage your loan applications with a clean, modern workspace.</h1>
                <p class="text-slate-200/80">Securely capture applicant details, review submissions, and keep everything organized in one streamlined dashboard.</p>
                <div class="flex flex-wrap gap-3 text-sm text-slate-200/80">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Built on PHP + MySQL</span>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1"><span class="h-2 w-2 rounded-full bg-sky-400"></span>Fast setup</span>
                </div>
            </div>
            <div class="rounded-2xl bg-white/10 p-8 shadow-2xl shadow-sky-900/30 backdrop-blur">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-2xl font-semibold text-white">Sign in</h2>
                    <!-- <span class="text-xs font-medium uppercase tracking-wide text-slate-200/70">Admin access</span> -->
                    <!-- <a class="text-xs font-medium uppercase tracking-wide text-slate-200/70 hover:text-white" href="<?php echo appUrl('register.php'); ?>">Register</a> -->
                </div>
                <?php if ($success): ?>
                    <div class="mb-4 rounded-lg border border-emerald-400/60 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-50 shadow-sm"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="mb-4 rounded-lg border border-rose-400/60 bg-rose-500/10 px-4 py-3 text-sm text-rose-50 shadow-sm"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post" class="space-y-4" novalidate>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-100">Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" class="w-full rounded-lg border <?php echo $error ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                        <?php if ($error): ?><p class="mt-1 text-sm text-rose-200">Check your username.</p><?php endif; ?>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-100">Password</label>
                        <div class="relative">
                            <input id="login-password" type="password" name="password" class="w-full rounded-lg border <?php echo $error ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-400/60' : 'border-white/10 focus:border-sky-400 focus:ring-sky-500/50'; ?> bg-white/5 px-3 py-2 pr-12 text-white placeholder:text-slate-200/60 focus:outline-none focus:ring-2" required>
                            <button type="button" id="toggle-login-password" class="absolute inset-y-0 right-0 flex items-center px-3 text-xs font-semibold text-slate-200/80 hover:text-white">Show</button>
                        </div>
                        <?php if ($error): ?><p class="mt-1 text-sm text-rose-200">Check your password.</p><?php endif; ?>
                    </div>
                    <button class="w-full rounded-lg bg-sky-500 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-300" type="submit">Login</button>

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
    setupToggle('login-password', 'toggle-login-password');
</script>

</html>