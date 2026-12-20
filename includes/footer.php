  <footer class="footer">
    <div class="container foot-grid">
      <div>
        <a class="brand" href="#top"><span class="logo">C</span> Campus Portal</a>
        <p class="foot-text">A simple, fast way to register for the new academic year.</p>
      </div>
      <div>
        <h4>Quick links</h4>
        <a href="#top">Home</a>
        <a href="#register">Register</a>
        <a href="#departments">Departments</a>
        <a href="#contact">Contact</a>
        <a href="admin.php">Admin</a>
      </div>
      <div>
        <h4>Departments</h4>
        <?php foreach ($departments as $name): ?>
          <a href="#departments"><?= $name ?></a>
        <?php endforeach; ?>
      </div>
      <div>
        <h4>Contact</h4>
        <span>admissions@campusportal.edu</span>
        <span>+92 300 0000000</span>
        <span>Mon–Fri, 9 AM – 5 PM</span>
      </div>
    </div>
    <div class="foot-bottom">© <?= date('Y') ?> Campus Portal. All rights reserved.</div>
  </footer>
  <script src="script.js"></script>
</body>
</html>