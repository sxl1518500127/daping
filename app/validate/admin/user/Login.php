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
namespace app\validate\admin\user;

use app\model\admin\AdminUser;
use app\service\ConfServiceFacade;
use laytp\library\Str;
use think\Validate;

class Login extends Validate
{
    //数组顺序就是检测的顺序，比如这里，会先检测code验证码的正确性
    protected $rule = [
        'verify_code' => 'checkVerifyCode:',
        'username'    => 'require',
        'password'    => 'require|checkPassword:',
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'username.require' => '用户名不能为空',
        'password.require' => '密码不能为空',
    ];

    //自定义验证码检验方法
    protected function checkVerifyCode($verifyCode)
    {
        if(ConfServiceFacade::get("system.basic.loginNeedCaptcha") == 1){
            if (!captcha_check($verifyCode)) {
                return '验证码错误';
            } else {
                return true;
            }
        }
        return true;
    }

    //自定义密码检验方法
    protected function checkPassword($password, $rule, $data)
    {
        $username = $data['username'];
        $user     = AdminUser::where('username', '=', $username)->find();
        if (!$user) {
            return '用户名或密码错误';
        }

        $passwordHash = $user->password;
        if (!Str::checkPassword($password, $passwordHash)) {
            return '用户名或密码错误';
        }

        $status = $user->status;
        if ($status == 2) {
            return '用户已被禁用，请联系管理员';
        }

        return true;
    }
}