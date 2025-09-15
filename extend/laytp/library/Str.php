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
namespace laytp\library;

/**
 * 字符串处理
 */
class Str
{
    /**
     * 下划线转驼峰
     * @param $str
     * @return string|string[]|null
     */
    public static function underlineToCamel($str)
    {
        $str = preg_replace_callback('/([-_]+([a-z]{1}))/i', function ($matches) {
            return strtoupper($matches[2]);
        }, $str);
        return $str;
    }

    // 生成密码
    public static function createPassword($password)
    {
        return password_hash(md5($password), PASSWORD_DEFAULT);
    }

    // 检验密码
    public static function checkPassword($password, $passwordHash)
    {
        return password_verify(md5($password), $passwordHash);
    }
}