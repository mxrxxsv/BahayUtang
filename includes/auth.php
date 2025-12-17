<?php
require_once __DIR__ . '/config.php';

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireAuth(): void
{
    if (!currentUser()) {
        header('Location: ' . appUrl('index.php'));
        exit;
    }
}

function login(string $username, string $password): bool
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'birth_date' => $user['birth_date']
        ];
        return true;
    }
    return false;
}

function validatePasswordStrength(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must include at least one uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must include at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must include at least one special character.';
    }
    return null;
}

function validateBirthDate(string $birthDate): ?string
{
    try {
        $dob = new DateTime($birthDate);
        $today = new DateTime('today');
        $age = (int)$dob->diff($today)->y;
        if ($age < 18) {
            return 'Birth date must indicate age 18 or older.';
        }
    } catch (Exception $e) {
        return 'Invalid birth date.';
    }
    return null;
}

function createUser(string $username, string $password, string $fullName, string $birthDate): array
{
    $errors = [];
    if ($username === '') {
        $errors['username'] = 'Username is required.';
    }
    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required.';
    }
    if ($birthDate === '') {
        $errors['birth_date'] = 'Birth date is required.';
    } elseif ($birthError = validateBirthDate($birthDate)) {
        $errors['birth_date'] = $birthError;
    }
    if ($passwordError = validatePasswordStrength($password)) {
        $errors['password'] = $passwordError;
    }

    if ($errors) {
        return [$errors, null];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :u');
    $stmt->execute([':u' => $username]);
    if ((int)$stmt->fetchColumn() > 0) {
        $errors['username'] = 'Username already exists.';
        return [$errors, null];
    }

    $stmt = $pdo->prepare('INSERT INTO users (username, password, full_name, birth_date) VALUES (:u, :p, :f, :b)');
    $stmt->execute([
        ':u' => $username,
        ':p' => password_hash($password, PASSWORD_DEFAULT),
        ':f' => $fullName,
        ':b' => $birthDate,
    ]);

    return [[], $pdo->lastInsertId()];
}

function listUsers(): array
{
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT id, username, full_name, birth_date FROM users ORDER BY id DESC');
    return $stmt->fetchAll();
}

function updateUser(int $id, string $username, string $fullName, string $birthDate, ?string $password = null): array
{
    $errors = [];
    if ($username === '') {
        $errors['username'] = 'Username is required.';
    }
    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required.';
    }
    if ($birthDate === '') {
        $errors['birth_date'] = 'Birth date is required.';
    } elseif ($birthError = validateBirthDate($birthDate)) {
        $errors['birth_date'] = $birthError;
    }
    if ($password !== null && $password !== '') {
        if ($passwordError = validatePasswordStrength($password)) {
            $errors['password'] = $passwordError;
        }
    }

    if ($errors) {
        return [$errors, false];
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :u AND id != :id');
    $stmt->execute([':u' => $username, ':id' => $id]);
    if ((int)$stmt->fetchColumn() > 0) {
        $errors['username'] = 'Username already exists.';
        return [$errors, false];
    }

    $set = 'username = :u, full_name = :f, birth_date = :b';
    $params = [
        ':u' => $username,
        ':f' => $fullName,
        ':b' => $birthDate,
        ':id' => $id,
    ];
    if ($password !== null && $password !== '') {
        $set .= ', password = :p';
        $params[':p'] = password_hash($password, PASSWORD_DEFAULT);
    }

    $stmt = $pdo->prepare("UPDATE users SET {$set} WHERE id = :id");
    $stmt->execute($params);

    // Keep session user in sync when updating own account
    if (isset($_SESSION['user']) && (int)$_SESSION['user']['id'] === $id) {
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['birth_date'] = $birthDate;
    }

    return [[], true];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
