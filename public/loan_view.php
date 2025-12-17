<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/loan_service.php';
require_once __DIR__ . '/../includes/layout.php';

requireAuth();

if (!isset($_GET['id'])) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}
$id = (int)$_GET['id'];
$loan = getLoan($id);
if (!$loan) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

renderHeader('View Loan');
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <p class="text-sm uppercase tracking-wide text-slate-500">Loan #<?php echo (int)$loan['id']; ?></p>
        <h1 class="text-2xl font-semibold text-slate-900"><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></h1>
        <p class="text-sm text-slate-600">Status: <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?php echo $loan['status'] === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($loan['status'] === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'); ?>"><?php echo htmlspecialchars(ucfirst($loan['status'])); ?></span></p>
    </div>
    <div class="flex items-center gap-2">
        <a class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:border-brand hover:text-brand" href="<?php echo appUrl('dashboard.php'); ?>">Back</a>
        <a class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brandDark" href="<?php echo appUrl('loan_form.php?id=' . (int)$loan['id']); ?>">Edit</a>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Applicant</h2>
        <dl class="space-y-2 text-sm text-slate-800">
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Name</dt><dd><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['middle_name'] . ' ' . $loan['last_name']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Gender</dt><dd><?php echo htmlspecialchars($loan['gender']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Birth Date</dt><dd><?php echo htmlspecialchars($loan['birth_date']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Mobile</dt><dd><?php echo htmlspecialchars($loan['mobile_no']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Email</dt><dd><?php echo htmlspecialchars($loan['email']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Address</dt><dd class="text-right"><?php echo htmlspecialchars($loan['address']); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Employer</dt><dd><?php echo htmlspecialchars($loan['employer']); ?></dd></div>
        </dl>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Loan</h2>
        <dl class="space-y-2 text-sm text-slate-800">
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Amount</dt><dd><?php echo number_format((float)$loan['loan_amount'], 2); ?></dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Term</dt><dd><?php echo (int)$loan['loan_term_months']; ?> months</dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Interest</dt><dd><?php echo htmlspecialchars($loan['interest_rate']); ?>%</dd></div>
            <div class="flex justify-between"><dt class="font-medium text-slate-600">Applied</dt><dd><?php echo htmlspecialchars($loan['date_applied']); ?></dd></div>
            <div><dt class="font-medium text-slate-600">Purpose</dt><dd class="mt-1 text-slate-800"><?php echo nl2br(htmlspecialchars($loan['loan_purpose'])); ?></dd></div>
        </dl>
    </div>
</div>
<?php renderFooter(); ?>
