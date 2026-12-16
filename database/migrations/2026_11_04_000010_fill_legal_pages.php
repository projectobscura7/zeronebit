<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Baseline legal-page copy for the three footer pages.
     *
     * This is general-purpose website copy, not jurisdiction-specific legal
     * advice. Have counsel review it before relying on it in production.
     */
    public function up(): void
    {
        $privacy = <<<'HTML'
<p><strong>Last updated:</strong> 4 November 2026</p>
<p>ZeroOneBit ("ZeroOneBit", "we", "us", or "our") operates this website. This Privacy Policy explains what personal data we collect, why we collect it, how we use it, and the choices available to you. We are the controller of personal data processed through this site.</p>

<h2>Contact us</h2>
<p>Questions about this policy or your personal data can be sent to <a href="mailto:info@zeronebit.com">info@zeronebit.com</a>.</p>

<h2>Information we collect</h2>
<ul>
<li><strong>Information you provide.</strong> Your name, email address, and message when you contact us, and your email address when you subscribe to a newsletter.</li>
<li><strong>Technical information.</strong> IP address, browser and device type, referring page, pages visited, and timestamps recorded in server logs and security systems.</li>
<li><strong>Cookie information.</strong> Session and security cookies needed to operate the site. See our <a href="/cookie-policy">Cookie Policy</a> for details.</li>
<li><strong>Affiliate and referral information.</strong> When you follow an affiliate link, the destination merchant or affiliate network may record the referral. We may receive aggregate or transactional reports, but we do not receive your full payment-card details.</li>
</ul>

<h2>How we use information</h2>
<ul>
<li>To operate, secure, and maintain the website.</li>
<li>To respond to questions and requests.</li>
<li>To send newsletters or updates when you have asked for them.</li>
<li>To understand which content and links are useful and to improve the site.</li>
<li>To measure affiliate referrals and comply with legal obligations.</li>
</ul>
<p>Where data-protection law requires a legal basis, we rely on our legitimate interests in operating and improving the site, your consent where we ask for it, and compliance with legal obligations.</p>

<h2>Cookies and analytics</h2>
<p>We use essential cookies for session management and security. We do not currently set first-party advertising or analytics cookies. Third-party websites reached through affiliate links may set their own cookies after you leave our site; their privacy and cookie policies apply. You can control cookies through your browser settings.</p>

<h2>Sharing information</h2>
<p>We may share limited information with service providers that help us host and operate the site, send email, prevent abuse, or measure affiliate referrals. We may also disclose information when required by law or to protect our rights. We do not sell personal information.</p>

<h2>International transfers</h2>
<p>Our service providers may process information in countries other than your own. Where required, we use appropriate safeguards for those transfers.</p>

<h2>Retention</h2>
<p>We keep information only for as long as needed for the purposes described above, including to maintain security records, resolve disputes, and meet legal requirements. Newsletter information is kept until you unsubscribe or ask us to delete it.</p>

<h2>Security</h2>
<p>We use reasonable technical and organisational measures to protect information. No method of transmission or storage is completely secure, so we cannot guarantee absolute security.</p>

<h2>Your rights</h2>
<p>Depending on where you live, you may have the right to access, correct, delete, restrict, or object to the processing of your personal data, to request portability, or to withdraw consent. To exercise a right, contact <a href="mailto:info@zeronebit.com">info@zeronebit.com</a>. You may also have the right to complain to your local data-protection authority.</p>

<h2>Children</h2>
<p>The site is not directed to children under 16, and we do not knowingly collect personal data from them.</p>

<h2>Changes to this policy</h2>
<p>We may update this policy to reflect changes in the site or the law. The updated version will be posted here with a new last-updated date.</p>
HTML;

        $terms = <<<'HTML'
<p><strong>Last updated:</strong> 4 November 2026</p>
<p>These Terms of Service govern your access to and use of ZeroOneBit. By using the site, you agree to these terms. If you do not agree, please do not use the site.</p>

<h2>Informational content</h2>
<p>ZeroOneBit publishes camera, lens, accessory, and photography reviews, comparisons, buying guides, specifications, prices, and ratings for general information. Products, prices, availability, and specifications can change. We may make mistakes or publish outdated information, so verify important details with the manufacturer or retailer before buying. Nothing on this site is professional, financial, or legal advice.</p>

<h2>Affiliate relationships</h2>
<p>ZeroOneBit is reader-supported. We participate in affiliate programmes, including Amazon Associates, and may earn a commission when you buy through links on our site at no additional cost to you. Affiliate relationships do not determine our editorial conclusions, ratings, or recommendations.</p>

<h2>Intellectual property</h2>
<p>The site's text, design, graphics, logos, and original content are owned by or licensed to ZeroOneBit and are protected by applicable intellectual-property laws. You may share links and short quotations for personal, non-commercial use. You may not republish substantial portions, scrape the site at scale, or use our content to train or operate a competing service without permission.</p>

<h2>Acceptable use</h2>
<p>You agree not to misuse the site, interfere with its operation, attempt to gain unauthorised access, upload malicious code, scrape it in a way that burdens our systems, or use it for unlawful purposes. We may restrict or suspend access where necessary to protect the site or other users.</p>

<h2>Third-party links</h2>
<p>The site contains links to retailers, manufacturers, affiliate networks, and other third-party sites. We do not control those sites and are not responsible for their content, availability, privacy practices, or terms. Your use of a third-party site is governed by that site's terms and policies.</p>

<h2>Disclaimer of warranties</h2>
<p>To the maximum extent permitted by law, the site and its content are provided "as is" and "as available" without warranties of any kind, whether express or implied, including warranties of accuracy, merchantability, fitness for a particular purpose, and non-infringement.</p>

<h2>Limitation of liability</h2>
<p>To the maximum extent permitted by law, ZeroOneBit and its contributors will not be liable for indirect, incidental, special, consequential, or punitive damages, or for lost profits, data, or opportunities, arising from your use of the site or reliance on its content. Nothing in these terms limits liability that cannot be limited by law.</p>

<h2>Indemnity</h2>
<p>You agree to indemnify and hold ZeroOneBit harmless from claims and costs arising from your misuse of the site or violation of these terms, to the extent permitted by law.</p>

<h2>Changes</h2>
<p>We may update these terms from time to time. Continued use of the site after an update means you accept the revised terms.</p>

<h2>Governing law</h2>
<p>These terms are governed by the laws applicable to the operator of ZeroOneBit, without regard to conflict-of-law principles. Nothing here limits mandatory consumer rights available in your country of residence.</p>

<h2>Contact</h2>
<p>Questions about these terms can be sent to <a href="mailto:info@zeronebit.com">info@zeronebit.com</a>.</p>
HTML;

        $cookies = <<<'HTML'
<p><strong>Last updated:</strong> 4 November 2026</p>
<p>This Cookie Policy explains how ZeroOneBit uses cookies and similar technologies, why we use them, and how you can manage them.</p>

<h2>What are cookies?</h2>
<p>Cookies are small text files placed on your device by a website. They help a site remember information between requests, keep you signed in, protect forms, and understand how the site is used. Similar technologies include local storage and pixels.</p>

<h2>Cookies we use</h2>
<ul>
<li><strong>zeroonebit-session</strong> — an essential session cookie that identifies your browsing session and supports login and form security. It normally expires when your session ends or after the configured session lifetime.</li>
<li><strong>XSRF-TOKEN</strong> — an essential security cookie used to protect forms against cross-site request forgery. It is short-lived.</li>
<li><strong>remember_web_*</strong> — if you choose a "remember me" option when signing in, this functional cookie keeps you signed in on that device. It expires after the configured remember-me period or when you sign out.</li>
</ul>
<p>We do not currently set first-party advertising or analytics cookies. Third-party websites reached through affiliate links may set their own cookies after you leave our site; those cookies are controlled by the third party and are subject to its cookie and privacy policies.</p>

<h2>Why we use cookies</h2>
<p>Essential cookies are necessary to operate the site securely and to provide features you request. Without them, login, forms, and some security protections may not work. Because these cookies are necessary, they may be set without consent where permitted by law.</p>

<h2>Managing cookies</h2>
<p>You can block or delete cookies through your browser settings. Blocking essential cookies may prevent parts of the site from working. To manage interest-based advertising, use the controls offered by the relevant advertising provider or industry opt-out tools.</p>

<h2>Changes to this policy</h2>
<p>If we add or change cookie-based features, we will update this policy and, where required, provide additional choices. The last-updated date above shows when this policy last changed.</p>

<h2>Contact</h2>
<p>Questions about this Cookie Policy can be sent to <a href="mailto:info@zeronebit.com">info@zeronebit.com</a>. See also our <a href="/privacy-policy">Privacy Policy</a> and <a href="/terms-of-service">Terms of Service</a>.</p>
HTML;

        $pages = [
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'meta_title' => 'Privacy Policy | ZeroOneBit',
                'meta_description' => 'How ZeroOneBit collects, uses, and protects personal data, including cookies, server logs, newsletter messages, and affiliate links.',
                'content' => $privacy,
            ],
            'terms-of-service' => [
                'title' => 'Terms of Service',
                'meta_title' => 'Terms of Service | ZeroOneBit',
                'meta_description' => 'The terms governing use of ZeroOneBit camera, lens, and accessory reviews, buying guides, and affiliate links.',
                'content' => $terms,
            ],
            'cookie-policy' => [
                'title' => 'Cookie Policy',
                'meta_title' => 'Cookie Policy | ZeroOneBit',
                'meta_description' => 'Which cookies ZeroOneBit uses, why they are necessary, and how to manage them in your browser.',
                'content' => $cookies,
            ],
        ];

        foreach ($pages as $slug => $data) {
            DB::table('pages')->where('slug', $slug)->update([
                'title' => $data['title'],
                'meta_title' => $data['meta_title'],
                'meta_description' => $data['meta_description'],
                'content' => $data['content'],
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Legal copy is editorial content. Restore from the database backup if needed.
    }
};
