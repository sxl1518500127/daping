<?php
declare (strict_types=1);

namespace app\listener;

use app\model\admin\action\AdminActionLog;
use app\model\api\ApiLog;
use laytp\library\Random;

class RecordLog
{
    /**
     * 事件监听处理
     *
     * @return mixed
     */
    public function handle($data)
    {
        try{
            $requestId = $data['request_id'] ?? Random::uuid();
            //记录Api请求日志
            if (str_starts_with(request()->pathinfo(), 'api.')) {
                ApiLog::create([
                    'request_id'     => $requestId,
                    'rule'           => request()->url(),
                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
                    'ip'             => request()->ip(),
                    'status_code'    => 200,
                    'response_body'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'create_time'    => date('Y-m-d H:i:s'),
                ]);
            }

            //记录adminapi请求日志
            if (str_starts_with(request()->pathinfo(), 'admin.')) {
                AdminActionLog::create([
                    'request_id'     => $requestId,
                    'rule'           => request()->url(),
                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
                    'ip'             => request()->ip(),
                    'status_code'    => 200,
                    'response_body'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'create_time'    => date('Y-m-d H:i:s'),
                ]);
            }
            return true;
        }catch (\Throwable $e){
            return true;
        }
    }
}
