<?php

namespace App\Traits;

use App\Services\ToolService;
use Illuminate\Database\Eloquent\Model;
use Shetabit\Visitor\Traits\Visitable;

trait VisitsWithRealIp
{
    use Visitable {
        createVisitLog as private baseCreateVisitLog;
    }

    /**
     * 使用 ToolService 取得真實 IP 後再記錄訪問。
     */
    public function createVisitLog(?Model $visitor): mixed
    {
        $request = request();
        $realIp = ToolService::getRealIpAddr($request);

        if ($realIp !== '') {
            $request->server->set('REMOTE_ADDR', $realIp);
            $request->headers->set('x-real-ip', $realIp, true);
        }

        return $this->baseCreateVisitLog($visitor);
    }
}
