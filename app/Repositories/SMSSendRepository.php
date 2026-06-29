<?php

namespace App\Repositories;

use App\Models\SMSSend;
use Illuminate\Support\Facades\DB;

class SMSSendRepository extends Repository
{
    use RepositoryTrait;

    public function model(): string
    {
        return SMSSend::class;
    }

    public function SelectBySMSId($smsId)
    {
        return SMSSend::where('sms_id', $smsId)->first();
    }

    public function SelectByGetDeliveryStatus($date, $limit)
    {
        return SMSSend::where('get_delivery_status', 0)
            ->where('sms_id', '!=', "")
            ->where('created_at', '<', $date)
            ->take($limit)
            ->orderby('created_at', 'asc')
            ->get();
    }

    public function SelectGetDeliveryStatusCount($date)
    {
        return SMSSend::where('get_delivery_status', 0)
            ->where('sms_id', '!=', "")
            ->where('created_at', '<', $date)
            ->orderby('created_at', 'asc')
            ->get()->count();
    }

    public function SelectGetFailStatus($date, $limit)
    {
        return SMSSend::where('get_delivery_status', 1)
            ->where('sms_id', '!=', "")
            ->where('created_at', '<', $date)
            ->where('status', 9999)
            ->take($limit)
            ->orderby('created_at', 'asc')
            ->get();
    }

    public function SelectGetFailStatusCount($date)
    {
        return SMSSend::where('get_delivery_status', 1)
            ->where('sms_id', '!=', "")
            ->where('created_at', '<', $date)
            ->where('status', 9999)
            ->orderby('created_at', 'asc')
            ->get()->count();
    }

    public function MultipleUpdateStatus($statusSQL, $sendTimeSQL, $getDeliverySQL, $smsIDs): int
    {
        $table = 'sms_send';
        $sendTimeCheck = $sendTimeSQL == "" ? '' : "send_time = (case $sendTimeSQL else send_time end),";
        $updateSQL = "
            Update $table set
            status = (case $statusSQL else status end)," . $sendTimeCheck ."
            get_delivery_status = (case $getDeliverySQL else get_delivery_status end)
            where sms_id in ($smsIDs)
        ";

        return DB::update($updateSQL);
    }

    public function MultipleUpdateFailStatus($statusSQL, $getDeliverySQL, $smsIDs): int
    {
        $table = 'sms_send';
        $updateSQL = "
            Update $table set
            status = (case $statusSQL else status end),
            get_delivery_status = (case $getDeliverySQL else get_delivery_status end)
            where sms_id in ($smsIDs)
        ";

        return DB::update($updateSQL);
    }
}
