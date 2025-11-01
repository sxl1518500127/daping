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

//邮箱密码注册验证器
use app\model\Member;
use think\Validate;

class EmailReg extends Validate
{
    //数组顺序就是检测的顺序，比如这里，会先检测code验证码的正确性
    protected $rule = [
        'email_addr'      => 'require|email|checkEmail:',
        'password'   => 'require|length:6,26|confirm:repassword',
        'repassword' => 'require|length:6,26',
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'email_addr.require'      => '邮箱不能为空',
        'email_addr.email'        => '邮箱格式不正确',
        'password.require'   => '密码不能为空',
        'password.length'    => '密码长度需要6到26个字符',
        'password.confirm'   => '两次密码输入不相同',
        'repassword.require' => '重复密码不能为空',
        'repassword.length'  => '重复密码长度需要6到26个字符',
    ];

    protected function checkEmail($email, $rule, $data){
        $exist = Member::getFieldByEmail($email,'id');
        if($exist){
            return '邮箱已存在';
        }
        return true;
    }
}