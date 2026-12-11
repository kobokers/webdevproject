<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/onyx-layout.php';

$errors = [];
$successMessage = '';

$name = '';
$email = '';
$subject = '';
$message = '';

$allowedSubjects = ['Orders', 'Wholesale', 'Café enquiry', 'Other'];

if (is_post()) {
    check_csrf();

    $name    = trim(post('name'));
    $email   = trim(post('email'));
    $subject = trim(post('subject'));
    $message = trim(post('message'));

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Please enter your full name (up to 100 characters).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($subject, $allowedSubjects, true)) {
        $errors[] = 'Please select a subject.';
    }
    if ($message === '' || mb_strlen($message) > 3000) {
        $errors[] = 'Please enter your message (up to 3,000 characters).';
    }

    if (empty($errors)) {
        $storedMessage = "[Subject: {$subject}]\n\n{$message}";

        $stmt = db()->prepare(
            'INSERT INTO contact_messages (name, email, message) VALUES (:name, :email, :message)'
        );
        $stmt->execute([
            ':name'    => $name,
            ':email'   => $email,
            ':message' => $storedMessage,
        ]);

        $successMessage = 'Thank you! Your message has been submitted. We usually reply within 1–2 business days.';
        $name = $email = $subject = $message = '';
    }
}

page_start('Locations & Contact', '');
?>
<style>
  .contact-page {
    padding-bottom: 2.5rem;
  }
  .contact-breadcrumb {
    font-size: 0.85rem;
    color: #5c493c;
    margin-bottom: 0.75rem;
  }
  .contact-breadcrumb a {
    text-decoration: none;
  }
  .contact-breadcrumb a:hover {
    text-decoration: underline;
  }
  .contact-lead {
    margin: 0 0 2rem;
    color: #4a392e;
    max-width: 52rem;
  }
  .contact-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 3rem;
    align-items: start;
  }
  .contact-col h2 {
    margin: 0 0 1.25rem;
    font-size: 1.35rem;
    color: #2b211b;
  }
  .notice {
    padding: 0.85rem 1rem;
    margin-bottom: 1.25rem;
    border: 1px solid #806653;
    font-size: 0.92rem;
  }
  .notice-success {
    background: #eef5f0;
    border-color: #3d7353;
    color: #1c472e;
  }
  .notice-error {
    background: #fdf2f1;
    border-color: #921e19;
    color: #921e19;
  }
  .notice-error ul {
    margin: 0;
    padding-left: 1.2rem;
  }
  .contact-form {
    display: grid;
    gap: 1.1rem;
  }
  .contact-field {
    display: grid;
    gap: 0.35rem;
  }
  .contact-field label {
    font-size: 0.85rem;
    font-weight: 600;
    color: #2b211b;
  }
  .contact-field input,
  .contact-field select,
  .contact-field textarea {
    box-sizing: border-box;
    width: 100%;
    font: inherit;
    font-size: 0.95rem;
    padding: 0.6rem 0.75rem;
    color: #2b211b;
    background: #fffdf9;
    border: 1px solid #806653;
    border-radius: 2px;
  }
  .contact-field textarea {
    min-height: 7.5rem;
    resize: vertical;
  }
  .contact-hint {
    font-size: 0.8rem;
    color: #5c493c;
  }
  .btn-espresso {
    background: #4f2b1d;
    color: #ffffff;
    border: 1px solid #4f2b1d;
    padding: 0.7rem 1.75rem;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    width: fit-content;
    border-radius: 2px;
  }
  .btn-espresso:hover {
    background: #3a1f14;
  }
  .contact-note {
    margin: 0.25rem 0 0;
    font-size: 0.82rem;
    color: #5c493c;
  }
  .cafe-card {
    margin-bottom: 1.25rem;
  }
  .cafe-card h3 {
    margin: 0 0 0.25rem;
    font-family: Georgia, serif;
    font-size: 1rem;
    color: #2b211b;
  }
  .cafe-card p {
    margin: 0;
    font-size: 0.92rem;
    color: #4a392e;
  }
  .hours-box {
    margin: 1.5rem 0 1.25rem;
  }
  .hours-box h3 {
    margin: 0 0 0.5rem;
    font-family: Georgia, serif;
    font-size: 1rem;
    color: #2b211b;
  }
  .hours-box table {
    background: #fffdf9;
    border: 1px solid #b39f8c;
  }
  .hours-box tr:nth-child(odd) td {
    background: #f2ece1;
  }
  .hours-box td:last-child {
    text-align: right;
  }
  .direct-info {
    display: grid;
    gap: 0.5rem;
    margin: 1rem 0;
    font-size: 0.9rem;
  }
  .direct-info div {
    display: grid;
    grid-template-columns: 5.5rem 1fr;
    gap: 0.5rem;
  }
  .direct-info strong {
    color: #2b211b;
  }
  .map-placeholder {
    background: #eae2d3;
    border: 1px solid #b39f8c;
    padding: 1.5rem;
    min-height: 10.5rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    margin: 1rem 0;
    border-radius: 2px;
  }
  .map-placeholder h3 {
    margin: 0 0 0.35rem;
    font-family: Georgia, serif;
    font-size: 1.05rem;
    color: #2b211b;
  }
  .map-placeholder p {
    margin: 0;
    font-size: 0.85rem;
    color: #5c493c;
  }
  .btn-outline-coffee {
    display: inline-block;
    background: #fffdf9;
    color: #4f2b1d;
    border: 1px solid #806653;
    padding: 0.6rem 1.4rem;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    border-radius: 2px;
  }
  .btn-outline-coffee:hover {
    background: #efe7d8;
  }
  @media (max-width: 820px) {
    .contact-grid {
      grid-template-columns: 1fr;
      gap: 2rem;
    }
    .hours-box td:last-child {
      text-align: left;
    }
  }
