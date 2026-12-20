<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$departments = departments();
$deptInfo = [
    'cs'   => 'Algorithms, AI, data and modern computing.',
    'se'   => 'Design, build and ship reliable software.',
    'ee'   => 'Circuits, power, signals and embedded systems.',
    'bba'  => 'Management, marketing, finance and startups.',
    'math' => 'Pure and applied mathematics and statistics.',
    'phy'  => 'Mechanics, optics, quantum and materials.',
];
$pageTitle = 'Student Registration — Campus Portal';

$csrf      = csrfToken();   // must run before any output
$errors    = [];
$student   = null;
$studentId = '';
$input     = [];

/* ---------- Request handling (POST) ---------- */
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = $_POST;

        if (!csrfValid($input['csrf'] ?? null)) {
            $errors['general'] = 'Your session expired. Please reload the page and try again.';
        } else {
            $errors = validateStudent($input, $departments);
            $all    = loadRegistrations();

            if (empty($errors) && emailExists(trim($input['email']), $all)) {
                $errors['email'] = 'This email is already registered.';
            }

            if (empty($errors)) {
                $record = [
                    'id'         => generateStudentId($input['department'], $all),
                    'name'       => trim($input['name']),
                    'email'      => strtolower(trim($input['email'])),
                    'phone'      => trim($input['phone']),
                    'dept_key'   => $input['department'],
                    'department' => $departments[$input['department']],
                    'registered' => date('c'),
                ];

                if (saveRegistration($record)) {
                    $studentId = $record['id'];
                    $student   = displayStudent($record);
                } else {
                    $errors['general'] = 'We could not save your registration. Please try again.';
                }
            }
        }
    }
} catch (Throwable $e) {
    $errors['general'] = 'Something went wrong on our side. Please try again.';
}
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
          <article class="card result" id="slip">
            <div class="tick no-print">✓</div>
            <h2>You're registered</h2>
            <p class="muted">Keep your Student ID safe. You will need it later.</p>

            <div class="idbox">
              <small>Student ID</small>
              <strong><?= clean($studentId) ?></strong>
              <button type="button" class="copy no-print" id="copyId" data-id="<?= clean($studentId) ?>">Copy</button>
            </div>

            <dl class="details">
              <?php foreach ($student as $label => $value): ?>
                <div class="row">
                  <dt><?= $label ?></dt>
                  <dd><?= $value ?></dd>
                </div>
              <?php endforeach; ?>
            </dl>

            <div class="actions no-print">
              <button type="button" class="btn ghost" id="printBtn">Print slip</button>
              <a class="btn" href="index.php">Register another student</a>
            </div>
          </article>
        <?php else: ?>
          <form class="card" method="post" action="index.php#register" novalidate>
            <h2>Student registration</h2>
            <p class="muted">All fields are required.</p>

            <div class="fp">
              <div class="fp-track"><i id="fpBar"></i></div>
              <span id="fpText">0% complete</span>
            </div>

            <?php if (isset($errors['general'])): ?>
              <div class="alert"><?= clean($errors['general']) ?></div>
            <?php elseif (!empty($errors)): ?>
              <div class="alert">Please fix <?= count($errors) ?> field<?= count($errors) > 1 ? 's' : '' ?> below.</div>
            <?php endif; ?>

            <input type="hidden" name="csrf" value="<?= $csrf ?>">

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