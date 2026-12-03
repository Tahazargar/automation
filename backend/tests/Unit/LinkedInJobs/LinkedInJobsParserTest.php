<?php

declare(strict_types=1);

use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Parsing\HtmlDocument;
use App\Modules\LinkedInJobs\Parsing\LinkedInJobsParser;
use App\Modules\LinkedInJobs\Services\LinkedInJobsService;

function linkedInJobsHtml(): string
{
    return <<<'HTML'
    <ul>
      <li>
        <div class="base-card base-search-card job-search-card" data-entity-urn="urn:li:jobPosting:3812345678">
          <a class="base-card__full-link" href="https://www.linkedin.com/jobs/view/3812345678/?refId=abc&trackingId=xyz">
            <span class="sr-only">Senior PHP Developer</span>
          </a>
          <div class="base-search-card__info">
            <h3 class="base-search-card__title">Senior PHP Developer</h3>
            <h4 class="base-search-card__subtitle">
              <a class="hidden-nested-link" href="https://www.linkedin.com/company/acme">Acme Corp</a>
            </h4>
            <div class="base-search-card__metadata">
              <span class="job-search-card__location">Tehran, Iran</span>
              <time class="job-search-card__listdate" datetime="2026-11-30">2 days ago</time>
              <span class="job-search-card__salary-info">$3,000/mo</span>
            </div>
          </div>
        </div>
      </li>
      <li>
        <div class="base-card base-search-card job-search-card" data-entity-urn="urn:li:jobPosting:3899999999">
          <a class="base-card__full-link" href="https://www.linkedin.com/jobs/view/3899999999/?refId=def"></a>
          <h3 class="base-search-card__title">Backend Engineer</h3>
          <h4 class="base-search-card__subtitle">Beta Ltd</h4>
          <span class="job-search-card__location">Remote</span>
        </div>
      </li>
      <li><div class="promoted-ad">Sponsored</div></li>
    </ul>
    HTML;
}

it('parses job cards from linkedin guest search html', function (): void {
    $response = new FetchResponse('https://www.linkedin.com/jobs-guest/search', 200, linkedInJobsHtml());

    $items = app(LinkedInJobsService::class)->parse(
        $response,
        new CrawlServiceConfig('linkedin-jobs', 'http'),
    );

    expect($items)->toHaveCount(2)
        ->and($items[0]->uniqueKey)->toBe('3812345678')
        ->and($items[0]->payload['title'])->toBe('Senior PHP Developer')
        ->and($items[0]->payload['company'])->toBe('Acme Corp')
        ->and($items[0]->payload['location'])->toBe('Tehran, Iran')
        ->and($items[0]->payload['posted_at'])->toBe('2026-11-30')
        ->and($items[0]->payload['salary'])->toBe('$3,000/mo')
        ->and($items[0]->sourceUrl)->toBe('https://www.linkedin.com/jobs/view/3812345678/')
        ->and($items[1]->uniqueKey)->toBe('3899999999')
        ->and($items[1]->payload['company'])->toBe('Beta Ltd')
        ->and($items[1]->payload['location'])->toBe('Remote')
        ->and($items[1]->payload['remote'])->toBeTrue();
});

it('ignores cards without a title or identifier', function (): void {
    $html = '<ul><li><div class="base-card">No title here</div></li></ul>';

    $items = app(LinkedInJobsService::class)->parse(
        new FetchResponse('https://www.linkedin.com/jobs-guest/search', 200, $html),
        new CrawlServiceConfig('linkedin-jobs', 'http'),
    );

    expect($items)->toBe([]);
});

it('marks every card as remote and easy apply when those filters are active', function (): void {
    $items = app(LinkedInJobsParser::class)->parseSearch(
        HtmlDocument::fromString(linkedInJobsHtml()),
        remoteOnly: true,
        easyApplyOnly: true,
    );

    expect($items)->toHaveCount(2)
        ->and($items[0]->payload['remote'])->toBeTrue()
        ->and($items[0]->payload['easy_apply'])->toBeTrue()
        ->and($items[1]->payload['remote'])->toBeTrue()
        ->and($items[1]->payload['easy_apply'])->toBeTrue();
});

