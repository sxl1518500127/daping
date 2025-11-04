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
namespace app\controller\api;

use app\service\api\MemberServiceFacade;
use laytp\controller\Api;
use laytp\library\Random;

/**
 * Token相关
 */
class Token extends Api
{
    public $no_need_login = [];

    /*@formatter:off*/
    /**
     * @ApiTitle    (检测Token是否过期)
     * @ApiSummary  (检测Token是否过期)
     * @ApiMethod   (POST)
     * @ApiRoute    (/api.token/check)
     * @ApiHeaders  (name="token", type="string", required="true", description="用户登录后得到的Token")
     * @ApiReturnParams   (name="code", type="integer", description="接口返回码.0=常规正确码，表示常规操作成功；1=常规错误码，客户端仅需提示msg；其他返回码与具体业务相关。框架实现了的唯一其他返回码：10401，前端需要跳转至登录界面。在一个复杂的交互过程中，你可能需要自行定义其他返回码")
     * @ApiReturnParams   (name="msg", type="string", description="返回描述")
     * @ApiReturnParams   (name="time", type="integer", description="请求时间，Unix时间戳，单位秒")
     * @ApiReturnParams   (name="data", type="object", description="返回的数据对象")
     * @ApiReturnParams   (name="data.token", type="string", description="用户登录凭证，token")
     * @ApiReturnParams   (name="data.expires_in", type="integer", description="token有效时间，单位秒")
     * @ApiReturn
({
    "code": 0,
    "msg": "Token有效",
    "time": 1591167181,
    "data": {
        "token": "827fb87e-2064-45c8-839a-128e195a7411",
        "expires_in": 1789
    }
})
     */
    /*@formatter:on*/
    public function check()
    {
        $token     = MemberServiceFacade::getToken();
        $tokenInfo = \laytp\library\Token::get($token);
        $this->success('Token有效', ['token' => $tokenInfo['token'], 'expires_in' => $tokenInfo['expires_in']]);
    }

    /*@formatter:off*/
    /**
     * @ApiTitle    (刷新Token)
     * @ApiSummary  (刷新Token)
     * @ApiMethod   (POST)
     * @ApiRoute    (/api.token/refresh)
     * @ApiHeaders  (name="token", type="string", required="true", description="用户登录后得到的Token")
     * @ApiReturnParams   (name="code", type="integer", description="接口返回码.0=常规正确码，表示常规操作成功；1=常规错误码，客户端仅需提示msg；其他返回码与具体业务相关。框架实现了的唯一其他返回码：10401，前端需要跳转至登录界面。在一个复杂的交互过程中，你可能需要自行定义其他返回码")
     * @ApiReturnParams   (name="msg", type="string", description="返回描述")
     * @ApiReturnParams   (name="time", type="integer", description="请求时间，Unix时间戳，单位秒")
     * @ApiReturnParams   (name="data", type="object", description="返回的数据对象")
     * @ApiReturnParams   (name="data.token", type="string", description="用户登录凭证，token")
     * @ApiReturnParams   (name="data.expires_in", type="integer", description="token有效时间，单位秒")
     * @ApiReturn
({
    "code": 0,
    "msg": "成功刷新Token",
    "time": 1591167423,
    "data": {
        "token": "e356df60-ff03-4f15-bb66-c0e3ef37f335",
        "expires_in": 1800
    }
})
     */
    /*@formatter:on*/
    public function refresh()
    {
        //删除源Token
        $token = MemberServiceFacade::getToken();
        \laytp\library\Token::delete($token);
        //创建新Token
        $token = Random::uuid();
        \laytp\library\Token::set($token, MemberServiceFacade::getMember()->id, MemberServiceFacade::getTokenKeepTime());
        $this->success('成功刷新Token', ['token' => $token, 'expires_in' => MemberServiceFacade::getTokenKeepTime()]);
    }
}
