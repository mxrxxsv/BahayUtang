<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/loan_service.php';
require_once __DIR__ . '/../includes/layout.php';

requireAuth();
$userUpdateErrors = [];
$userUpdateSuccess = $_SESSION['user_flash'] ?? '';
if (isset($_SESSION['user_flash'])) {
    unset($_SESSION['user_flash']);
}
$userFormPrefill = null;
$userAction = 'update';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_action'])) {
    $userAction = $_POST['user_action'] === 'create' ? 'create' : 'update';
    $uid = (int)($_POST['update_user_id'] ?? 0);
    $username = trim($_POST['update_username'] ?? '');
    $fullName = trim($_POST['update_full_name'] ?? '');
    $birthDate = trim($_POST['update_birth_date'] ?? '');
    $password = $_POST['update_password'] ?? null;

    if ($userAction === 'create') {
        $password = $password ?? '';
        [$errors, $newId] = createUser($username, $password, $fullName, $birthDate);
        if ($errors) {
            $userUpdateErrors = $errors;
        } elseif ($newId) {
            $_SESSION['user_flash'] = 'User created successfully.';
            header('Location: ' . appUrl('dashboard.php') . '#user');
            exit;
        }
    } else {
        if ($password !== null && $password === '') {
            $password = null;
        }
        [$errors, $ok] = updateUser($uid, $username, $fullName, $birthDate, $password);
        if ($errors) {
            $userUpdateErrors = $errors;
        } elseif ($ok) {
            $_SESSION['user_flash'] = 'User updated successfully.';
            header('Location: ' . appUrl('dashboard.php') . '#user');
            exit;
        }
    }

    $userFormPrefill = [
        'id' => $userAction === 'update' ? $uid : null,
        'username' => $username,
        'full_name' => $fullName,
        'birth_date' => $birthDate,
        'action' => $userAction,
    ];
}
$loans = listLoans();
$stats = loanStats();
$current = currentUser();
$users = listUsers();

renderHeader('Dashboard');
?>
<div class="mb-6 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
    <div>
        <p class="text-sm uppercase tracking-wide text-slate-500">Dashboard</p>
        <h1 class="text-2xl font-semibold text-slate-900">Loan Overview</h1>
        <p class="text-sm text-slate-600">Logged in as <?php echo htmlspecialchars(currentUser()['full_name']); ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <button id="open-user-modal" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-800 shadow-sm transition hover:border-brand hover:text-brand" type="button">Manage User</button>
        <button id="open-create-modal" class="inline-flex items-center justify-center rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brandDark" type="button">Create Loan</button>
    </div>
</div>

<div class="grid gap-4 md:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Loans</p>
        <div class="mt-2 text-3xl font-semibold text-slate-900"><?php echo (int)$stats['total']; ?></div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Approved</p>
        <div class="mt-2 text-3xl font-semibold text-emerald-700"><?php echo (int)$stats['approved']; ?></div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Rejected</p>
        <div class="mt-2 text-3xl font-semibold text-rose-700"><?php echo (int)$stats['rejected']; ?></div>
    </div>
</div>

