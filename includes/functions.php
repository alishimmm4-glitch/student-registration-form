<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Karachi');

/* ---------- Settings ---------- */
const DATA_FILE      = __DIR__ . '/../data/registrations.php';
const ADMIN_PASSWORD = 'Admin@2027';   // CHANGE THIS before going live
const ID_PREFIX      = 'TSG';

/* ---------- Data ---------- */
function departments(): array
{
    return [
        'cs'   => 'Computer Science',
        'se'   => 'Software Engineering',
        'ee'   => 'Electrical Engineering',
        'bba'  => 'Business Administration',
        'math' => 'Mathematics',
        'phy'  => 'Physics',
    ];
}

/* ---------- Helpers ---------- */
function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function old(array $data, string $key): string
{
    return isset($data[$key]) ? clean((string)$data[$key]) : '';
}

/* ---------- Session + CSRF protection ---------- */
function startSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function csrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValid($token): bool
{
    startSession();
    return isset($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

/* ---------- Validation ---------- */
function validateStudent(array $input, array $departments): array
{
    $errors = [];
    $required = [
        'name'       => 'Full name',
        'email'      => 'Email address',
        'phone'      => 'Phone number',
        'department' => 'Department',
    ];

    foreach ($required as $field => $label) {
        if (trim((string)($input[$field] ?? '')) === '') {
            $errors[$field] = "$label is required.";
        }
    }

    if (!isset($errors['name']) && !preg_match("/^[\p{L} .'-]{3,60}$/u", trim($input['name']))) {
        $errors['name'] = 'Enter a valid name (3–60 letters).';
    }

    if (!isset($errors['email']) && !filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter an email like name@example.com.';
    }

    if (!isset($errors['phone'])) {
        $digits = preg_replace('/\D/', '', $input['phone']);
        if (!preg_match('/^[0-9+\-\s()]+$/', $input['phone']) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors['phone'] = 'Enter a phone number with 10–15 digits.';
        }
    }

    if (!isset($errors['department']) && !array_key_exists($input['department'], $departments)) {
        $errors['department'] = 'Choose a department from the list.';
    }

    return $errors;
}

/* ---------- Storage (flat file, protected by a PHP guard line) ---------- */
function loadRegistrations(): array
{
    if (!is_file(DATA_FILE)) {
        return [];
    }
    $lines = file(DATA_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $rows = [];
    foreach ($lines as $line) {
        $row = json_decode($line, true);   // the guard line fails to decode and is skipped
        if (is_array($row)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function emailExists(string $email, array $all): bool
{
    foreach ($all as $row) {
        if (strcasecmp((string)($row['email'] ?? ''), $email) === 0) {
            return true;
        }
    }
    return false;
}

function generateStudentId(string $deptKey, array $all): string
{
    $count = 1;
    foreach ($all as $row) {
        if (($row['dept_key'] ?? '') === $deptKey) {
            $count++;
        }
    }
    return sprintf('%s-%s-%s-%04d', ID_PREFIX, date('y'), strtoupper($deptKey), $count);
}

function saveRegistration(array $record): bool
{
    $dir = dirname(DATA_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return false;
    }
    $handle = @fopen(DATA_FILE, 'c+');
    if (!$handle) {
        return false;
    }

    $ok = false;
    if (flock($handle, LOCK_EX)) {
        fseek($handle, 0, SEEK_END);
        if (ftell($handle) === 0) {
            fwrite($handle, "<?php http_response_code(403); exit; ?>\n");
        }
        $ok = fwrite($handle, json_encode($record, JSON_UNESCAPED_UNICODE) . "\n") !== false;
        fflush($handle);
        flock($handle, LOCK_UN);
    }
    fclose($handle);
    return $ok;
}

/* ---------- Display ---------- */
function displayStudent(array $record): array
{
    return [
        'Full name'  => clean($record['name']),
        'Email'      => clean($record['email']),
        'Phone'      => clean($record['phone']),
        'Department' => clean($record['department']),
        'Registered' => date('d M Y, h:i A', strtotime($record['registered'])),
    ];
}