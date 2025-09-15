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
namespace app\validate\api\member;

//邮箱密码登录验证器
use app\model\Member;
use laytp\library\Str;
use think\Validate;

class EmailLogin extends Validate
{
    //数组顺序就是检测的顺序，比如这里，会先检测code验证码的正确性
    protected $rule = [
        'email'    => 'require|email',
        'password' => 'require|length:6,26|checkPassword:',
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'email.require'    => '邮箱不能为空',
        'email.email'      => '邮箱格式不正确',
        'password.require' => '密码不能为空',
        'password.length'  => '密码长度需要6到26个字符',
    ];

    //自定义密码检验方法
    protected function checkPassword($password, $rule, $data)
    {
        $email        = $data['email'];
        $user         = new Member();
        $passwordHash = $user->getFieldByEmail($email, 'password');
        return (!Str::checkPassword($password, $passwordHash)) ? '账户信息错误' : true;
    }
}