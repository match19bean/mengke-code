<?php

namespace App\Traits;

use App\Enums\PointTypeEnum;
use App\Models\Point;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * 與 Point One to Many (Polymorphic)
 *
 * @property-read int $buy_points
 * @property-read int $total_points
 */
trait HasPoints
{
    /**
     * @return MorphMany<Point, Model>
     */
    public function points(): MorphMany
    {
        /** @var MorphMany<Point, Model> $relation */
        $relation = $this->morphMany(Point::class, 'pointable');

        return $relation;
    }

    /**
     * 根據多型關聯新增點數
     *
     * @param  int $point 正點數
     * @param  PointTypeEnum  $type  點數類型
     * @param  int  $userid 點署所屬user_id
     */
    public function createPointRecord(int $point, PointTypeEnum $type, int $userid, ?string $notes = null): Point
    {
        $this->save();
        /** @var Point $pointModel */
        $pointModel = $this->points()->firstOrCreate([
            'points'     => $point,
            'type'       => $type,
            'user_id'    => $userid,
            'notes'      => $notes,
            'created_by' => auth()->user() ? auth()->id() : '1'
        ]);
        $this->unsetRelation('point');
        return $pointModel;
    }

    /**
     * 根據多型關聯刪除點數紀錄
     */
    public function removePointRecord(): void
    {
        $this->points()->delete();
        $this->unsetRelation('points');
    }

    /**
     * 判斷點數是否足夠
     */
    public function hasPoints(int $point, PointTypeEnum $type): bool
    {
        if (in_array($type, [PointTypeEnum::RETURN, PointTypeEnum::TRANSFER_TO])) {
            return $this->buy_points >= $point;
        }

        return $this->total_points >= $point;
    }
}
