<?php

namespace App\Support;

/**
 * Where did an enquiry come from? Decided from facts only: the click id / UTM tags in the address the
 * visitor arrived on, or the website that sent them (referrer). main.js collects them, see "lead source".
 */
class LeadSource
{
    public const LABELS = [
        'google_ads' => 'Google Ads',
        'meta' => 'Meta (FB / Insta)',
        'google_search' => 'Google Search',
        'direct' => 'Direct',
        'other' => 'Other',
    ];

    /** Enquiries saved before tracking was added have no source. */
    public const UNKNOWN = 'Not tracked';

    private const PARAMS = ['gclid', 'gbraid', 'wbraid', 'gad_source', 'gad_campaignid', 'fbclid', 'msclkid',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public static function label(?string $source): string
    {
        return self::LABELS[$source] ?? self::UNKNOWN;
    }

    public static function color(?string $source): string
    {
        return match ($source) {
            'google_ads' => 'warning',
            'meta' => 'info',
            'google_search' => 'success',
            'direct' => 'primary',
            default => 'gray',
        };
    }

    /** Tracking tags in a page address. */
    public static function params(?string $url): array
    {
        parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $q);
        $out = [];
        foreach (self::PARAMS as $k) {
            if (isset($q[$k]) && is_string($q[$k]) && trim($q[$k]) !== '') {
                $out[$k] = mb_substr(trim(strip_tags($q[$k])), 0, 200);
            }
        }

        return $out;
    }

    /**
     * @param  string|null  $landing  address the visitor arrived on
     * @param  string|null  $referrer  website that sent the visitor ('' = none)
     * @return array{source: string, campaign: ?string, landing: string, referrer: string}
     */
    public static function detect(?string $landing, ?string $referrer, string $userAgent = ''): array
    {
        $p = self::params($landing);
        $host = strtolower((string) parse_url((string) $referrer, PHP_URL_HOST));
        $utm = strtolower($p['utm_source'] ?? '');
        $medium = strtolower($p['utm_medium'] ?? '');
        $isMetaName = (bool) preg_match('/^(fb|ig|an|msg|facebook|instagram|meta|messenger)\b|facebook|instagram/', $utm);
        $isPaid = (bool) preg_match('/cpc|ppc|paid|ads?\b/', $medium);

        $source = match (true) {
            // a click id is certain; the other tags can be typed by hand
            isset($p['gclid']) || isset($p['gbraid']) || isset($p['wbraid']) => 'google_ads',
            isset($p['fbclid']) || $isMetaName => 'meta',
            isset($p['gad_source']) || isset($p['gad_campaignid']) => 'google_ads',
            str_contains($utm, 'google') => $isPaid || str_contains($utm, 'ads') ? 'google_ads' : ($medium === 'organic' ? 'google_search' : 'other'),
            $utm !== '' || isset($p['msclkid']) => 'other',
            self::isHost($host, ['facebook.com', 'instagram.com', 'fb.com', 'messenger.com']) => 'meta',
            (bool) preg_match('/(^|\.)google\.[a-z.]{2,6}$/', $host) => 'google_search',
            $host !== '' => 'other',
            // Facebook / Instagram in-app browser often sends no referrer
            (bool) preg_match('/FBAN|FBAV|Instagram/', $userAgent) => 'meta',
            default => 'direct',
        };

        $campaign = $p['utm_campaign'] ?? $p['gad_campaignid'] ?? null;
        if ($source === 'other' && $campaign === null) {
            $campaign = $p['utm_source'] ?? (isset($p['msclkid']) ? 'Bing Ads' : ($host !== '' ? $host : null));
        }

        return [
            'source' => $source,
            'campaign' => $campaign !== null ? mb_substr($campaign, 0, 190) : null,
            'landing' => mb_substr((string) $landing, 0, 1000),
            'referrer' => mb_substr((string) $referrer, 0, 500),
        ];
    }

    private static function isHost(string $host, array $domains): bool
    {
        foreach ($domains as $d) {
            if ($host === $d || str_ends_with($host, '.'.$d)) {
                return true;
            }
        }

        return false;
    }
}
