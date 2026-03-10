<?php

use App\Models\Company;
use App\Services\Analytics\Ga4ReaderInsightService;
use Carbon\CarbonImmutable;

it('normalizes yearMonth values to month start dates', function (): void {
    $service = new Ga4ReaderInsightService();
    $method = new ReflectionMethod($service, 'normalizeDate');
    $method->setAccessible(true);

    $date = $method->invoke($service, '202501');

    expect($date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($date->toDateString())->toBe('2025-01-01');
});

it('truncates overlong page path to fit database column', function (): void {
    $service = new Ga4ReaderInsightService();
    $method = new ReflectionMethod($service, 'normalizePagePath');
    $method->setAccessible(true);

    $longPath = '/book/'.str_repeat('a', 400);
    $path = $method->invoke($service, $longPath);

    expect($path)->toBeString()
        ->and(mb_strlen($path))->toBe(255);
});

it('returns zero for blank ga property id', function (): void {
    $service = new Ga4ReaderInsightService();
    $company = new Company([
        'ga_property_id' => '   ',
    ]);

    $count = $service->syncCompany(
        company: $company,
        startDate: CarbonImmutable::parse('2025-01-01'),
        endDate: CarbonImmutable::parse('2025-01-01')
    );

    expect($count)->toBe(0);
});
