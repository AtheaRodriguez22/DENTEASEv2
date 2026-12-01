<?php
// includes/footer-v2.php - the footer for every patient page.
// Clinic hours, phone, email, and address come from Admin > Settings.
require_once __DIR__ . "/site-settings-v2.php";
$deSite  = site_settings();
$deHours = site_hours_lines($deSite["hours"]);
?>
<footer class="de-footer">
  <div class="container-narrow">
    <div class="de-footer-grid">
      <div>
        <div class="brand"><img src="assets/denteaselogo.png" alt="DentEase logo">DentEase</div>
        <p>A real-time dentist availability, appointment booking, and info reader — all in one place.</p>
      </div>
      <div>
        <h5>Navigate</h5>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="services-v2.php">Services</a></li>
          <li><a href="about-v2.php">About Us</a></li>
          <li><a href="contact-info-v2.php">Contact &amp; Info</a></li>
        </ul>
      </div>
      <div>
        <h5>Clinic Hours</h5>
        <ul>
          <?php foreach ($deHours as $line): ?>
            <li><?php echo htmlspecialchars($line); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h5>Contact</h5>
        <ul>
          <li><a href="mailto:<?php echo htmlspecialchars($deSite["email"]); ?>"><?php echo htmlspecialchars($deSite["email"]); ?></a></li>
          <li><?php echo htmlspecialchars($deSite["phone"]); ?></li>
          <li><?php echo htmlspecialchars($deSite["address"]); ?></li>
        </ul>
      </div>
    </div>
    <div class="de-footer-bottom">
      <span>© 2026 DentEase. Final Project Database Administration &amp; Web Development, Group 6 &mdash; PUP Bi&ntilde;an.</span>
      <span>Made by BSIT students · Polytechnic University of the Philippines</span>
    </div>
  </div>
</footer>