function linkedInJobDetailHtml(): string
{
    return <<<'HTML'
    <html>
      <head>
        <script type="application/ld+json">
        {"@context":"http://schema.org","@type":"JobPosting","title":"Senior PHP Developer","description":"<p>Build scalable APIs with Laravel.</p><ul><li>PHP 8</li><li>PostgreSQL</li></ul>","datePosted":"2026-11-30","validThrough":"2027-01-30","employmentType":["FULL_TIME"],"hiringOrganization":{"@type":"Organization","name":"Acme Corp","sameAs":"https://www.linkedin.com/company/acme?trk=x"},"jobLocationType":"TELECOMMUTE","directApply":true,"baseSalary":{"@type":"MonetaryAmount","currency":"USD","value":{"@type":"QuantitativeValue","minValue":3000,"maxValue":5000,"unitText":"MONTH"}}}
        </script>
      </head>
      <body>
        <div class="num-applicants__caption">37 applicants</div>
        <button class="jobs-apply-button" aria-label="Easy Apply">Easy Apply</button>
      </body>
    </html>
    HTML;
}

it('parses a job detail page from json-ld', function (): void {
    $detail = app(LinkedInJobsParser::class)->parseDetail(
        HtmlDocument::fromString(linkedInJobDetailHtml()),
    );

    expect($detail['description'])->toContain('Build scalable APIs')
        ->and($detail['description'])->not->toContain('<p>')
        ->and($detail['company'])->toBe('Acme Corp')
        ->and($detail['company_url'])->toBe('https://www.linkedin.com/company/acme')
        ->and($detail['posted_at'])->toBe('2026-11-30')
        ->and($detail['valid_through'])->toBe('2027-01-30')
        ->and($detail['employment_type'])->toBe('FULL_TIME')
        ->and($detail['remote'])->toBeTrue()
        ->and($detail['easy_apply'])->toBeTrue()
        ->and($detail['salary'])->toContain('3,000')
        ->and($detail['salary'])->toContain('5,000')
        ->and($detail['applicants'])->toBe('37 applicants')
        ->and($detail['detail_fetched_at'])->not->toBeNull();
});

it('falls back to the detail dom when json-ld is missing', function (): void {
    $html = <<<'HTML'
    <html><body>
      <div class="job-details-jobs-unified-top-card__workplace-type">Remote</div>
      <ul class="description__job-criteria-list">
        <li class="description__job-criteria-item">
          <h3 class="description__job-criteria-subheader">Seniority level</h3>
          <span class="description__job-criteria-text">Mid-Senior level</span>
        </li>
        <li class="description__job-criteria-item">
          <h3 class="description__job-criteria-subheader">Employment type</h3>
          <span class="description__job-criteria-text">Full-time</span>
        </li>
        <li class="description__job-criteria-item">
          <h3 class="description__job-criteria-subheader">Job function</h3>
          <span class="description__job-criteria-text">Engineering</span>
        </li>
        <li class="description__job-criteria-item">
          <h3 class="description__job-criteria-subheader">Industries</h3>
          <span class="description__job-criteria-text">Software Development</span>
        </li>
      </ul>
      <div class="show-more-less-html__markup"><p>Hello <strong>world</strong></p></div>
      <button class="jobs-apply-button">Apply</button>
    </body></html>
    HTML;

    $detail = app(LinkedInJobsParser::class)->parseDetail(HtmlDocument::fromString($html));

    expect($detail['seniority_level'])->toBe('Mid-Senior level')
        ->and($detail['employment_type'])->toBe('Full-time')
        ->and($detail['job_function'])->toBe('Engineering')
        ->and($detail['industries'])->toBe('Software Development')
        ->and($detail['description'])->toBe('Hello world')
        ->and($detail['remote'])->toBeTrue()
        ->and($detail['easy_apply'])->toBeFalse();
});
