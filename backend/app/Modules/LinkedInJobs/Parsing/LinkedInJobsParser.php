<?php

declare(strict_types=1);

namespace App\Modules\LinkedInJobs\Parsing;

use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Parsing\HtmlDocument;
use Carbon\CarbonImmutable;
use JsonException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Every LinkedIn selector lives in this class: when LinkedIn changes its
 * markup, this is the only file that needs updating.
 *
 * Parsing is defensive. Search cards without a title or identifier are
 * skipped, and detail fields that cannot be found are simply omitted.
 */
final class LinkedInJobsParser
{
    private const CARD_SELECTOR = 'li';

    /** @var list<string> */
    private const CARD_TITLE_SELECTORS = ['h3.base-search-card__title', '.base-search-card__title'];

    /** @var list<string> */
    private const CARD_COMPANY_SELECTORS = [
        'h4.base-search-card__subtitle a',
        'h4.base-search-card__subtitle',
    ];

    /** @var list<string> */
    private const CARD_LINK_SELECTORS = ['a.base-card__full-link', 'a[href*="/jobs/view/"]'];

    private const CARD_URN_SELECTOR = '[data-entity-urn]';

    private const CARD_LOCATION_SELECTOR = '.job-search-card__location';

    private const CARD_POSTED_SELECTOR = 'time';

    private const CARD_SALARY_SELECTOR = '.job-search-card__salary-info';

    private const CARD_EMPLOYMENT_SELECTOR = '.job-search-card__employment-type';

    /** @var list<string> */
    private const DETAIL_DESCRIPTION_SELECTORS = [
        '.show-more-less-html__markup',
        '.description__text',
    ];

    private const DETAIL_CRITERIA_ITEM = '.description__job-criteria-item';

    private const DETAIL_CRITERIA_LABEL = '.description__job-criteria-subheader';

    private const DETAIL_CRITERIA_VALUE = '.description__job-criteria-text';

    private const DETAIL_APPLICANTS = '.num-applicants__caption';

    private const DETAIL_APPLY_BUTTON = '.jobs-apply-button';

    private const DETAIL_WORKPLACE = '.job-details-jobs-unified-top-card__workplace-type';

    private const DETAIL_TOPCARD_LOCATION = '.topcard__flavor--bullet';

    private const DETAIL_COMPANY_LINK = '.topcard__org-name-link';

    private const DETAIL_COMPANY_LOGO = '.topcard__flavor img';

    private const DETAIL_JSON_LD = 'script[type="application/ld+json"]';

    private const MAX_DESCRIPTION_LENGTH = 20000;

