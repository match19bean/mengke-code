<?php

use App\Enums\PointTypeEnum;
use App\Exceptions\Point\InsufficientPointsException;
use App\Exceptions\Point\UnsupportedPointTypeException;
use App\Models\Point;
use App\Models\SerialChapter;
use App\Models\User;
use App\Services\Points\PointService;

beforeEach(function () {
    auth()->login(User::factory()->create());
    Cache::flush();
});

it('購入時會建立點數記錄並增加對應欄位', function () {
    $user = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);

    $service = new PointService($user, $user);
    $result = $service->add(100, PointTypeEnum::BUY, '購買測試');

    expect($result['buy_points'])->toBe(100)
        ->and($user->refresh()->buy_points)->toBe(100)
        ->and(Point::query()->count())->toBe(1);
});

it('贈點時會增加禮物點數與記錄', function () {
    $user = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);

    $service = new PointService($user, $user);
    $result = $service->gift(80, PointTypeEnum::GIFT, '活動贈點');

    expect($result['gift_points'])->toBe(80)
        ->and($user->refresh()->gift_points)->toBe(80)
        ->and(Point::query()->count())->toBe(1);
});

it('購入時若傳入不支援類型會拋例外', function () {
    $user = User::factory()->create();
    $service = new PointService($user, $user);

    expect(fn () => $service->add(50, PointTypeEnum::REDEEM))
        ->toThrow(UnsupportedPointTypeException::class);
});

it('贈點若類型錯誤會拋例外', function () {
    $user = User::factory()->create();
    $service = new PointService($user, $user);

    expect(fn () => $service->gift(10, PointTypeEnum::BUY))
        ->toThrow(UnsupportedPointTypeException::class);
});

it('扣點時不足會拋例外', function () {
    $user = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);

    $service = new PointService($user, $user);

    $try = fn () => $service->deduct(50, PointTypeEnum::REDEEM);

    expect($try)->toThrow(InsufficientPointsException::class);
});

it('扣點時禮物點足夠僅扣禮物點', function () {
    $user = User::factory()->create(['buy_points' => 40, 'gift_points' => 60]);

    $service = new PointService($user, $user);
    $result = $service->deduct(50, PointTypeEnum::REDEEM, '訂閱兌換');

    expect($result['gift_points'])->toBe(10)
        ->and($result['buy_points'])->toBe(40)
        ->and($user->refresh()->gift_points)->toBe(10)
        ->and(Point::query()->count())->toBe(1);
});

it('扣點時禮物點不足會改扣買點', function () {
    $user = User::factory()->create(['buy_points' => 100, 'gift_points' => 20]);

    $service = new PointService($user, $user);
    $result = $service->deduct(50, PointTypeEnum::REDEEM);

    expect($result['gift_points'])->toBe(0)
        ->and($result['buy_points'])->toBe(70)
        ->and($user->refresh()->only(['gift_points', 'buy_points']))
            ->toMatchArray(['gift_points' => 0, 'buy_points' => 70]);
});

it('扣點使用不支援類型會拋例外', function () {
    $user = User::factory()->create(['buy_points' => 200, 'gift_points' => 0]);
    $service = new PointService($user, $user);

    expect(fn () => $service->deduct(10, PointTypeEnum::BUY))
        ->toThrow(UnsupportedPointTypeException::class);
});

it('扣點-退貨會扣買點並回傳紀錄ID', function () {
    $user = User::factory()->create(['buy_points' => 90, 'gift_points' => 20]);

    $service = new PointService($user, $user);
    $result = $service->deduct(40, PointTypeEnum::RETURN);

    expect($result['buy_points'])->toBe(50)
        ->and($result)->toHaveKey('point_record_id')
        ->and(Point::query()->count())->toBe(1);
});

it('點數必須大於零', function () {
    $user = User::factory()->create();
    $service = new PointService($user, $user);

    expect(fn () => $service->add(0, PointTypeEnum::BUY))->toThrow(InvalidArgumentException::class);
    expect(fn () => $service->deduct(-1, PointTypeEnum::REDEEM))->toThrow(InvalidArgumentException::class);
});

it('退貨點數不足會拋例外', function () {
    $user = User::factory()->create(['buy_points' => 10]);
    $service = new PointService($user, $user);

    expect(fn () => $service->return(20, PointTypeEnum::RETURN))
        ->toThrow(InsufficientPointsException::class);
});

