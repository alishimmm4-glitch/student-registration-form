<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';
startSession();

$departments = departments();
$error = '';

/* ---------- Logout ---------- */
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: admin.php');
    exit;
}

/* ---------- Login ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Please reload the page and try again.';
    } elseif (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: admin.php');
        exit;
    } else {
        sleep(1);   // slows down password guessing
        $error = 'Wrong password. Please try again.';
    }
}

$isAdmin = !empty($_SESSION['admin']);
$csrf    = csrfToken();
$all     = $isAdmin ? array_reverse(loadRegistrations()) : [];   // newest first

/* ---------- CSV export ---------- */
function safeCell(string $v): string
{
    // stops spreadsheet formula injection
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}

if ($isAdmin && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="registrations-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Student ID', 'Name', 'Email', 'Phone', 'Department', 'Registered'], ',', '"', '');
    foreach ($all as $r) {
        fputcsv($out, [
            safeCell((string)$r['id']), safeCell((string)$r['name']), safeCell((string)$r['email']),
            (string)$r['phone'], safeCell((string)$r['department']), (string)$r['registered'],
        ], ',', '"', '');
    }
    fclose($out);
    exit;
}

/* ---------- Stats + search ---------- */
$total  = count($all);
$today  = 0;
$counts = array_fill_keys(array_keys($departments), 0);
foreach ($all as $r) {
    if (substr((string)$r['registered'], 0, 10) === date('Y-m-d')) {
        $today++;
    }
    if (isset($counts[$r['dept_key']])) {
        $counts[$r['dept_key']]++;
    }
}
$max = $counts ? max($counts) : 0;
$topKey = $max > 0 ? array_search($max, $counts, true) : null;
$topDept = $topKey !== null ? $departments[$topKey] : '—';

$q = trim((string)($_GET['q'] ?? ''));
$rows = $all;
if ($q !== '') {
    $rows = array_filter($all, function (array $r) use ($q): bool {
        return stripos(implode(' ', [$r['id'], $r['name'], $r['email'], $r['phone'], $r['department']]), $q) !== false;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Admin — Campus Portal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@500;700;800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="bg" aria-hidden="true">
    <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span>
  </div>

  <header class="site-header">
    <div class="bar">
      <a class="brand" href="index.php"><span class="logo">C</span> Campus Portal</a>
      <div class="admin-links">
        <a href="index.php">View site</a>
        <?php if ($isAdmin): ?><a class="cta-s" href="admin.php?logout=1">Log out</a><?php endif; ?>
      </div>
    </div>
  </header>

  <main class="admin">
  <?php if (!$isAdmin): ?>
    <form class="card login-card" method="post" action="admin.php">
      <h2>Admin login</h2>
      <p class="muted">Enter the admin password to view registrations.</p>
      <?php if ($error): ?><div class="alert"><?= clean($error) ?></div><?php endif; ?>
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <label class="field">
        <input type="password" name="password" placeholder=" " autocomplete="current-password" required>
        <span>Password</span>
      </label>
      <button class="btn" type="submit">Log in</button>
    </form>

  <?php else: ?>
    <h1 class="admin-title">Registrations</h1>

    <div class="stat-cards">
      <div class="stat"><small>Total students</small><b><?= $total ?></b></div>
      <div class="stat"><small>Registered today</small><b><?= $today ?></b></div>
      <div class="stat"><small>Top department</small><b class="sm"><?= clean($topDept) ?></b></div>
    </div>

    <section class="panel">
      <h3>Registrations by department</h3>
      <?php foreach ($departments as $key => $name): ?>
        <?php $pct = $max > 0 ? (int)round($counts[$key] / $max * 100) : 0; ?>
        <div class="bar-row">
          <span><?= clean($name) ?></span>
          <div class="track"><i style="width:<?= $pct ?>%"></i></div>
          <b><?= $counts[$key] ?></b>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="panel">
      <div class="toolbar">
        <form method="get" action="admin.php" class="search">
          <input type="search" name="q" value="<?= clean($q) ?>" placeholder="Search name, email, ID…">
          <button type="submit">Search</button>
        </form>
        <a class="export" href="admin.php?export=csv">Download CSV</a>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>Student ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Registered</th></tr>
          </thead>
          <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="7" class="empty">No registrations found.</td></tr>
          <?php else: $n = 0; foreach ($rows as $r): $n++; ?>
            <tr>
              <td><?= $n ?></td>
              <td><span class="pill"><?= clean((string)$r['id']) ?></span></td>
              <td><?= clean((string)$r['name']) ?></td>
              <td><?= clean((string)$r['email']) ?></td>
              <td><?= clean((string)$r['phone']) ?></td>
              <td><?= clean((string)$r['department']) ?></td>
              <td><?= clean(date('d M Y, h:i A', strtotime((string)$r['registered']))) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
  </main>
</body>
</html>