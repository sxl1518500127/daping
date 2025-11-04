<?php
declare (strict_types=1);

namespace app\listener;

use app\model\admin\action\AdminActionLog;
use app\model\admin\AdminMenu;
use app\model\api\ApiLog;
use app\service\admin\UserServiceFacade;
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
                    'status_code'    => $data['code'],
                    'response_body'  => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'create_time'    => date('Y-m-d H:i:s'),
                ]);
            }

            //记录adminapi请求日志
            if (str_starts_with(request()->pathinfo(), 'admin.')) {

                $rule  = request()->url();
                $menu  = '';
                $menus = AdminMenu::where('rule', '=', $rule)->order('pid', 'asc')->select()->toArray();
                if ($menus) {
                    for ($i = 1; $i <= 4; $i++) {
                        if ($menus[0]['pid']) {
                            $tempMenu = AdminMenu::where('id', '=', $menus[0]['pid'])->find();
                            if ($tempMenu) {
                                $tempMenu = $tempMenu->toArray();
                                array_unshift($menus, $tempMenu);
                            }
                        } else {
                            break;
                        }
                    }
                    $menuName = [];
                    foreach ($menus as $v) {
                        $menuName[] = $v['name'];
                    }
                    $menu = implode(' - ', $menuName);
                }

                AdminActionLog::create([
                    'request_id'     => Random::uuid(),
                    'admin_id'       => UserServiceFacade::getUser()->id,
                    'rule'           => request()->url(),
                    'menu'           => $menu,
                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
                    'ip'             => request()->ip(),
                    'status_code'    => $data['code'],
                    'create_time'    => date('Y-m-d H:i:s'),
                ]);
            }
            return true;
        }catch (\Throwable $e){
            return true;
        }
    }
}