it('退貨時會扣除買點並建立記錄', function () {
    $user = User::factory()->create(['buy_points' => 120, 'gift_points' => 30]);

    $service = new PointService($user, $user);
    $result = $service->return(20, PointTypeEnum::RETURN, '退貨補點');

    expect($result['buy_points'])->toBe(100)
        ->and($user->refresh()->buy_points)->toBe(100)
        ->and(Point::query()->count())->toBe(1);
});

it('退貨若類型錯誤會拋例外', function () {
    $user = User::factory()->create(['buy_points' => 120]);
    $service = new PointService($user, $user);

    expect(fn () => $service->return(20, PointTypeEnum::REDEEM))
        ->toThrow(UnsupportedPointTypeException::class);
});

it('轉移點數會從來源轉贈給目標', function () {
    $sender = User::factory()->create(['buy_points' => 200]);
    $recipient = User::factory()->create(['gift_points' => 0]);

    $service = new PointService($sender, $recipient);
    $result = $service->transfer(50, PointTypeEnum::TRANSFER_TO);

    expect($result['gift_points'])->toBe(50)
        ->and($recipient->refresh()->gift_points)->toBe(50)
        ->and($sender->refresh()->buy_points)->toBe(150)
        ->and(Point::query()->count())->toBe(2);
});

it('轉移點數來源不足會拋例外', function () {
    $sender = User::factory()->create(['buy_points' => 20]);
    $recipient = User::factory()->create(['gift_points' => 0]);

    $service = new PointService($sender, $recipient);

    expect(fn () => $service->transfer(50, PointTypeEnum::TRANSFER_TO))
        ->toThrow(InsufficientPointsException::class);
});

it('轉移使用錯誤類型會拋例外', function () {
    $sender = User::factory()->create(['buy_points' => 100]);
    $recipient = User::factory()->create();
    $service = new PointService($sender, $recipient);

    expect(fn () => $service->transfer(10, PointTypeEnum::REDEEM))
        ->toThrow(UnsupportedPointTypeException::class);
});

it('轉移點數必須大於零', function () {
    $sender = User::factory()->create(['buy_points' => 100]);
    $recipient = User::factory()->create();
    $service = new PointService($sender, $recipient);

    expect(fn () => $service->transfer(0, PointTypeEnum::TRANSFER_TO))
        ->toThrow(InvalidArgumentException::class);
});

it('非會員執行轉贈會被阻擋', function () {
    $pointable = SerialChapter::factory()->create();
    $recipient = User::factory()->create(['gift_points' => 0]);

    $service = new PointService($pointable, $recipient);

    expect(fn () => $service->transfer(10, PointTypeEnum::TRANSFER_TO))
        ->toThrow(UnsupportedPointTypeException::class, '僅能由會員執行點數轉贈。');
});

it('重新計算點數會依紀錄更新餘額', function () {
    $user = User::factory()->create(['buy_points' => 0, 'gift_points' => 0]);

    $user->points()->create([
        'points'     => 200,
        'type'       => PointTypeEnum::BUY,
        'user_id'    => $user->id,
        'notes'      => '買點',
        'created_by' => $user->id,
    ]);

    $user->points()->create([
        'points'     => 50,
        'type'       => PointTypeEnum::REDEEM,
        'user_id'    => $user->id,
        'notes'      => '兌換',
        'created_by' => $user->id,
    ]);

    $user->points()->create([
        'points'     => 20,
        'type'       => PointTypeEnum::TRANSFER_FROM,
        'user_id'    => $user->id,
        'notes'      => '轉出',
        'created_by' => $user->id,
    ]);

    $user->points()->create([
        'points'     => 30,
        'type'       => PointTypeEnum::GIFT,
        'user_id'    => $user->id,
        'notes'      => '贈點',
        'created_by' => $user->id,
    ]);

    $user->points()->create([
        'points'     => 10,
        'type'       => PointTypeEnum::TRANSFER_TO,
        'user_id'    => $user->id,
        'notes'      => '轉入',
        'created_by' => $user->id,
    ]);

    $service = new PointService($user, $user);
    $service->recalculateUserPoints();

    expect($user->refresh()->only(['buy_points', 'gift_points']))
        ->toMatchArray(['buy_points' => 130, 'gift_points' => 40]);
});
