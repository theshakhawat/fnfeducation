<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Website Visitor Statistics
    |--------------------------------------------------------------------------
    |
    | Every page opened on the public website is recorded for Admin → Visitors.
    | "cookie" holds a random ID so the same browser counts as one visitor.
    | Visitors not seen for "keep_months" are deleted by the daily scheduler.
    |
    */

    'enabled' => (bool) env('VISITOR_TRACKING', true),

    'cookie' => 'site_visitor',

    'keep_months' => (int) env('VISITOR_KEEP_MONTHS', 13),

    /*
    |--------------------------------------------------------------------------
    | Pages That Are Never Recorded
    |--------------------------------------------------------------------------
    |
    | "reset-password/*" is here because its address holds a secret token.
    |
    */

    'ignored_paths' => [
        'admin', 'admin/*',
        'dashboard', 'dashboard/*',
        'storage/*',
        'build/*',
        'up',
        'logout',
        'reset-password/*',
    ],

    'bots' => '~bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|axios|go-http|java/~i',

    /*
    |--------------------------------------------------------------------------
    | Location and Internet Provider
    |--------------------------------------------------------------------------
    |
    | Looked up from the IP address after the page has been sent. Results are
    | kept for "cache_days"; a failed lookup is tried again after a few minutes.
    |
    */

    'geo' => [
        'enabled' => (bool) env('VISITOR_GEO_LOOKUP', true),
        'url' => env('VISITOR_GEO_URL', 'https://ipwho.is/{ip}'),
        'timeout' => 4,
        'cache_days' => 7,
        'retry_minutes' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cloudflare Behind a Local Proxy
    |--------------------------------------------------------------------------
    |
    | Only for servers where every request arrives from 127.0.0.1 without an
    | X-Forwarded-For header (e.g. a Cloudflare Tunnel). Turn it on only if the
    | server cannot be reached directly, or visitors could fake their IP.
    |
    */

    'trust_cloudflare_via_loopback' => (bool) env('VISITOR_CLOUDFLARE_LOOPBACK', false),

];
