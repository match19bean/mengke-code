<?php

use App\Models\Company;
use App\Services\Analytics\Ga4ReaderInsightService;
use Illuminate\Support\Carbon;

use function Pest\Laravel\mock;

it('syncs ga4 reader insights for a specified date', function (): void {
    Carbon::setTestNow('2025-01-15 12:00:00');

    $company = Company::factory()->create([
        'ga_property_id' => '123456',
    ]);

    mock(Ga4ReaderInsightService::class, function ($mock): void {
        $mock->shouldReceive('syncCompany')
            ->atLeast()->once()
            ->andReturn(0);
    });

    $this->artisan('app:sync-ga4-reader-insights --date=2025-01-05')
        ->assertExitCode(0);

    Carbon::setTestNow();
});

it('returns failure when company sync throws exception', function (): void {
    $company = Company::factory()->create([
        'ga_property_id' => '123456',
    ]);

    mock(Ga4ReaderInsightService::class, function ($mock): void {
        $mock->shouldReceive('syncCompany')
            ->once()
            ->andThrow(new \RuntimeException('ga4 request failed'));
    });

    $this->artisan("app:sync-ga4-reader-insights --company={$company->id} --date=2025-01-05")
        ->assertExitCode(1);
});

it('skips companies with blank ga property id', function (): void {
    Company::query()->update([
        'ga_property_id' => null,
    ]);

    $validCompany = Company::factory()->create([
        'ga_property_id' => '123456',
    ]);

    Company::factory()->create([
        'ga_property_id' => '   ',
    ]);

    mock(Ga4ReaderInsightService::class, function ($mock) use ($validCompany): void {
        $mock->shouldReceive('syncCompany')
            ->once()
            ->withArgs(fn (Company $company): bool => (int) $company->id === (int) $validCompany->id)
            ->andReturn(0);
    });

    $this->artisan('app:sync-ga4-reader-insights --date=2025-01-05')
        ->assertExitCode(0);
});
