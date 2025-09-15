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
namespace laytp\controller;

use app\middleware\api\Auth;
use app\middleware\api\CheckSign;
use app\service\api\AuthServiceFacade;
use app\service\api\CheckSignServiceFacade;
use laytp\BaseController;
use laytp\traits\JsonReturn;

/**
 * Api应用控制器基类
 * @package laytp\controller
 */
class Api extends BaseController
{
    use JsonReturn;

    /**
     * 无需登录的方法,同时也就不需要鉴权了
     * @var array
     */
    protected $noNeedLogin = [];

    /**
     * 无需验证签名的方法
     * @var array
     */
    protected $noNeedCheckSign = [];

    /**
     * 中间件
     * @var array
     */
    protected $middleware = [
        Auth::class,
        CheckSign::class,
    ];

    protected function initialize()
    {
        //将无需登录的方法名数组设置到权限服务中，以方便中间件获取
        AuthServiceFacade::setNoNeedLogin($this->noNeedLogin);
        //将无需验证签名的方法名数组设置到Api验证签名服务中，以方便中间件获取
        CheckSignServiceFacade::setNoNeedCheckSign($this->noNeedCheckSign);
        $this->_initialize();
    }

    // 初始化
    protected function _initialize()
    {
    }
}