</style>

<div class="contact-page">
  <nav class="contact-breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Home</a> / Locations &amp; Contact
  </nav>

  <p class="contact-lead">Come for the coffee. Stay a while — visit a café or send us a message, we’d love to hear from you.</p>

  <div class="contact-grid">
    <section class="contact-col" aria-labelledby="send-message-heading">
      <h2 id="send-message-heading">Send us a message</h2>

      <?php if ($successMessage !== ''): ?>
        <div class="notice notice-success" role="status">
          <?= h($successMessage) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="notice notice-error" role="alert">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= h($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="contact.php" class="contact-form">
        <?= csrf_field() ?>

        <div class="contact-field">
          <label for="name">Name *</label>
          <input
            type="text"
            id="name"
            name="name"
            placeholder="Your full name"
            value="<?= h($name) ?>"
            maxlength="100"
            required
          >
        </div>

        <div class="contact-field">
          <label for="email">Email *</label>
          <input
            type="email"
            id="email"
            name="email"
            placeholder="you@example.com"
            value="<?= h($email) ?>"
            maxlength="254"
            required
          >
        </div>

        <div class="contact-field">
          <label for="subject">Subject *</label>
          <select id="subject" name="subject" required>
            <option value="">Select a subject</option>
            <?php foreach ($allowedSubjects as $option): ?>
              <option value="<?= h($option) ?>" <?= $subject === $option ? 'selected' : '' ?>>
                <?= h($option) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="contact-hint">Orders &middot; Wholesale &middot; Café enquiry &middot; Other</span>
        </div>

        <div class="contact-field">
          <label for="message">Message *</label>
          <textarea
            id="message"
            name="message"
            placeholder="How can we help?"
            maxlength="3000"
            required
          ><?= h($message) ?></textarea>
        </div>

        <button type="submit" class="btn-espresso">Submit message</button>

        <p class="contact-note">We usually reply within 1–2 business days.</p>
        <p class="contact-note">* Required fields</p>
      </form>
    </section>

    <aside class="contact-col" aria-labelledby="local-cafe-heading">
      <h2 id="local-cafe-heading">Find your local café</h2>

      <div class="cafe-card">
        <h3>Central café</h3>
        <p>12 Brew Lane, Central District<br>50000 Kuala Lumpur</p>
      </div>

      <div class="cafe-card">
        <h3>Roastery &amp; coffee bar</h3>
        <p>28 Roastery Road<br>46200 Petaling Jaya, Selangor</p>
      </div>

      <div class="hours-box">
        <h3>Opening hours</h3>
        <table>
          <tbody>
            <tr>
              <td>Monday – Friday</td>
              <td>7:00 am – 6:00 pm</td>
            </tr>
            <tr>
              <td>Saturday – Sunday</td>
              <td>8:00 am – 5:00 pm</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="direct-info">
        <div>
          <strong>Phone</strong>
          <span>+60 3 0000 0000</span>
        </div>
        <div>
          <strong>Email</strong>
          <span>hello@coffee.example</span>
        </div>
      </div>

      <p class="contact-note">Sample café addresses and contact details.</p>

      <div class="map-placeholder">
        <h3>Embedded map</h3>
        <p>Central café &middot; Roastery &amp; coffee bar</p>
      </div>

      <a
        href="https://www.google.com/maps/search/?api=1&query=50000+Kuala+Lumpur"
        target="_blank"
        rel="noopener noreferrer"
        class="btn-outline-coffee"
      >Get directions &#8599;</a>
    </aside>
  </div>
</div>

<?php
page_end();