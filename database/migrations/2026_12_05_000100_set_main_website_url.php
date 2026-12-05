<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Canonical tags, sitemap and the www redirect use one main address.
 * When Site Settings → Website address is still empty, set it to https://www.smcabservice.in
 * (so http://, https:// without www and http://www all point to it).
 * Admin → System & Database → "Update database" runs it. It can be changed in Site Settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        $raw = DB::table('settings')->where('key', 'website_url')->value('value');
        $value = $raw === null ? null : json_decode((string) $raw, true);
        $current = is_string($value) ? trim($value) : '';
        if ($current !== '') {
            return; // already set by the admin
        }
        Setting::putMany(['website_url' => 'https://www.smcabservice.in']);
    }

    public function down(): void
    {
        // setting change — edit it in Site Settings if needed
    }
};
