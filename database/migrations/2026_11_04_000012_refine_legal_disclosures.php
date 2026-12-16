<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the site-specific measurement disclosures that are implemented in
     * TrackPageViews and AffiliateController.
     */
    public function up(): void
    {
        $privacy = DB::table('pages')->where('slug', 'privacy-policy')->value('content');

        if ($privacy && ! str_contains($privacy, 'Page-view and affiliate measurement')) {
            $addition = <<<'HTML'
<h2>Page-view and affiliate measurement</h2>
<p>When you view a page, our server records the page URL, route name, referrer, user agent, a one-way SHA-256 hash of your IP address, a random session identifier, and a timestamp. We do not store the raw IP address in these page-view records. When you click an affiliate link, we record the product, link type, referring page, a one-way hash of your IP address, session identifier, and time so we can measure referrals, attribute commissions, and detect abuse.</p>

<h2>Accounts and service providers</h2>
<p>If you create an account, we collect your name, email address, and a hashed password; we do not store plain-text passwords. Our pages request web fonts from Bunny Fonts and icon assets from cdnjs. Those providers receive standard request information such as your IP address and user agent, as described in our <a href="/cookie-policy">Cookie Policy</a>.</p>

HTML;

            $privacy = str_replace('<h2>Changes to this policy</h2>', $addition.'<h2>Changes to this policy</h2>', $privacy);
            DB::table('pages')->where('slug', 'privacy-policy')->update([
                'content' => $privacy,
                'updated_at' => now(),
            ]);
        }

        $cookies = DB::table('pages')->where('slug', 'cookie-policy')->value('content');

        if ($cookies && ! str_contains($cookies, 'First-party measurement')) {
            $addition = <<<'HTML'
<h2>First-party measurement</h2>
<p>We measure page views on our own servers. We record the page URL, route name, referrer, user agent, a one-way SHA-256 hash of your IP address, a random session identifier, and a timestamp. These records are not stored in a separate advertising cookie and are not used to track you across other websites.</p>

HTML;

            $cookies = str_replace('<h2>Changes to this policy</h2>', $addition.'<h2>Changes to this policy</h2>', $cookies);
            DB::table('pages')->where('slug', 'cookie-policy')->update([
                'content' => $cookies,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Editorial content refinement; no automatic rollback.
    }
};
