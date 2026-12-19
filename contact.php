<?php
// contact.php — Contact form & direct support details for dginfotech.ai
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$pageTitle = 'Contact Us | dginfotech.ai';
$pageDescription = 'Contact the dginfotech.ai team for support, creator directory inquiries, partnerships, or privacy requests.';

$formSuccess = '';
$formError = '';
$senderName = '';
$senderEmail = '';
$subject = '';
$messageBody = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senderName  = trim((string)($_POST['name'] ?? ''));
    $senderEmail = trim((string)($_POST['email'] ?? ''));
    $subject     = trim((string)($_POST['subject'] ?? 'General Inquiry'));
    $messageBody = trim((string)($_POST['message'] ?? ''));
    $honeypot    = trim((string)($_POST['website_url'] ?? ''));

    if ($honeypot !== '') {
        $formSuccess = 'Thank you! Your message has been received.';
    } elseif ($senderName === '' || $senderEmail === '' || $messageBody === '') {
        $formError = 'Please fill in your name, email address, and message.';
    } elseif (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Please enter a valid email address.';
    } else {
        $logDir = __DIR__ . '/cache';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $entry = [
            'submitted_at' => date('c'),
            'name' => $senderName,
            'email' => $senderEmail,
            'subject' => $subject,
            'message' => $messageBody,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        ];
        @file_put_contents($logDir . '/contact_inquiries.jsonl', json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

        $to = $supportEmail;
        $mailSubject = '[dginfotech.ai Contact] ' . preg_replace('/[\r\n]+/', ' ', $subject);
        $mailText = "Name: {$senderName}\nEmail: {$senderEmail}\nSubject: {$subject}\n\nMessage:\n{$messageBody}\n";
        $headers = "From: {$supportEmail}\r\nReply-To: " . preg_replace('/[\r\n]+/', '', $senderEmail) . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        @mail($to, $mailSubject, $mailText, $headers);

        $formSuccess = 'Thank you, ' . htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8') . '! Your message has been submitted. Our team typically responds within 1–2 business days.';
        $senderName = $senderEmail = $subject = $messageBody = '';
    }
}

require_once __DIR__ . '/header.php';
?>

<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl">
    <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold mb-3">
      Support &amp; Inquiries
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white">Contact dginfotech.ai</h1>
    <p class="mt-2 text-sm sm:text-base text-slate-400">
      Have a question about YouTube channel audits, creator directory listings, API data, or account support? Send us a message below or email us directly.
    </p>

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Direct Support Email</p>
        <p class="text-sm sm:text-base font-bold text-indigo-400 mt-1">
          <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="hover:underline"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
        </p>
      </div>
      <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Location &amp; Hours</p>
        <p class="text-sm font-semibold text-slate-200 mt-1">Pune, Maharashtra, India (IST)</p>
        <p class="text-xs text-slate-400 mt-0.5">Mon &ndash; Sat, 10:00 AM &ndash; 6:00 PM IST</p>
      </div>
    </div>

    <?php if ($formSuccess !== ''): ?>
      <div class="mt-6 rounded-2xl bg-emerald-500/15 border border-emerald-500/40 p-4 text-sm text-emerald-300 font-medium">
        <?= $formSuccess ?>
      </div>
    <?php endif; ?>

    <?php if ($formError !== ''): ?>
      <div class="mt-6 rounded-2xl bg-rose-500/15 border border-rose-500/40 p-4 text-sm text-rose-300 font-medium">
        <?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="/contact" class="mt-6 space-y-4">
      <!-- Anti-spam honeypot -->
      <div class="hidden" aria-hidden="true">
        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="contact-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Your Name *</label>
          <input type="text" id="contact-name" name="name" value="<?= htmlspecialchars($senderName, ENT_QUOTES, 'UTF-8') ?>" required placeholder="e.g. Deepak Ghule" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
        </div>
        <div>
          <label for="contact-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Email Address *</label>
          <input type="email" id="contact-email" name="email" value="<?= htmlspecialchars($senderEmail, ENT_QUOTES, 'UTF-8') ?>" required placeholder="you@example.com" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
        </div>
      </div>

      <div>
        <label for="contact-subject" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Topic</label>
        <select id="contact-subject" name="subject" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white outline-none focus:border-indigo-500">
          <option value="General Inquiry" <?= $subject === 'General Inquiry' ? 'selected' : '' ?>>General Inquiry / Feedback</option>
          <option value="YouTube Channel Audit Support" <?= $subject === 'YouTube Channel Audit Support' ? 'selected' : '' ?>>YouTube Channel Audit Support</option>
          <option value="Top Channels Directory Listing" <?= $subject === 'Top Channels Directory Listing' ? 'selected' : '' ?>>Top Channels Directory Listing</option>
          <option value="Partnerships & Advertising" <?= $subject === 'Partnerships & Advertising' ? 'selected' : '' ?>>Partnerships &amp; Advertising</option>
          <option value="Privacy or Data Request" <?= $subject === 'Privacy or Data Request' ? 'selected' : '' ?>>Privacy or Data Request</option>
        </select>
      </div>

      <div>
        <label for="contact-message" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Message *</label>
        <textarea id="contact-message" name="message" rows="5" required placeholder="How can we help you?" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500"><?= htmlspecialchars($messageBody, ENT_QUOTES, 'UTF-8') ?></textarea>
      </div>

      <button type="submit" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-lg shadow-indigo-600/20 transition">
        Send Message
      </button>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