<div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-3 md:flex-row md:items-center md:justify-between">
        <div class="text-sm font-semibold text-slate-700">Loans</div>
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-3">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <span class="whitespace-nowrap">Filter</span>
                <input id="loan-filter" type="search" placeholder="Search" class="w-64 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <span class="whitespace-nowrap">Status</span>
                <select id="loan-status-filter" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    <option value="">All</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <span class="whitespace-nowrap">Sort</span>
                <select id="loan-sort-field" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    <option value="applied">Applied date</option>
                    <option value="name">Name</option>
                    <option value="amount">Amount</option>
                    <option value="status">Status</option>
                </select>
            </label>
            <button id="loan-sort-direction" type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand">
                <span>Desc</span>
                <span aria-hidden="true">↓</span>
            </button>
            <button id="loan-reset" type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand">
                <span>Reset</span>
                <span aria-hidden="true">↺</span>
            </button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Mobile</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Loan Amount</th>
                    <th class="px-4 py-3">Term</th>
                    <th class="px-4 py-3">Interest %</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Applied</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                <?php if (!$loans): ?>
                    <tr>
                        <td colspan="10" class="px-4 py-8 text-center text-slate-500">No loans yet.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($loans as $loan): ?>
                    <?php
                    $badge = 'bg-amber-100 text-amber-700';
                    if ($loan['status'] === 'approved') $badge = 'bg-emerald-100 text-emerald-700';
                    if ($loan['status'] === 'rejected') $badge = 'bg-rose-100 text-rose-700';
                    ?>
                    <tr class="loan-row-trigger cursor-pointer hover:bg-slate-50/70"
                        data-id="<?php echo (int)$loan['id']; ?>"
                        data-name="<?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?>"
                        data-amount="<?php echo number_format((float)$loan['loan_amount'], 2); ?>"
                        data-status="<?php echo htmlspecialchars($loan['status']); ?>"
                        data-amount-num="<?php echo (float)$loan['loan_amount']; ?>"
                        data-applied="<?php echo htmlspecialchars($loan['date_applied']); ?>"
                        data-search="<?php echo htmlspecialchars(strtolower($loan['first_name'] . ' ' . $loan['last_name'] . ' ' . $loan['mobile_no'] . ' ' . $loan['email'])); ?>"
                        data-view="<?php echo appUrl('loan_view.php?id=' . (int)$loan['id']); ?>"
                        data-edit="<?php echo appUrl('loan_form.php?id=' . (int)$loan['id']); ?>"
                        data-approve="<?php echo appUrl('loan_status.php?id=' . (int)$loan['id'] . '&status=approved'); ?>"
                        data-reject="<?php echo appUrl('loan_status.php?id=' . (int)$loan['id'] . '&status=rejected'); ?>"
                        data-delete="<?php echo appUrl('loan_delete.php?id=' . (int)$loan['id']); ?>">
                        <td class="px-4 py-3 font-semibold text-slate-800">
                            <button
                                type="button"
                                class="loan-actions-trigger inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-800 shadow-sm transition hover:border-brand hover:text-brand hover:shadow"
                                data-id="<?php echo (int)$loan['id']; ?>"
                                data-name="<?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?>"
                                data-amount="<?php echo number_format((float)$loan['loan_amount'], 2); ?>"
                                data-status="<?php echo htmlspecialchars($loan['status']); ?>"
                                data-view="<?php echo appUrl('loan_view.php?id=' . (int)$loan['id']); ?>"
                                data-edit="<?php echo appUrl('loan_form.php?id=' . (int)$loan['id']); ?>"
                                data-approve="<?php echo appUrl('loan_status.php?id=' . (int)$loan['id'] . '&status=approved'); ?>"
                                data-reject="<?php echo appUrl('loan_status.php?id=' . (int)$loan['id'] . '&status=rejected'); ?>"
                                data-delete="<?php echo appUrl('loan_delete.php?id=' . (int)$loan['id']); ?>">
                                #<?php echo (int)$loan['id']; ?>

                            </button>
                        </td>
                        <td class="px-4 py-3 text-slate-800"><?php echo htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']); ?></td>
                        <td class="px-4 py-3 text-slate-700"><?php echo htmlspecialchars($loan['mobile_no']); ?></td>
                        <td class="px-4 py-3 text-slate-700"><?php echo htmlspecialchars($loan['email']); ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?php echo number_format((float)$loan['loan_amount'], 2); ?></td>
                        <td class="px-4 py-3 text-slate-700"><?php echo (int)$loan['loan_term_months']; ?> mo</td>
                        <td class="px-4 py-3 text-slate-700"><?php echo htmlspecialchars($loan['interest_rate']); ?>%</td>
                        <td class="px-4 py-3"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?php echo $badge; ?>"><?php echo htmlspecialchars(ucfirst($loan['status'])); ?></span></td>
                        <td class="px-4 py-3 text-slate-600"><?php echo htmlspecialchars($loan['date_applied']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div id="actions-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Actions</p>
                <h2 id="actions-title" class="text-xl font-semibold text-slate-900">Loan</h2>
                <p id="actions-sub" class="text-sm text-slate-600"></p>
                <div class="mt-2 inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                    <span>Status:</span>
                    <span id="actions-status" class="rounded-full px-2 py-0.5"></span>
                </div>
            </div>
            <button id="close-actions-modal" class="rounded-full p-2 text-slate-500 transition hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <div class="mt-5 grid gap-2">
            <a id="actions-view" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-800 transition hover:border-brand hover:shadow-sm" href="#">View details<span class="text-xs text-slate-500">→</span></a>
            <a id="actions-edit" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-100" href="#">Edit loan<span class="text-xs text-slate-500">✎</span></a>
            <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                <a id="actions-approve" class="rounded-lg border border-emerald-200 px-3 py-2 text-center text-emerald-700 transition hover:bg-emerald-50" href="#">Approve</a>
                <a id="actions-reject" class="rounded-lg border border-rose-200 px-3 py-2 text-center text-rose-700 transition hover:bg-rose-50" href="#">Reject</a>
            </div>
            <a id="actions-delete" class="mt-2 flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100" href="#">Delete loan</a>
        </div>
    </div>
</div>
<div id="confirm-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-2xl border border-slate-100 bg-white/90 p-6 shadow-2xl ring-1 ring-slate-900/5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Confirmation</p>
                <h2 id="confirm-title" class="text-xl font-semibold text-slate-900">Are you sure?</h2>
                <p id="confirm-message" class="mt-1 text-sm text-slate-600">This action cannot be undone.</p>
            </div>
            <button id="close-confirm-modal" class="rounded-full p-2 text-slate-500 transition hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button id="cancel-confirm" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand">Cancel</button>
            <button id="confirm-accept" type="button" class="rounded-lg bg-gradient-to-r from-brand to-brandDark px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-brand/20 transition hover:brightness-110">Yes, continue</button>
        </div>
    </div>
</div>
<div id="user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-sm">
    <div class="w-full max-w-4xl rounded-2xl border border-slate-100 bg-white/95 p-6 shadow-2xl ring-1 ring-slate-900/5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">User management</p>
                <h2 class="text-xl font-semibold text-slate-900">Create or edit users</h2>
            </div>
            <button id="close-user-modal" class="rounded-full p-2 text-slate-500 transition hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <div id="user-flash" class="mt-4 hidden rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">User updated successfully.</div>
        <div id="user-errors" class="mt-4 hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></div>
        <div class="mt-5 grid gap-4 md:grid-cols-5">
            <div class="md:col-span-2 space-y-2 max-h-80 overflow-y-auto pr-1">
                <button type="button" id="new-user-btn"
                    class="w-full rounded-xl border border-dashed border-brand/60 bg-brand/5 px-3 py-2 text-left text-sm font-semibold text-brand shadow-sm transition hover:bg-brand/10">
                    + Add new user
                </button>
                <?php if (!$users): ?>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">No users found.</div>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <button type="button"
                        class="user-pick w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-left text-sm font-semibold text-slate-800 shadow-sm transition hover:border-brand hover:text-brand"
                        data-id="<?php echo (int)$user['id']; ?>"
                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                        data-fullname="<?php echo htmlspecialchars($user['full_name']); ?>"
                        data-birth="<?php echo htmlspecialchars($user['birth_date']); ?>">
                        <div class="flex items-center justify-between">
                            <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                            <span class="text-xs font-medium text-slate-500">#<?php echo (int)$user['id']; ?></span>
                        </div>
                        <p class="text-xs text-slate-500">@<?php echo htmlspecialchars($user['username']); ?></p>
                        <p class="text-[11px] text-slate-400">Birth: <?php echo htmlspecialchars($user['birth_date']); ?></p>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="md:col-span-3">
                <form id="user-form" method="post" class="space-y-3">
                    <input type="hidden" name="update_user_id" id="update_user_id" />
                    <input type="hidden" name="user_action" id="user_action" value="update" />
                    <div>
                        <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Username</label>
                        <input id="update_username" name="update_username" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700">Full name</label>
                        <input id="update_full_name" name="update_full_name" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium text-slate-700">Birth date</label>
                            <input id="update_birth_date" name="update_birth_date" type="date" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700">Password</label>
                            <input id="update_password" name="update_password" type="password" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                            <p id="password-hint" class="mt-1 text-xs text-slate-500">Leave blank to keep the current password.</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button id="cancel-user-modal" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand hover:text-brand">Close</button>
                        <button type="submit" class="rounded-lg bg-gradient-to-r from-brand to-brandDark px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-brand/20 transition hover:brightness-110">Save user</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div id="create-loan-modal" class="fixed inset-0 z-40 hidden flex items-center justify-center bg-slate-900/70 p-4">
    <div class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Quick create</p>
                <h2 class="text-xl font-semibold text-slate-900">New Loan</h2>
                <!-- <p class="text-sm text-slate-600">Fill the essentials; you can edit later if needed.</p> -->
            </div>
            <button id="close-create-modal" class="rounded-full p-2 text-slate-500 hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <form id="create-loan-form" class="mt-6 space-y-4" method="post" action="<?php echo appUrl('loan_form.php'); ?>">
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">First Name <span class="text-rose-600">*</span></label>
                    <input name="first_name" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">Middle Name <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Optional</span></label>
                    <input name="middle_name" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Last Name <span class="text-rose-600">*</span></label>
                    <input name="last_name" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">Gender <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">Optional</span></label>
                    <select name="gender" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Birth Date <span class="text-rose-600">*</span></label>
                    <input type="date" name="birth_date" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Mobile <span class="text-rose-600">*</span></label>
                    <input name="mobile_no" placeholder="+639XXXXXXXXX" inputmode="tel" pattern="\+63[0-9]{10}" title="Use +63 followed by 10 digits" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Email <span class="text-rose-600">*</span></label>
                    <input type="email" name="email" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Employer <span class="text-rose-600">*</span></label>
                    <input name="employer" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
            </div>
            <div>
                <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Address <span class="text-rose-600">*</span></label>
                <input name="address" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Loan Amount <span class="text-rose-600">*</span></label>
                    <input type="number" step="0.01" name="loan_amount" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Term (months) <span class="text-rose-600">*</span></label>
                    <input type="number" name="loan_term_months" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Interest Rate (%) <span class="text-rose-600">*</span></label>
                    <input type="number" step="0.01" name="interest_rate" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Date Applied <span class="text-rose-600">*</span></label>
                    <input type="date" name="date_applied" value="<?php echo date('Y-m-d'); ?>" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                </div>
                <div>
                    <label class="flex items-center gap-1 text-sm font-medium text-slate-700">Loan Purpose <span class="text-rose-600">*</span></label>
                    <textarea name="loan_purpose" rows="2" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button id="cancel-create-modal" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand hover:text-brand">Cancel</button>
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brandDark">Save & Submit</button>
            </div>
        </form>
    </div>
</div>
<div id="error-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4">
    <div class="w-full max-w-md rounded-2xl border border-rose-200 bg-white p-5 shadow-2xl">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Validation errors</p>
                <h2 class="text-lg font-semibold text-slate-900">Please fix these issues</h2>
            </div>
            <button id="close-error-modal" class="rounded-full p-2 text-slate-500 hover:bg-slate-100" type="button" aria-label="Close">✕</button>
        </div>
        <ul id="error-list" class="mt-4 list-disc space-y-1 pl-5 text-sm text-rose-700"></ul>
        <div class="mt-4 flex justify-end">
            <button id="ack-error-modal" class="rounded-lg bg-rose-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600" type="button">Got it</button>
        </div>
    </div>
</div>
<script>
    (function() {
        const actionsModal = document.getElementById('actions-modal');
        const closeActionsBtn = document.getElementById('close-actions-modal');
        const actionsTitle = document.getElementById('actions-title');
        const actionsSub = document.getElementById('actions-sub');
        const actionsStatus = document.getElementById('actions-status');
        const viewLink = document.getElementById('actions-view');
        const editLink = document.getElementById('actions-edit');
        const approveLink = document.getElementById('actions-approve');
        const rejectLink = document.getElementById('actions-reject');
        const deleteLink = document.getElementById('actions-delete');
        const actionTriggers = document.querySelectorAll('.loan-actions-trigger');
        const rowTriggers = document.querySelectorAll('.loan-row-trigger');
        const loanFilter = document.getElementById('loan-filter');
        const loanStatusFilter = document.getElementById('loan-status-filter');
        const loanSortField = document.getElementById('loan-sort-field');
        const loanSortDirection = document.getElementById('loan-sort-direction');
        const loanResetBtn = document.getElementById('loan-reset');
        const confirmModal = document.getElementById('confirm-modal');
        const confirmTitle = document.getElementById('confirm-title');
        const confirmMessage = document.getElementById('confirm-message');
        const confirmAccept = document.getElementById('confirm-accept');
        const cancelConfirm = document.getElementById('cancel-confirm');
        const closeConfirm = document.getElementById('close-confirm-modal');
        let pendingHref = null;
        let pendingAction = null;
        const userModal = document.getElementById('user-modal');
        const openUserBtn = document.getElementById('open-user-modal');
        const closeUserBtn = document.getElementById('close-user-modal');
        const cancelUserBtn = document.getElementById('cancel-user-modal');
        const newUserBtn = document.getElementById('new-user-btn');
        const userPickButtons = document.querySelectorAll('.user-pick');
        const userForm = document.getElementById('user-form');
        const userIdInput = document.getElementById('update_user_id');
        const userActionInput = document.getElementById('user_action');
        const userUsernameInput = document.getElementById('update_username');
        const userFullNameInput = document.getElementById('update_full_name');
        const userBirthInput = document.getElementById('update_birth_date');
        const userPasswordInput = document.getElementById('update_password');
        const userFlash = document.getElementById('user-flash');
        const userErrorsBox = document.getElementById('user-errors');
        const userErrorsData = <?php echo json_encode($userUpdateErrors); ?>;
        const userSuccessData = <?php echo json_encode($userUpdateSuccess); ?>;
        const userFormPrefill = <?php echo json_encode($userFormPrefill); ?>;
        const currentUserId = <?php echo (int)(currentUser()['id'] ?? 0); ?>;

        const statusClass = (status) => {
            if (status === 'approved') return 'bg-emerald-100 text-emerald-700';
            if (status === 'rejected') return 'bg-rose-100 text-rose-700';
            return 'bg-amber-100 text-amber-700';
        };

        const showActions = (source) => {
            if (!actionsModal || !source) return;
            const data = source.dataset || {};
            const id = data.id || '';
            const name = data.name || '';
            const amount = data.amount ? `PHP ${data.amount}` : '';
            const status = data.status || 'pending';
            if (actionsTitle) actionsTitle.textContent = `Loan #${id}`;
            if (actionsSub) actionsSub.textContent = name ? `${name} · ${amount}` : amount;
            if (actionsStatus) {
                actionsStatus.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                actionsStatus.className = `rounded-full px-2 py-0.5 text-xs font-semibold ${statusClass(status)}`;
            }
            if (viewLink) viewLink.href = data.view || '#';
            if (editLink) editLink.href = data.edit || '#';
            if (approveLink) approveLink.href = data.approve || '#';
            if (rejectLink) rejectLink.href = data.reject || '#';
            if (deleteLink) {
                deleteLink.href = data.delete || '#';
            }
            actionsModal.classList.remove('hidden');
            actionsModal.classList.add('flex');
        };

        const hideActions = () => {
            if (!actionsModal) return;
            actionsModal.classList.add('hidden');
            actionsModal.classList.remove('flex');
        };

        let sortDir = 'desc';

        const compareRows = (a, b) => {
            const field = loanSortField?.value || 'applied';
            const dir = sortDir === 'asc' ? 1 : -1;
            const val = (row, key) => {
                if (key === 'name') return (row.dataset.name || '').toLowerCase();
                if (key === 'amount') return parseFloat(row.dataset.amountNum || '0');
                if (key === 'status') return (row.dataset.status || '').toLowerCase();
                if (key === 'applied') return row.dataset.applied || '';
                return '';
            };
            const av = val(a, field);
            const bv = val(b, field);
            if (typeof av === 'number' && typeof bv === 'number') {
                return av === bv ? 0 : (av > bv ? dir : -dir);
            }
            return av === bv ? 0 : (av > bv ? dir : -dir);
        };

        const applyFilters = () => {
            const q = (loanFilter?.value || '').toLowerCase().trim();
            const status = (loanStatusFilter?.value || '').toLowerCase();
            const rows = Array.from(rowTriggers);
            rows.forEach(row => {
                const text = row.dataset.search || row.textContent.toLowerCase();
                const rowStatus = (row.dataset.status || '').toLowerCase();
                const matchesText = q === '' || text.includes(q);
                const matchesStatus = status === '' || rowStatus === status;
                row.classList.toggle('hidden', !(matchesText && matchesStatus));
            });

            const sorted = rows.sort(compareRows);
            const tbody = rows[0]?.parentElement;
            if (tbody) {
                sorted.forEach(row => tbody.appendChild(row));
            }
        };

        const hideConfirm = () => {
            if (!confirmModal) return;
            confirmModal.classList.add('hidden');
            confirmModal.classList.remove('flex');
            pendingHref = null;
            pendingAction = null;
        };

        const showConfirm = (title, message, href, action) => {
            if (!confirmModal || !confirmAccept) return;
            pendingHref = href;
            pendingAction = action || null;
            if (confirmTitle) confirmTitle.textContent = title || 'Are you sure?';
            if (confirmMessage) confirmMessage.textContent = message || 'Please confirm this action.';
            confirmModal.classList.remove('hidden');
            confirmModal.classList.add('flex');
        };

        if (confirmAccept) {
            confirmAccept.addEventListener('click', () => {
                if (pendingAction) {
                    pendingAction();
                } else if (pendingHref) {
                    window.location.href = pendingHref;
                }
                hideConfirm();
            });
        }
        if (cancelConfirm) cancelConfirm.addEventListener('click', hideConfirm);
        if (closeConfirm) closeConfirm.addEventListener('click', hideConfirm);
        if (confirmModal) {
            confirmModal.addEventListener('click', (e) => {
                if (e.target === confirmModal) hideConfirm();
            });
        }

        const showUserErrors = (messages) => {
            if (!userErrorsBox) return;
            if (!messages || Object.keys(messages).length === 0) {
                userErrorsBox.classList.add('hidden');
                userErrorsBox.textContent = '';
                return;
            }
            userErrorsBox.classList.remove('hidden');
            userErrorsBox.textContent = Object.values(messages).join(' ');
        };

        const showUserFlash = (message) => {
            if (!userFlash) return;
            if (!message) {
                userFlash.classList.add('hidden');
                return;
            }
            userFlash.textContent = message;
            userFlash.classList.remove('hidden');
        };

        const highlightUser = (btn) => {
            userPickButtons.forEach(b => b.classList.remove('border-brand', 'text-brand', 'bg-brand/5'));
            const newBtn = document.getElementById('new-user-btn');
            if (newBtn) newBtn.classList.remove('border-brand', 'text-brand', 'bg-brand/10');
            if (btn) btn.classList.add('border-brand', 'text-brand', 'bg-brand/5');
        };

        const setPasswordRequired = (required) => {
            if (userPasswordInput) {
                userPasswordInput.required = required;
            }
            const passwordHint = document.getElementById('password-hint');
            if (passwordHint) {
                passwordHint.textContent = required ? 'Password is required when creating a user.' : 'Leave blank to keep the current password.';
            }
        };

        const setCreateMode = (prefill = {}) => {
            if (!userForm) return;
            if (userActionInput) userActionInput.value = 'create';
            if (userIdInput) userIdInput.value = '';
            if (userUsernameInput) userUsernameInput.value = prefill.username || '';
            if (userFullNameInput) userFullNameInput.value = prefill.full_name || '';
            if (userBirthInput) userBirthInput.value = prefill.birth_date || '';
            if (userPasswordInput) userPasswordInput.value = '';
            setPasswordRequired(true);
            highlightUser(document.getElementById('new-user-btn'));
        };

        const populateUser = (btn) => {
            if (!btn || !userForm) return;
            if (userActionInput) userActionInput.value = 'update';
            if (userIdInput) userIdInput.value = btn.dataset.id || '';
            if (userUsernameInput) userUsernameInput.value = btn.dataset.username || '';
            if (userFullNameInput) userFullNameInput.value = btn.dataset.fullname || '';
            if (userBirthInput) userBirthInput.value = btn.dataset.birth || '';
            if (userPasswordInput) userPasswordInput.value = '';
            setPasswordRequired(false);
            highlightUser(btn);
        };

        const showUserModal = () => {
            if (!userModal) return;
            userModal.classList.remove('hidden');
            userModal.classList.add('flex');
            if (!userIdInput?.value && userPickButtons.length) {
                const match = Array.from(userPickButtons).find(btn => parseInt(btn.dataset.id, 10) === currentUserId);
                populateUser(match || userPickButtons[0]);
            }
        };

        const hideUserModal = () => {
            if (!userModal) return;
            userModal.classList.add('hidden');
            userModal.classList.remove('flex');
        };

        actionTriggers.forEach(btn => btn.addEventListener('click', () => showActions(btn)));
        rowTriggers.forEach(row => row.addEventListener('click', (e) => {
            // If user clicks the small button inside, let that handler run; otherwise row opens sheet.
            const button = e.target.closest('.loan-actions-trigger');
            if (button) {
                showActions(button);
            } else {
                showActions(row);
            }
        }));

        if (loanFilter) loanFilter.addEventListener('input', applyFilters);
        if (loanStatusFilter) loanStatusFilter.addEventListener('change', applyFilters);
        if (loanSortField) loanSortField.addEventListener('change', applyFilters);
        if (loanSortDirection) {
            loanSortDirection.addEventListener('click', () => {
                sortDir = sortDir === 'asc' ? 'desc' : 'asc';
                loanSortDirection.innerHTML = sortDir === 'asc' ? '<span>Asc</span><span aria-hidden="true">↑</span>' : '<span>Desc</span><span aria-hidden="true">↓</span>';
                applyFilters();
            });
        }
        if (loanResetBtn) {
            loanResetBtn.addEventListener('click', () => {
                if (loanFilter) loanFilter.value = '';
                if (loanStatusFilter) loanStatusFilter.value = '';
                if (loanSortField) loanSortField.value = 'applied';
                sortDir = 'desc';
                if (loanSortDirection) loanSortDirection.innerHTML = '<span>Desc</span><span aria-hidden="true">↓</span>';
                applyFilters();
            });
        }
        applyFilters();
        if (closeActionsBtn) closeActionsBtn.addEventListener('click', hideActions);
        if (actionsModal) actionsModal.addEventListener('click', (e) => {
            if (e.target === actionsModal) hideActions();
        });

        // User modal interactions
        if (openUserBtn) openUserBtn.addEventListener('click', () => {
            showUserModal();
            showUserErrors(userErrorsData);
            showUserFlash(userSuccessData);
            if (userFormPrefill && userFormPrefill.action === 'create') {
                setCreateMode(userFormPrefill);
            } else if (userFormPrefill && userFormPrefill.action === 'update') {
                const match = Array.from(userPickButtons).find(btn => parseInt(btn.dataset.id, 10) === parseInt(userFormPrefill.id || '0', 10));
                if (match) {
                    populateUser(match);
                }
            }
        });
        if (newUserBtn) newUserBtn.addEventListener('click', () => {
            setCreateMode();
            showUserErrors({});
            showUserFlash('');
        });
        userPickButtons.forEach(btn => btn.addEventListener('click', () => {
            populateUser(btn);
            showUserErrors({});
            showUserFlash('');
        }));
        if (closeUserBtn) closeUserBtn.addEventListener('click', hideUserModal);
        if (cancelUserBtn) cancelUserBtn.addEventListener('click', hideUserModal);
        if (userModal) {
            userModal.addEventListener('click', (e) => {
                if (e.target === userModal) hideUserModal();
            });
        }
        if (userForm) {
            userForm.addEventListener('submit', () => {
                // Direct submit; no confirmation dialog
            });
        }
        if (userErrorsData && Object.keys(userErrorsData).length) {
            showUserModal();
            showUserErrors(userErrorsData);
            if (userFormPrefill && userFormPrefill.action === 'create') {
                setCreateMode(userFormPrefill);
            } else if (userFormPrefill && userFormPrefill.action === 'update') {
                const match = Array.from(userPickButtons).find(btn => parseInt(btn.dataset.id, 10) === parseInt(userFormPrefill.id || '0', 10));
                if (match) populateUser(match);
            }
        }
        if (userSuccessData) {
            showUserModal();
            showUserFlash(userSuccessData);
        }

        // Confirmations for delete and status changes inside the actions sheet
        if (deleteLink) {
            deleteLink.addEventListener('click', (e) => {
                e.preventDefault();
                hideActions();
                showConfirm('Delete this loan?', 'This action cannot be undone.', deleteLink.href);
            });
        }
        if (approveLink) {
            approveLink.addEventListener('click', (e) => {
                e.preventDefault();
                hideActions();
                showConfirm('Approve this loan?', 'Status will be set to approved.', approveLink.href);
            });
        }
        if (rejectLink) {
            rejectLink.addEventListener('click', (e) => {
                e.preventDefault();
                hideActions();
                showConfirm('Reject this loan?', 'Status will be set to rejected.', rejectLink.href);
            });
        }

        const modal = document.getElementById('create-loan-modal');
        const openBtn = document.getElementById('open-create-modal');
        const closeBtn = document.getElementById('close-create-modal');
        const cancelBtn = document.getElementById('cancel-create-modal');
        const form = document.getElementById('create-loan-form');
        const errorModal = document.getElementById('error-modal');
        const errorList = document.getElementById('error-list');
        const closeErrorBtn = document.getElementById('close-error-modal');
        const ackErrorBtn = document.getElementById('ack-error-modal');
        if (!modal || !openBtn) return;
        const show = () => modal.classList.remove('hidden');
        const hide = () => modal.classList.add('hidden');
        openBtn.addEventListener('click', show);
        if (closeBtn) closeBtn.addEventListener('click', hide);
        if (cancelBtn) cancelBtn.addEventListener('click', hide);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) hide();
        });

        const showErrors = (messages) => {
            if (!errorModal || !errorList) return;
            errorList.innerHTML = '';
            messages.forEach(msg => {
                const li = document.createElement('li');
                li.textContent = msg;
                errorList.appendChild(li);
            });
            errorModal.classList.remove('hidden');
        };
        const hideErrors = () => errorModal && errorModal.classList.add('hidden');
        if (closeErrorBtn) closeErrorBtn.addEventListener('click', hideErrors);
        if (ackErrorBtn) ackErrorBtn.addEventListener('click', hideErrors);
        if (errorModal) {
            errorModal.addEventListener('click', (e) => {
                if (e.target === errorModal) hideErrors();
            });
        }

        const isAdult = (dateStr) => {
            const dob = new Date(dateStr);
            if (Number.isNaN(dob.getTime())) return false;
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const m = today.getMonth() - dob.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
            return age >= 18;
        };

        const validEmail = (email) => /.+@.+\..+/.test(email);
        const validMobile = (mobile) => /^[0-9+\-\s]{7,15}$/.test(mobile);

        if (form) {
            form.addEventListener('submit', (e) => {
                const messages = [];
                const data = new FormData(form);
                const birth = data.get('birth_date') || '';
                const employer = (data.get('employer') || '').toString().trim();
                const loanAmount = parseFloat(data.get('loan_amount'));
                const term = parseInt(data.get('loan_term_months'), 10);
                const interest = parseFloat(data.get('interest_rate'));
                const mobile = (data.get('mobile_no') || '').toString().trim();
                const email = (data.get('email') || '').toString().trim();

                if (!isAdult(birth)) messages.push('Borrower must be at least 18 years old.');
                if (!employer) messages.push('Employer is required.');
                if (!(loanAmount > 0)) messages.push('Loan amount must be greater than 0.');
                if (!(term >= 1 && term <= 60)) messages.push('Loan term must be between 1 and 60 months.');
                if (!(interest > 0)) messages.push('Interest rate must be greater than 0.');
                if (!validMobile(mobile)) messages.push('Enter a valid mobile number.');
                if (!validEmail(email)) messages.push('Enter a valid email address.');

                if (messages.length) {
                    e.preventDefault();
                    showErrors(messages);
                }
            });
        }
    })();
</script>
<?php renderFooter(); ?>