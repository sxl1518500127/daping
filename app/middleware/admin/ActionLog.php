<?php
/**
 * LayTp - 基于 ThinkPHP + LayUI 的极速后台开发框架
 * ============================================================================
 * 开源协议: Apache License 2.0（仅限非商业用途免费使用）
 * 商用授权: 如需用于商业项目，请到官方网站购买商业授权
 * 官方网站: https://www.laytp.com
 * 仓库地址: https://gitee.com/junstar/laytp
 * 技术支持: 523723269@qq.com
 * 作   者: JunStar
 * ----------------------------------------------------------------------------
 * © 2025 LayTp 开发团队。保留所有权利。
 * 未经商业授权，禁止将本框架用于盈利性项目、SaaS 平台或商业产品分发。
 * ============================================================================
 */
/**
 * 后台操作日志中间件
 */
namespace app\middleware\admin;

use app\model\admin\action\AdminActionLog;
use laytp\BaseMiddleware;
use app\model\admin\AdminMenu;
use app\service\admin\UserServiceFacade;
use think\Request;

class ActionLog extends BaseMiddleware
{
    /**
     * 执行中间件
     * @param Request $request
     * @param \Closure $next
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function handle(Request $request, \Closure $next)
    {
        $initUser = UserServiceFacade::init($request->header('laytp-admin-token', $request->cookie('laytpAdminToken')));
        if (!$initUser || $request->isGet()) return $next($request);

        $requestBody = $request->post();
        //日志不记录密码
        if (isset($requestBody['password'])) {
            $requestBody['password'] = '******';
        }

        $rule  = $request->url();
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
            'admin_id'       => UserServiceFacade::getUser()->id,
            'rule'           => $request->url(),
            'menu'           => $menu,
            'request_body'   => json_encode($requestBody, JSON_UNESCAPED_UNICODE),
            'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
            'ip'             => request()->ip(),
            'create_time'    => date('Y-m-d H:i:s'),
        ]);

        return $next($request);
    }
}