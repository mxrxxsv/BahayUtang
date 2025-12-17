<?php
function renderHeader(string $title = 'Loan App'): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"UTF-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n<title>{$safeTitle}</title>\n<script src=\"https://cdn.tailwindcss.com\"></script>\n<script>tailwind.config = { theme: { extend: { colors: { brand: '#2563eb', brandDark: '#1d4ed8' } } } }</script>\n</head>\n<body class=\"min-h-screen bg-slate-50 text-slate-900\">\n<header class=\"border-b border-slate-200 bg-white/80 backdrop-blur\">\n  <div class=\"mx-auto flex max-w-6xl items-center justify-between px-6 py-4\">\n    <a class=\"text-xl font-semibold text-brand hover:text-brandDark transition\" href=\"" . appUrl('dashboard.php') . "\">Bahay Utang</a>\n    <div class=\"flex items-center gap-3\">\n      <a class=\"rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:border-red-500 hover:text-red-500 transition\" href=\"" . appUrl('logout.php') . "\">Logout</a>\n    </div>\n  </div>\n</header>\n<main class=\"mx-auto max-w-6xl px-6 py-6\">\n";
}

function renderFooter(): void
{
    echo "</main>\n</body>\n</html>";
}
