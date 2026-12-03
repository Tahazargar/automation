<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | LinkedIn public jobs
    |--------------------------------------------------------------------------
    |
    | Defaults used by the LinkedInJobs crawl service. Per-service overrides
    | live in the crawl_services.settings JSON column (keywords, location,
    | pages, geo_id, distance, posted_within, urls).
    |
    */
    'base_url' => env(
        'LINKEDIN_SEARCH_URL',
        'https://www.linkedin.com/jobs-guest/jobs/api/seeMoreJobPostings/search',
    ),

    'keywords' => env('LINKEDIN_KEYWORDS', 'php developer'),
    'location' => env('LINKEDIN_LOCATION', ''),
    'pages' => (int) env('LINKEDIN_PAGES', 1),
    'page_size' => (int) env('LINKEDIN_PAGE_SIZE', 25),

    /*
    |--------------------------------------------------------------------------
    | Search filters
    |--------------------------------------------------------------------------
    |
    | workplace: comma separated list of remote, hybrid, onsite (LinkedIn
    | `f_WT`). easy_apply_only maps to `f_AL=true`.
    |
    */

    'workplace' => env('LINKEDIN_WORKPLACE', ''),
    'easy_apply_only' => (bool) env('LINKEDIN_EASY_APPLY', false),

    /*
    |--------------------------------------------------------------------------
    | Job detail pages
    |--------------------------------------------------------------------------
    |
    | Details add one request per job, so they are capped and refreshed
    | infrequently. Set LINKEDIN_FETCH_DETAILS=false to crawl cards only.
    |
    */

    'fetch_details' => (bool) env('LINKEDIN_FETCH_DETAILS', true),
    'max_details' => (int) env('LINKEDIN_MAX_DETAILS', 10),
    'detail_refresh_days' => (int) env('LINKEDIN_DETAIL_REFRESH_DAYS', 14),
    'detail_delay_ms' => (int) env('LINKEDIN_DETAIL_DELAY_MS', 5000),
    'detail_url' => env(
        'LINKEDIN_DETAIL_URL',
        'https://www.linkedin.com/jobs-guest/jobs/api/jobPosting',
    ),
    // Optional fetcher driver for detail pages (e.g. "browser"); empty = run driver.
    'detail_driver' => env('LINKEDIN_DETAIL_DRIVER', ''),

    /*
    |--------------------------------------------------------------------------
    | Default schedule
    |--------------------------------------------------------------------------
    |
    | Applied when the service row is first created. Every 12 hours keeps the
    | request volume low enough to avoid LinkedIn rate limiting.
    |
    */

    'schedule' => env('LINKEDIN_SCHEDULE', '0 */12 * * *'),

    'user_agent' => env(
        'LINKEDIN_USER_AGENT',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        .'(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
    ),
];