    /**
     * @return array<int, CrawlItemData>
     */
    public function parseSearch(HtmlDocument $html, bool $remoteOnly = false, bool $easyApplyOnly = false): array
    {
        $items = [];

        $html->filter(self::CARD_SELECTOR)->each(function (Crawler $card) use (&$items, $remoteOnly, $easyApplyOnly): void {
            $item = $this->parseCard($card, $remoteOnly, $easyApplyOnly);

            if ($item !== null) {
                $items[] = $item;
            }
        });

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function parseDetail(HtmlDocument $html): array
    {
        $fields = [];
        $posting = $this->jobPostingJsonLd($html);

        if ($posting !== null) {
            $fields = $this->fieldsFromJsonLd($posting);
        }

        $fields = array_merge($fields, $this->fieldsFromDom($html));

        if (isset($fields['description']) && is_string($fields['description'])) {
            $fields['description'] = $this->limitDescription($fields['description']);
        }

        $fields['detail_fetched_at'] = CarbonImmutable::now()->toIso8601String();

        return array_filter(
            $fields,
            static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [],
        );
    }

    private function parseCard(Crawler $card, bool $remoteOnly, bool $easyApplyOnly): ?CrawlItemData
    {
        $title = $this->firstText($card, self::CARD_TITLE_SELECTORS);

        if ($title === null) {
            return null;
        }

        $href = $this->firstAttribute($card, self::CARD_LINK_SELECTORS, 'href');
        $urn = $this->attribute($card, self::CARD_URN_SELECTOR, 'data-entity-urn');

        $jobId = $this->jobId($urn, $href);
        $url = $this->cleanUrl($href) ?? ($jobId !== null ? 'https://www.linkedin.com/jobs/view/'.$jobId.'/' : null);
        $uniqueKey = $jobId ?? ($url !== null ? sha1($url) : null);

        if ($uniqueKey === null) {
            return null;
        }

        $location = $this->text($card, self::CARD_LOCATION_SELECTOR);

        $payload = array_filter([
            'job_id' => $jobId,
            'title' => $title,
            'company' => $this->firstText($card, self::CARD_COMPANY_SELECTORS),
            'location' => $location,
            'posted_at' => $this->attribute($card, self::CARD_POSTED_SELECTOR, 'datetime')
                ?? $this->text($card, self::CARD_POSTED_SELECTOR),
            'salary' => $this->text($card, self::CARD_SALARY_SELECTOR),
            'employment_type' => $this->text($card, self::CARD_EMPLOYMENT_SELECTOR),
            // LinkedIn's remote filter returns remote jobs whose cards still
            // show the company city, so the filter is the best signal here.
            'remote' => $this->looksRemote($location) ?: ($remoteOnly ? true : null),
            'easy_apply' => $easyApplyOnly ? true : null,
            'url' => $url,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return new CrawlItemData(
            uniqueKey: $uniqueKey,
            payload: $payload,
            sourceUrl: $url,
            crawledAt: CarbonImmutable::now(),
        );
    }

    /**
     * @param  array<string, mixed>  $posting
     * @return array<string, mixed>
     */
    private function fieldsFromJsonLd(array $posting): array
    {
        $fields = [];

        if (isset($posting['description']) && is_string($posting['description'])) {
            $fields['description'] = $this->plainText($posting['description']);
        }

        if (isset($posting['datePosted']) && is_string($posting['datePosted'])) {
            $fields['posted_at'] = $posting['datePosted'];
        }

        if (isset($posting['validThrough']) && is_string($posting['validThrough'])) {
            $fields['valid_through'] = $posting['validThrough'];
        }

        $employmentType = $this->stringList($posting['employmentType'] ?? null);
        if ($employmentType !== []) {
            $fields['employment_type'] = implode(', ', $employmentType);
        }

        $organization = $posting['hiringOrganization'] ?? null;
        if (is_array($organization)) {
            if (isset($organization['name']) && is_string($organization['name'])) {
                $fields['company'] = $organization['name'];
            }

            if (isset($organization['sameAs']) && is_string($organization['sameAs'])) {
                $fields['company_url'] = $this->cleanCompanyUrl($organization['sameAs']);
            }
        }

        if (($posting['jobLocationType'] ?? null) === 'TELECOMMUTE') {
            $fields['remote'] = true;
            $fields['workplace_type'] = 'Remote';
        }

        if (isset($posting['directApply']) && is_bool($posting['directApply'])) {
            $fields['easy_apply'] = $posting['directApply'];
        }

        $salary = $this->formatSalary($posting['baseSalary'] ?? null);
        if ($salary !== null) {
            $fields['salary'] = $salary;
        }

        foreach (['industry' => 'industries', 'occupationalCategory' => 'job_function'] as $source => $target) {
            if (isset($posting[$source]) && is_string($posting[$source])) {
                $fields[$target] = $posting[$source];
            }
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldsFromDom(HtmlDocument $html): array
    {
        $fields = [];

        $description = $this->firstHtml($html, self::DETAIL_DESCRIPTION_SELECTORS);
        if ($description !== null) {
            $fields['description'] = $this->plainText($description);
        }

        $criteria = [];
        $html->filter(self::DETAIL_CRITERIA_ITEM)->each(function (Crawler $item) use (&$criteria): void {
            $label = $this->text($item, self::DETAIL_CRITERIA_LABEL);
            $value = $this->text($item, self::DETAIL_CRITERIA_VALUE);

            if ($label !== null && $value !== null) {
                $criteria[strtolower($label)] = $value;
            }
        });

        foreach ([
            'seniority level' => 'seniority_level',
            'employment type' => 'employment_type',
            'job function' => 'job_function',
            'industries' => 'industries',
        ] as $label => $field) {
            if (isset($criteria[$label])) {
                $fields[$field] = $criteria[$label];
            }
        }

        $applicants = $html->text(self::DETAIL_APPLICANTS);
        if ($applicants !== null) {
            $fields['applicants'] = $applicants;
        }

        $workplace = $html->text(self::DETAIL_WORKPLACE) ?? $html->text(self::DETAIL_TOPCARD_LOCATION);
        if ($workplace !== null) {
            $fields['workplace_type'] = $workplace;
            $fields['remote'] = $this->looksRemote($workplace);
        }

        $easyApply = $this->easyApplyFlag($html);
        if ($easyApply !== null) {
            $fields['easy_apply'] = $easyApply;
        }

        $companyUrl = $html->attribute(self::DETAIL_COMPANY_LINK, 'href');
        if ($companyUrl !== null) {
            $fields['company_url'] = $this->cleanCompanyUrl($companyUrl);
        }

        $logo = $html->attribute(self::DETAIL_COMPANY_LOGO, 'src');
        if ($logo !== null) {
            $fields['company_logo'] = $logo;
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function jobPostingJsonLd(HtmlDocument $html): ?array
    {
        $posting = null;

        $html->filter(self::DETAIL_JSON_LD)->each(function (Crawler $node) use (&$posting): void {
            if ($posting !== null) {
                return;
            }

            $raw = trim($node->text('', false));

            if ($raw === '') {
                return;
            }

            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return;
            }

            foreach ($this->jsonLdCandidates($decoded) as $candidate) {
                if ($this->isJobPosting($candidate)) {
                    $posting = $candidate;

                    return;
                }
            }
        });

        return $posting;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function jsonLdCandidates(mixed $decoded): array
    {
        if (! is_array($decoded)) {
            return [];
        }

        if (array_is_list($decoded)) {
            return array_values(array_filter($decoded, 'is_array'));
        }

        $graph = $decoded['@graph'] ?? null;

        if (is_array($graph) && array_is_list($graph)) {
            return array_values(array_filter($graph, 'is_array'));
        }

        /** @var array<string, mixed> $decoded */
        return [$decoded];
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function isJobPosting(array $candidate): bool
    {
        $type = $candidate['@type'] ?? null;

        if ($type === 'JobPosting') {
            return true;
        }

        return is_array($type) && in_array('JobPosting', $type, true);
    }

    private function formatSalary(mixed $salary): ?string
    {
        if (! is_array($salary)) {
            return null;
        }

        $currency = isset($salary['currency']) && is_string($salary['currency']) ? $salary['currency'] : null;
        $value = $salary['value'] ?? null;

        if (! is_array($value)) {
            return $currency;
        }

        $unit = isset($value['unitText']) && is_string($value['unitText']) ? $value['unitText'] : null;
        $min = $this->salaryNumber($value['minValue'] ?? null);
        $max = $this->salaryNumber($value['maxValue'] ?? null);
        $single = $this->salaryNumber($value['value'] ?? null);

        $range = match (true) {
            $min !== null && $max !== null => $min.' – '.$max,
            $min !== null => $min.'+',
            $max !== null => 'up to '.$max,
            $single !== null => $single,
            default => null,
        };

        if ($range === null) {
            return $currency;
        }

        return trim(implode(' ', array_filter([$currency, $range, $unit])));
    }

    private function salaryNumber(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 0, '.', ',');
        }

        if (is_string($value) && is_numeric($value)) {
            return number_format((float) $value, 0, '.', ',');
        }

        return null;
    }

    private function limitDescription(string $description): string
    {
        return mb_strlen($description) > self::MAX_DESCRIPTION_LENGTH
            ? mb_substr($description, 0, self::MAX_DESCRIPTION_LENGTH)
            : $description;
    }

    private function plainText(string $html): string
    {
        $withBreaks = preg_replace('#<(br|/p|/li|/div|/h[1-6])\s*/?>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function looksRemote(?string $value): bool
    {
        return $value !== null && preg_match('/\bremote\b/i', $value) === 1;
    }

    private function easyApplyFlag(HtmlDocument $html): ?bool
    {
        if ($html->filter('[data-tracking-control-name*="easy-apply"]')->count() > 0) {
            return true;
        }

        if ($html->filter('[data-tracking-control-name*="apply-link-offsite"]')->count() > 0) {
            return false;
        }

        $applyButton = $html->filter(self::DETAIL_APPLY_BUTTON);

        if ($applyButton->count() === 0) {
            return null;
        }

        $label = trim($applyButton->first()->text('', false));

        return stripos($label, 'easy apply') !== false;
    }

    private function jobId(?string $urn, ?string $href): ?string
    {
        if ($urn !== null && preg_match('/urn:li:jobPosting:(\d+)/', $urn, $matches) === 1) {
            return $matches[1];
        }

        if ($href !== null && preg_match('#/jobs/view/(\d+)#', $href, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function cleanUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        if (preg_match('#(https?://[^"\']+/jobs/view/\d+)#', $url, $matches) === 1) {
            return $matches[1].'/';
        }

        $withoutQuery = strtok($url, '?');

        return $withoutQuery === false ? null : $withoutQuery;
    }

    private function cleanCompanyUrl(string $url): string
    {
        $withoutQuery = strtok($url, '?');

        return $withoutQuery === false ? $url : $withoutQuery;
    }

    private function text(Crawler $node, string $selector): ?string
    {
        $found = $node->filter($selector);

        if ($found->count() === 0) {
            return null;
        }

        $text = trim($found->first()->text('', false));

        return $text === '' ? null : $text;
    }

    /**
     * @param  list<string>  $selectors
     */
    private function firstText(Crawler $node, array $selectors): ?string
    {
        foreach ($selectors as $selector) {
            $text = $this->text($node, $selector);

            if ($text !== null) {
                return $text;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $selectors
     */
    private function firstHtml(HtmlDocument $html, array $selectors): ?string
    {
        foreach ($selectors as $selector) {
            $found = $html->filter($selector);

            if ($found->count() === 0) {
                continue;
            }

            $inner = trim($found->first()->html());

            if ($inner !== '') {
                return $inner;
            }
        }

        return null;
    }

    private function attribute(Crawler $node, string $selector, string $attribute): ?string
    {
        $found = $node->filter($selector);

        if ($found->count() === 0) {
            return null;
        }

        $value = $found->first()->attr($attribute);

        return $value === null || $value === '' ? null : $value;
    }

    /**
     * @param  list<string>  $selectors
     */
    private function firstAttribute(Crawler $node, array $selectors, string $attribute): ?string
    {
        foreach ($selectors as $selector) {
            $value = $this->attribute($node, $selector, $attribute);

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (is_string($value)) {
            $value = [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        $list = [];

        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $list[] = trim($item);
            }
        }

        return $list;
    }
}
