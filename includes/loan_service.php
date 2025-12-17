<?php
require_once __DIR__ . '/config.php';

function calculateAge(string $birthDate): int
{
    $dob = new DateTime($birthDate);
    $today = new DateTime('today');
    return (int)$dob->diff($today)->y;
}

function validateLoan(array $data): array
{
    $errors = [];

    if (calculateAge($data['birth_date']) < 18) {
        $errors['birth_date'] = 'Borrower must be at least 18 years old.';
    }
    if (empty($data['employer'])) {
        $errors['employer'] = 'Employer is required.';
    }
    if (!is_numeric($data['loan_amount']) || (float)$data['loan_amount'] <= 0) {
        $errors['loan_amount'] = 'Loan amount must be greater than 0.';
    }
    $term = (int)$data['loan_term_months'];
    if ($term < 1 || $term > 60) {
        $errors['loan_term_months'] = 'Loan term must be between 1 and 60 months.';
    }
    if (!is_numeric($data['interest_rate']) || (float)$data['interest_rate'] <= 0) {
        $errors['interest_rate'] = 'Interest rate must be greater than 0.';
    }

    return $errors;
}

function createLoan(array $data): array
{
    $errors = validateLoan($data);
    if ($errors) {
        return [$errors, null];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO loans (first_name, middle_name, last_name, gender, birth_date, mobile_no, email, address, employer, loan_amount, loan_term_months, interest_rate, status, loan_purpose, date_applied) VALUES (:first_name, :middle_name, :last_name, :gender, :birth_date, :mobile_no, :email, :address, :employer, :loan_amount, :loan_term_months, :interest_rate, :status, :loan_purpose, :date_applied)');
    $stmt->execute([
        ':first_name' => $data['first_name'],
        ':middle_name' => $data['middle_name'] ?? '',
        ':last_name' => $data['last_name'],
        ':gender' => $data['gender'],
        ':birth_date' => $data['birth_date'],
        ':mobile_no' => $data['mobile_no'],
        ':email' => $data['email'],
        ':address' => $data['address'],
        ':employer' => $data['employer'],
        ':loan_amount' => $data['loan_amount'],
        ':loan_term_months' => $data['loan_term_months'],
        ':interest_rate' => $data['interest_rate'],
        ':status' => 'pending',
        ':loan_purpose' => $data['loan_purpose'],
        ':date_applied' => $data['date_applied'] ?? date('Y-m-d')
    ]);

    return [[], $pdo->lastInsertId()];
}

function updateLoan(int $id, array $data): array
{
    $errors = validateLoan($data);
    if ($errors) {
        return [$errors, null];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('UPDATE loans SET first_name=:first_name, middle_name=:middle_name, last_name=:last_name, gender=:gender, birth_date=:birth_date, mobile_no=:mobile_no, email=:email, address=:address, employer=:employer, loan_amount=:loan_amount, loan_term_months=:loan_term_months, interest_rate=:interest_rate, loan_purpose=:loan_purpose, date_applied=:date_applied WHERE id=:id');
    $stmt->execute([
        ':first_name' => $data['first_name'],
        ':middle_name' => $data['middle_name'] ?? '',
        ':last_name' => $data['last_name'],
        ':gender' => $data['gender'],
        ':birth_date' => $data['birth_date'],
        ':mobile_no' => $data['mobile_no'],
        ':email' => $data['email'],
        ':address' => $data['address'],
        ':employer' => $data['employer'],
        ':loan_amount' => $data['loan_amount'],
        ':loan_term_months' => $data['loan_term_months'],
        ':interest_rate' => $data['interest_rate'],
        ':loan_purpose' => $data['loan_purpose'],
        ':date_applied' => $data['date_applied'] ?? date('Y-m-d'),
        ':id' => $id
    ]);

    return [[], $id];
}

function setLoanStatus(int $id, string $status): void
{
    $allowed = ['pending', 'approved', 'rejected'];
    if (!in_array($status, $allowed, true)) {
        return;
    }
    $pdo = getPDO();
    $stmt = $pdo->prepare('UPDATE loans SET status = :status WHERE id = :id');
    $stmt->execute([
        ':status' => $status,
        ':id' => $id,
    ]);
}

function deleteLoan(int $id): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM loans WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function getLoan(int $id): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM loans WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $loan = $stmt->fetch();
    return $loan ?: null;
}

function listLoans(): array
{
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT * FROM loans ORDER BY date_applied DESC, id DESC');
    return $stmt->fetchAll();
}

function loanStats(): array
{
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT status, COUNT(*) AS cnt FROM loans GROUP BY status');
    $base = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
    foreach ($stmt as $row) {
        $status = $row['status'];
        $base['total'] += (int)$row['cnt'];
        if (isset($base[$status])) {
            $base[$status] = (int)$row['cnt'];
        }
    }
    return $base;
}
