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
namespace app\validate\admin\member;

use think\Validate;

class Edit extends Validate
{
    //数组顺序就是检测的顺序
    protected $rule = [
        'password' => 'confirm:re_password|min:6|max:26',
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'password.confirm' => '两次密码输入不相同',
		'password.min' => '密码长度不能低于6个字符',
		'password.max' => '密码长度不能高于26个字符',
    ];
}