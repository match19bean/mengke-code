<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

use Mockery\Generator\CachingGenerator;
use Mockery\Generator\MockConfiguration;
use Mockery\Generator\StringManipulation\Pass\Pass;
use Mockery\Generator\StringManipulationGenerator;

$generator = StringManipulationGenerator::withDefaultPasses();
$generator->addPass(new class () implements Pass {
    public function apply($code, MockConfiguration $config)
    {
        $classes = [
            'MockInterface',
            'LegacyMockInterface',
            'Container',
            'ExpectationInterface',
            'Expectation',
            'HigherOrderMessage',
            'ExpectationDirector',
            'ExpectsHigherOrderMessage',
            'VerificationExpectation',
            'VerificationDirector',
            'ReceivedMethodCalls',
            'MethodCall',
            'Reflector',
        ];

        foreach ($classes as $class) {
            $code = preg_replace(
                '/(?<!\\\\)(?<![A-Za-z0-9_])' . $class . '(?![A-Za-z0-9_])/',
                '\\\\Mockery\\\\' . $class,
                $code
            );
        }

        return $code;
    }
});
Mockery::setGenerator(new CachingGenerator($generator));
Mockery::resetContainer();

if (! class_exists('AddGeoColumnsToVisitsTable')) {
    class AddGeoColumnsToVisitsTable
    {
    }
}

// Feature / Browser / Integration 維持 RefreshDatabase。
// Unit 僅針對真正需要資料庫的測試檔啟用，以降低不必要的 migration + seeding 成本。
$databaseUnitTests = [
    'Unit/CleanupEmptyDraftPostsTest.php',
    'Unit/CourseServiceTest.php',
    'Unit/EBookChunkEnsureTest.php',
    'Unit/EBookChunkPackagingTest.php',
    'Unit/EBookServiceTest.php',
    'Unit/EBookTocFallbackTest.php',
    'Unit/ECPayInvoiceServiceTest.php',
    'Unit/EbookServiceChunkFilesTest.php',
    'Unit/Epub/EbookRecordServiceTest.php',
    'Unit/Epub/ReaderPageDataServiceTest.php',
    'Unit/FileStatusColumnTest.php',
    'Unit/Jobs/OrderInvoiceJobsTest.php',
    'Unit/Models/UserTest.php',
    'Unit/NewsFirstVideoUrlTest.php',
    'Unit/OrderInvoiceServiceTest.php',
    'Unit/PointServiceTest.php',
    'Unit/ProductAccessorsTest.php',
    'Unit/ProductCategoryServiceTest.php',
    'Unit/ProductVideoLinksTest.php',
];

pest()->extend(Tests\TestCase::class)
    ->in('Unit');

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature', 'Browser', 'Integration');

uses(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in(...$databaseUnitTests);

pest()->extend(Tests\Support\LightDatabaseTestCase::class)
    ->in('Light');
/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
