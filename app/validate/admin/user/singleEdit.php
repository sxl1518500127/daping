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
use think\Validate;

class singleEdit extends Validate
{
    //数组顺序就是检测的顺序
    protected $rule = [
        'id'               => 'require',
        'nickname'         => 'require|length:2,30',
        'old_password'     => 'length:6,30|checkOldPassword:',
        'password'         => 'length:6,30|confirm:re_password',
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'id.require'            => 'ID不能为空',
        'nickname.require'      => '昵称不能为空',
        'nickname.length'       => '昵称长度2-30',
        'old_password.length'   => '旧密码长度6-30',
        'password.length'       => '新密码长度6-30',
        'password.confirm'      => '两次新密码输入不相同',
    ];

    //验证旧密码是否正确
    protected function checkOldPassword($oldPassword, $rule, $data){
        $passwordHash = AdminUser::getFieldById($data['id'], 'password');
        if(!password_verify(md5($oldPassword), $passwordHash)){
            return '旧密码错误';
        }
        return true;
    }
}