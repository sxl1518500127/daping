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
 * 常用函数
 * Class CommonFun
 * @package laytp\library
 */
class CommonFun
{
    /**
     * 统一处理post数据
     * @param $post
     * @return mixed
     */
    public static function filterPostData($post)
    {
        if (!$post) {
            return [];
        }
        //处理数组
        foreach ($post as $k => $v) {
            if (is_array($v)) {
                $post[$k] = implode(',', $v);
            }
        }
        return $post;
    }
}