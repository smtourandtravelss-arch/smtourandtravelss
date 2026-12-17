<?php

use App\Models\Redirect;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Page addresses without ".php": /cab-services.php → /cab-services.
 *
 * Renames every page / blog post / landing page whose address ends in ".php" and updates the
 * links that point to it: menus, footer and buttons (Site Settings), page sections, canonical
 * URLs and Admin → Redirects. The old .php addresses keep working: they get a 301 to the new one.
 * A page is skipped when the address without .php is already used by another page.
 * Admin → System & Database → "Update database" runs it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $map = [];
        $taken = DB::table('pages')->pluck('slug')->map(fn ($s) => strtolower((string) $s))->flip();
        foreach (DB::table('pages')->where('slug', 'like', '%.php')->get(['id', 'slug']) as $page) {
            $new = preg_replace('/\.php$/i', '', (string) $page->slug);
            if ($new === '' || isset($taken[strtolower($new)])) {
                continue; // that address is already another page
            }
            DB::table('pages')->where('id', $page->id)->update(['slug' => $new]);
            $taken[strtolower($new)] = true;
            $map[$page->slug] = $new;
        }
        if ($map === []) {
            return;
        }

        $fix = function (?string $text) use ($map): ?string {
            if ($text === null || $text === '' || stripos($text, '.php') === false) {
                return $text;
            }
            foreach ($map as $old => $new) {
                // whole address only: "about-us.php" but not "my-about-us.php" or "about-us.php5"
                $text = preg_replace('~(?<![A-Za-z0-9_&.-])'.preg_quote($old, '~').'(?![A-Za-z0-9_-])~i', $new, $text);
            }

            return $text;
        };
        $update = function (string $table, array $columns) use ($fix): void {
            if (! Schema::hasTable($table)) {
                return;
            }
            $columns = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
            foreach (DB::table($table)->get(array_merge(['id'], $columns)) as $row) {
                $changes = [];
                foreach ($columns as $c) {
                    $value = $fix($row->{$c});
                    if ($value !== $row->{$c}) {
                        $changes[$c] = $value;
                    }
                }
                if ($changes) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        };

        // canonical copied from the address bar while the site showed /public/…
        DB::table('pages')->where('canonical_url', 'like', '%/public/%')->orWhere('canonical_url', 'like', '%/public')
            ->get(['id', 'canonical_url'])->each(fn ($p) => DB::table('pages')->where('id', $p->id)->update([
                'canonical_url' => preg_replace('~^((?:https?://[^/]+)?)/public(?=/|$)~i', '$1', (string) $p->canonical_url),
            ]));

        $update('settings', ['value']);
        $update('pages', ['content', 'canonical_url', 'custom_schema', 'excerpt']);
        $update('redirects', ['to_url']);
        $update('categories', ['description']);

        // A redirect "/cab-services → /cab-services.php" now points to itself: switch it off (no loop)
        if (Schema::hasTable('redirects')) {
            foreach (DB::table('redirects')->where('is_active', true)->get(['id', 'from_path', 'to_url']) as $r) {
                $to = (string) $r->to_url;
                $host = strtolower((string) parse_url($to, PHP_URL_HOST));
                $own = $host === '' || preg_replace('~^www\.~', '', $host) === 'smcabservice.in';
                if ($own && Redirect::normalize((string) $r->from_path) === Redirect::normalize($to)) {
                    DB::table('redirects')->where('id', $r->id)->update(['is_active' => false]);
                }
            }
        }

        Setting::flush();
    }

    public function down(): void
    {
        // page addresses can be changed back one by one in Admin → Pages → Page URL
    }
};
