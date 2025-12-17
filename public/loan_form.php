<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/loan_service.php';
require_once __DIR__ . '/../includes/layout.php';

requireAuth();

$loanId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$loan = $loanId ? getLoan($loanId) : null;

// Default form values
$formData = $loan ?? [
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'gender' => 'Male',
    'birth_date' => '',
    'mobile_no' => '',
    'email' => '',
    'address' => '',
    'employer' => '',
    'loan_amount' => '',
    'loan_term_months' => '',
    'interest_rate' => '',
    'loan_purpose' => '',
    'date_applied' => date('Y-m-d')
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'middle_name' => trim($_POST['middle_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'gender' => $_POST['gender'] ?? 'Male',
        'birth_date' => $_POST['birth_date'] ?? '',
        'mobile_no' => trim($_POST['mobile_no'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'employer' => trim($_POST['employer'] ?? ''),
        'loan_amount' => $_POST['loan_amount'] ?? '',
        'loan_term_months' => $_POST['loan_term_months'] ?? '',
        'interest_rate' => $_POST['interest_rate'] ?? '',
        'loan_purpose' => trim($_POST['loan_purpose'] ?? ''),
        'date_applied' => $_POST['date_applied'] ?? date('Y-m-d')
    ];

    if ($loanId) {
        [$errors, $id] = updateLoan($loanId, $formData);
    } else {
        [$errors, $id] = createLoan($formData);
    }

    if (!$errors) {
        header('Location: ' . appUrl('dashboard.php'));
        exit;
    }
}

renderHeader($loanId ? 'Edit Loan' : 'New Loan');
?>
<div class="mb-6 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
    <div>
        <p class="text-sm uppercase tracking-wide text-slate-500"><?php echo $loanId ? 'Update' : 'Create'; ?></p>
        <h1 class="text-2xl font-semibold text-slate-900"><?php echo $loanId ? 'Edit Loan' : 'New Loan'; ?></h1>
    </div>
    <a class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand hover:text-brand" href="<?php echo appUrl('dashboard.php'); ?>">Back</a>
</div>
<?php if ($errors): ?>
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Please fix the errors below before saving.</div>
<?php endif; ?>
<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form id="loan-form" method="post" class="grid grid-cols-1 gap-4 md:grid-cols-2" novalidate>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">First Name <span class="text-rose-600">*</span></label>
            <input type="text" name="first_name" placeholder="Juan" class="w-full rounded-lg border <?php echo isset($errors['first_name']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['first_name']); ?>" required>
            <?php if (isset($errors['first_name'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['first_name']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">Middle Name <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Optional</span></label>
            <input type="text" name="middle_name" placeholder="Reyes" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['middle_name']); ?>">
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Last Name <span class="text-rose-600">*</span></label>
            <input type="text" name="last_name" placeholder="Dela Cruz" class="w-full rounded-lg border <?php echo isset($errors['last_name']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['last_name']); ?>" required>
            <?php if (isset($errors['last_name'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['last_name']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">Gender <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Optional</span></label>
            <select name="gender" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <option value="Male" <?php echo $formData['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo $formData['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo $formData['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Birth Date <span class="text-rose-600">*</span></label>
            <input type="date" name="birth_date" class="w-full rounded-lg border <?php echo isset($errors['birth_date']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['birth_date']); ?>" required>
            <?php if (isset($errors['birth_date'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['birth_date']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Mobile No <span class="text-rose-600">*</span></label>
            <input type="text" name="mobile_no" placeholder="+639XXXXXXXXX" inputmode="tel" pattern="\+63[0-9]{10}" title="Use +63 followed by 10 digits" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['mobile_no']); ?>" required>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Email <span class="text-rose-600">*</span></label>
            <input type="email" name="email" placeholder="juan@example.com" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['email']); ?>" required>
        </div>
        <div class="space-y-1 md:col-span-2">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Address <span class="text-rose-600">*</span></label>
            <input type="text" name="address" placeholder="123 Mabini St, QC" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['address']); ?>" required>
        </div>
        <div class="space-y-1 md:col-span-2">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Employer <span class="text-rose-600">*</span></label>
            <input type="text" name="employer" placeholder="ACME Corp." class="w-full rounded-lg border <?php echo isset($errors['employer']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['employer']); ?>" required>
            <?php if (isset($errors['employer'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['employer']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Loan Amount <span class="text-rose-600">*</span></label>
            <input type="number" step="0.01" name="loan_amount" placeholder="50000" class="w-full rounded-lg border <?php echo isset($errors['loan_amount']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['loan_amount']); ?>" required>
            <?php if (isset($errors['loan_amount'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['loan_amount']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Loan Term (months) <span class="text-rose-600">*</span></label>
            <input type="number" name="loan_term_months" placeholder="24" class="w-full rounded-lg border <?php echo isset($errors['loan_term_months']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['loan_term_months']); ?>" required>
            <?php if (isset($errors['loan_term_months'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['loan_term_months']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Interest Rate (%) <span class="text-rose-600">*</span></label>
            <input type="number" step="0.01" name="interest_rate" placeholder="5.5" class="w-full rounded-lg border <?php echo isset($errors['interest_rate']) ? 'border-rose-300' : 'border-slate-200'; ?> bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['interest_rate']); ?>" required>
            <?php if (isset($errors['interest_rate'])): ?><p class="text-sm text-rose-600"><?php echo htmlspecialchars($errors['interest_rate']); ?></p><?php endif; ?>
        </div>
        <div class="space-y-1">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Date Applied <span class="text-rose-600">*</span></label>
            <input type="date" name="date_applied" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" value="<?php echo htmlspecialchars($formData['date_applied']); ?>" required>
        </div>
        <div class="space-y-1 md:col-span-2">
            <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Loan Purpose <span class="text-rose-600">*</span></label>
            <textarea name="loan_purpose" placeholder="Home repairs and utility consolidation" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-900 shadow-inner focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" rows="2" required><?php echo htmlspecialchars($formData['loan_purpose']); ?></textarea>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-end gap-3 md:col-span-2">
            <a class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand" href="<?php echo appUrl('dashboard.php'); ?>">Cancel</a>
            <button class="inline-flex items-center justify-center rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white shadow-md transition hover:bg-brandDark focus:outline-none focus:ring-2 focus:ring-brand/40" type="submit">Save Loan</button>
        </div>
    </form>
</div>
<div id="confirm-save-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4">
    <div class="w-full max-w-md rounded-2xl border border-slate-100 bg-white/95 p-6 shadow-2xl ring-1 ring-slate-900/5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Confirmation</p>
                <h2 class="text-xl font-semibold text-slate-900">Save changes?</h2>
                <p class="mt-1 text-sm text-slate-600">This will update the loan details.</p>
            </div>
            <button id="close-confirm-save" class="rounded-full p-2 text-slate-500 transition hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button id="cancel-confirm-save" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand">Cancel</button>
            <button id="accept-confirm-save" type="button" class="rounded-lg bg-gradient-to-r from-brand to-brandDark px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-brand/20 transition hover:brightness-110">Yes, save</button>
        </div>
    </div>
</div>
<script>
(function() {
    const isEdit = <?php echo $loanId ? 'true' : 'false'; ?>;
    if (!isEdit) return;
    const form = document.getElementById('loan-form');
    const modal = document.getElementById('confirm-save-modal');
    const closeBtn = document.getElementById('close-confirm-save');
    const cancelBtn = document.getElementById('cancel-confirm-save');
    const acceptBtn = document.getElementById('accept-confirm-save');
    if (!form || !modal) return;

    const show = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };
    const hide = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    form.addEventListener('submit', (e) => {
        if (modal.classList.contains('hidden')) {
            e.preventDefault();
            show();
        }
    });

    if (acceptBtn) acceptBtn.addEventListener('click', () => {
        hide();
        form.submit();
    });
    if (cancelBtn) cancelBtn.addEventListener('click', hide);
    if (closeBtn) closeBtn.addEventListener('click', hide);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) hide();
    });
})();
</script>
<?php renderFooter(); ?>
