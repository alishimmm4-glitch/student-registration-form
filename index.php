<?php
declare(strict_types=1);

/* ---------- Data (PHP arrays) ---------- */
$departments = [
    'cs'   => 'Computer Science',
    'se'   => 'Software Engineering',
    'ee'   => 'Electrical Engineering',
    'bba'  => 'Business Administration',
    'math' => 'Mathematics',
    'phy'  => 'Physics',
];

/* ---------- Reusable functions ---------- */
function clean(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function old(array $data, string $key): string
{
    return isset($data[$key]) ? clean((string)$data[$key]) : '';
}

function validateStudent(array $input, array $departments): array
{
    $errors = [];
    $required = [
        'name'       => 'Full name',
        'email'      => 'Email address',
        'phone'      => 'Phone number',
        'department' => 'Department',
    ];

    // Loop over required fields
    foreach ($required as $field => $label) {
        if (trim((string)($input[$field] ?? '')) === '') {
            $errors[$field] = "$label is required.";
        }
    }

    // Name: letters and spaces only
    if (!isset($errors['name']) && !preg_match("/^[\p{L} .'-]{3,60}$/u", trim($input['name']))) {
        $errors['name'] = 'Enter a valid name (3–60 letters).';
    }

    // Email format
    if (!isset($errors['email']) && !filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter an email like name@example.com.';
    }

    // Phone: digits, +, spaces, dashes (10–15 digits)
    if (!isset($errors['phone'])) {
        $digits = preg_replace('/\D/', '', $input['phone']);
        if (!preg_match('/^[0-9+\-\s()]+$/', $input['phone']) || strlen($digits) < 10 || strlen($digits) > 15) {
            $errors['phone'] = 'Enter a phone number with 10–15 digits.';
        }
    }

    // Department must exist in array
    if (!isset($errors['department']) && !array_key_exists($input['department'], $departments)) {
        $errors['department'] = 'Choose a department from the list.';
    }

    return $errors;
}

function buildStudent(array $input, array $departments): array
{
    return [
        'Full name'  => clean($input['name']),
        'Email'      => clean($input['email']),
        'Phone'      => clean($input['phone']),
        'Department' => $departments[$input['department']],
        'Registered' => date('d M Y, h:i A'),
    ];
}

/* ---------- Request handling (POST) ---------- */
$errors  = [];
$student = null;
$input   = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input  = $_POST;
        $errors = validateStudent($input, $departments);

        if (empty($errors)) {
            $student = buildStudent($input, $departments);
        }
    }
} catch (Throwable $e) {
    $errors['general'] = 'Something went wrong on our side. Please try again.';
}

$deptInfo = [
    'cs'   => 'Algorithms, AI, data and modern computing.',
    'se'   => 'Design, build and ship reliable software.',
    'ee'   => 'Circuits, power, signals and embedded systems.',
    'bba'  => 'Management, marketing, finance and startups.',
    'math' => 'Pure and applied mathematics and statistics.',
    'phy'  => 'Mechanics, optics, quantum and materials.',
];
$pageTitle = 'Student Registration — Campus Portal';
?>
<?php require __DIR__ . '/includes/header.php'; ?>

  <main id="top">
    <!-- Home / Register -->
    <div class="layout" id="register">
      <section class="hero">
        <h1>Start your journey with a single form.</h1>
        <p class="lead">Register in under a minute. We'll confirm your details instantly and place you in your department.</p>

        <div class="scene" aria-hidden="true">
          <div class="cube">
            <div class="face front">Learn</div>
            <div class="face back">Build</div>
            <div class="face right">Grow</div>
            <div class="face left">Lead</div>
            <div class="face top">★</div>
            <div class="face bottom">✦</div>
          </div>
          <div class="ring r1"></div>
          <div class="ring r2"></div>
        </div>

        <ul class="stats">
          <li><b><?= count($departments) ?></b> departments</li>
          <li><b>60s</b> to register</li>
          <li><b>100%</b> instant check</li>
        </ul>
      </section>

      <section class="card-wrap">
      <div class="tilt" id="tilt">
      <?php if ($student): ?>
        <article class="card result">
          <div class="tick">✓</div>
          <h2>You're registered</h2>
          <p class="muted">Here is what we received.</p>
          <dl class="details">
            <?php foreach ($student as $label => $value): ?>
              <div class="row">
                <dt><?= $label ?></dt>
                <dd><?= $value ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
          <a class="btn" href="index.php">Register another student</a>
        </article>
      <?php else: ?>
        <form class="card" method="post" action="index.php#register" novalidate>
          <h2>Student registration</h2>
          <p class="muted">All fields are required.</p>

          <?php if (isset($errors['general'])): ?>
            <div class="alert"><?= clean($errors['general']) ?></div>
          <?php elseif (!empty($errors)): ?>
            <div class="alert">Please fix <?= count($errors) ?> field<?= count($errors) > 1 ? 's' : '' ?> below.</div>
          <?php endif; ?>

          <label class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
            <input type="text" name="name" placeholder=" " value="<?= old($input, 'name') ?>" autocomplete="name">
            <span>Full name</span>
            <?php if (isset($errors['name'])): ?><small><?= clean($errors['name']) ?></small><?php endif; ?>
          </label>

          <label class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
            <input type="email" name="email" placeholder=" " value="<?= old($input, 'email') ?>" autocomplete="email">
            <span>Email address</span>
            <?php if (isset($errors['email'])): ?><small><?= clean($errors['email']) ?></small><?php endif; ?>
          </label>

          <label class="field <?= isset($errors['phone']) ? 'invalid' : '' ?>">
            <input type="tel" name="phone" placeholder=" " value="<?= old($input, 'phone') ?>" autocomplete="tel">
            <span>Phone number</span>
            <?php if (isset($errors['phone'])): ?><small><?= clean($errors['phone']) ?></small><?php endif; ?>
          </label>

          <label class="field select <?= isset($errors['department']) ? 'invalid' : '' ?>">
            <select name="department">
              <option value="">Select department</option>
              <?php foreach ($departments as $key => $name): ?>
                <option value="<?= $key ?>" <?= (($input['department'] ?? '') === $key) ? 'selected' : '' ?>><?= $name ?></option>
              <?php endforeach; ?>
            </select>
            <span>Department</span>
            <?php if (isset($errors['department'])): ?><small><?= clean($errors['department']) ?></small><?php endif; ?>
          </label>

          <button class="btn" type="submit">Register now</button>
        </form>
      <?php endif; ?>
      </div>
    </section>
    </div>

    <!-- Departments -->
    <section class="section" id="departments">
      <div class="container">
        <h2 class="sec-title">Choose your department</h2>
        <p class="sec-sub">Six departments, each with its own labs and faculty.</p>
        <div class="grid">
          <?php foreach ($departments as $key => $name): ?>
            <article class="dept">
              <span class="badge"><?= strtoupper(substr($name, 0, 1)) ?></span>
              <h3><?= $name ?></h3>
              <p><?= $deptInfo[$key] ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Contact -->
    <section class="section alt" id="contact">
      <div class="container">
        <h2 class="sec-title">Need help registering?</h2>
        <p class="sec-sub">Our admissions team replies within one working day.</p>
        <div class="grid three">
          <div class="info"><b>Email</b><span>admissions@campusportal.edu</span></div>
          <div class="info"><b>Phone</b><span>+92 300 0000000</span></div>
          <div class="info"><b>Office hours</b><span>Mon–Fri, 9:00 AM – 5:00 PM</span></div>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>