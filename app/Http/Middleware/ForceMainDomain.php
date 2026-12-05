<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;

/**
 * One address for the whole website (SEO): visitors who open the domain without / with "www"
 * are sent (301) to the main address from Admin → Site Settings → Website address,
 * e.g. smcabservice.in/about-us.php → https://www.smcabservice.in/about-us.php.
 *
 * Only the www / non-www twin of the main domain is redirected: localhost, temporary
 * hosting domains and form posts are left alone. http → https is done by public/.htaccess.
 */
class ForceMainDomain
{
    public function handle(Request $request, Closure $next)
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true) || ! Installer::isInstalled()) {
            return $next($request);
        }

        try {
            $main = trim((string) Setting::get('website_url', ''));
        } catch (\Throwable) {
            return $next($request); // database not reachable: never block the website
        }
        $parts = $main !== '' ? parse_url($main) : false;
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '') {
            return $next($request);
        }

        $twin = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host;
        if (strtolower($request->getHost()) !== $twin) {
            return $next($request);
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return redirect()->away($scheme.'://'.$host.$port.$request->getRequestUri(), 301);
    }
}
