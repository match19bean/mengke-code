<?php

use App\Services\Serial\SerialService;

it('converts 10 to 十', function (): void {
    expect(SerialService::numberToChinese(10))->toBe('十');
});

it('converts full width digits to chinese', function (): void {
    expect(SerialService::numberToChinese('１４'))->toBe('十四');
});
