<?php

use App\Casts\EncryptedDate;
use Illuminate\Database\Eloquent\Model;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Crypt;

it('生日 cast 使用配置時區處理資料', function () {
    $previousTimezone = config('timezone');
    config(['timezone' => 'Asia/Taipei']);

    $cast = new EncryptedDate();

    $model = new class () extends Model {
        protected $table = 'users';
        protected $guarded = [];
    };

    $result = $cast->set($model, 'birthday', '2024-09-01', []);

    expect($result['birth_month'])->toBe(9)
        ->and($result['birth_day'])->toBe(1);

    $carbon = $cast->get($model, 'birthday', $result['birthday'], []);

    expect($carbon)->toBeInstanceOf(CarbonInterface::class)
        ->and($carbon->getTimezone()->getName())->toBe('Asia/Taipei')
        ->and($carbon->format('Y-m-d'))->toBe('2024-09-01')
        ->and($carbon->format('H:i:s'))->toBe('00:00:00');

    expect(Crypt::decryptString($result['birthday']))->toBe('2024-09-01');

    if ($previousTimezone === null) {
        config()->offsetUnset('timezone');
    } else {
        config(['timezone' => $previousTimezone]);
    }
});
