<?php
// privacy-policy.php — Privacy Policy (Google OAuth, YouTube API Services & AdSense compliant)
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$pageTitle = 'Privacy Policy | dginfotech.ai';
$pageDescription = 'Privacy Policy for dginfotech.ai covering Google OAuth authentication, YouTube API Services usage, cookies, local storage, and advertising disclosures.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl space-y-6 text-sm sm:text-base text-slate-300 leading-relaxed">
    <div>
      <span class="inline-block px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/25 text-indigo-300 text-xs font-semibold mb-3">
        Legal &amp; Compliance
      </span>
      <h1 class="text-2xl sm:text-4xl font-extrabold text-white">Privacy Policy</h1>
      <p class="text-xs text-slate-400 mt-1">Last Updated: December 14, 2026</p>
    </div>

    <p>
      Welcome to <strong>dginfotech.ai</strong> ("we," "our," or "us"). We respect your privacy and are committed to protecting personal information you share when using our website, YouTube analytics tools, and domain diagnostic utilities at <code class="text-indigo-300">https://dginfotech.ai</code>.
    </p>

    <div class="space-y-2">
      <h2 class="text-lg sm:text-xl font-bold text-white">1. Information We Collect</h2>
      <ul class="list-disc pl-5 space-y-1.5 text-slate-300">
        <li><strong>Account &amp; Google Sign-In Information:</strong> When you create an account or sign in using Google Identity Services (Google OAuth), we receive basic profile details you authorize—such as your full name, email address, and profile avatar—to maintain your member session and dashboard preferences.</li>
        <li><strong>Tool Queries &amp; Diagnostics:</strong> When you enter a YouTube <code class="text-indigo-300">@handle</code>, channel URL, or domain name, our servers query public metadata to display live analytics.</li>
        <li><strong>Contact Submissions:</strong> If you submit our Contact form, we collect your name, email address, and message content to respond to your inquiry.</li>
        <li><strong>Browser Storage &amp; Preferences:</strong> We store non-sensitive display settings in your browser's <code class="text-indigo-300">localStorage</code> and cookies—specifically your Dark/Light theme choice (<code class="text-indigo-300">dg_theme</code>) and preferred language (<code class="text-indigo-300">dg_lang</code> / <code class="text-indigo-300">googtrans</code>).</li>
      </ul>
    </div>

    <div class="space-y-2">
      <h2 class="text-lg sm:text-xl font-bold text-white">2. YouTube API Services &amp; Google Privacy Policy</h2>
      <p>
        dginfotech.ai uses <strong>YouTube API Services</strong> to retrieve publicly available YouTube channel statistics, video counts, and upload metadata. By using our YouTube audit and leaderboard features, you acknowledge that your use is also subject to the <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline">Google Privacy Policy</a> and the <a href="https://www.youtube.com/t/terms" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline">YouTube Terms of Service</a>.
      </p>
      <p>
        If you sign in with Google, you can review or revoke dginfotech.ai's access to your Google account at any time via the <a href="https://security.google.com/settings/security/permissions" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline">Google Security Settings page</a>.
      </p>
    </div>

    <div class="space-y-2">
      <h2 class="text-lg sm:text-xl font-bold text-white">3. Cookies, Analytics &amp; Advertising Partners (Google AdSense)</h2>
      <p>
        We may use first-party session cookies to keep you signed in, as well as third-party analytics and advertising services such as <strong>Google Analytics</strong> and <strong>Google AdSense</strong>. Third-party vendors, including Google, use cookies to serve ads based on a user's prior visits to this website or other websites.
      </p>
      <p>
        Google's use of advertising cookies enables it and its partners to serve ads based on your visits to dginfotech.ai and/or other sites on the Internet. You may opt out of personalized advertising by visiting <a href="https://myadcenter.google.com/" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline">Google Ads Settings</a> or <a href="https://www.aboutads.info/choices/" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline">aboutads.info</a>.
      </p>
    </div>

    <div class="space-y-2">
      <h2 class="text-lg sm:text-xl font-bold text-white">4. Data Retention &amp; Security</h2>
      <p>
        Public YouTube channel data is cached temporarily (typically up to 24 hours) to improve page load speed and manage API quotas. We do not sell, rent, or trade your personal account information to third parties. All traffic on dginfotech.ai is encrypted via HTTPS/TLS.
      </p>
    </div>

    <div class="space-y-2">
      <h2 class="text-lg sm:text-xl font-bold text-white">5. Your Privacy Rights &amp; Contact</h2>
      <p>
        You may request access to, correction of, or deletion of your account data at any time by contacting us at <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-indigo-400 hover:underline"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a> or through our <a href="/contact" class="text-indigo-400 hover:underline">Contact page</a>.
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
