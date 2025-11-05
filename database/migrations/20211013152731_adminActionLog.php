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
use think\migration\Migrator;

class AdminActionLog extends Migrator
{
    public function change()
    {
        $table = $this->table('admin_action_log', [
            'engine'    => 'InnoDB',
            'comment'   => '后台操作日志管理',
            'collation' => 'utf8mb4_bin',
        ]);

        //删除表
        if ($table->exists()) {
            $table->drop();
        }

        $table
            ->addColumn('request_id', 'string', ['limit' => 255, 'default' => '', 'comment' => '唯一请求ID'])
            ->addColumn('admin_id', 'integer', ['limit' => 11, 'default' => '0', 'comment' => '登录者'])
            ->addColumn('rule', 'string', ['limit' => 255, 'default' => '', 'comment' => '路由规则'])
            ->addColumn('menu', 'string', ['limit' => 255, 'default' => '', 'comment' => '操作菜单'])
            ->addColumn('request_body', 'text', ['limit' => '4294967295','comment' => 'body参数'])
            ->addColumn('request_header', 'text', ['limit' => '4294967295','comment' => 'header参数'])
            ->addColumn('response_body', 'text', ['limit' => '4294967295','comment' => '返回内容'])
            ->addColumn('ip', 'string', ['limit' => 255, 'default' => '', 'comment' => 'ip'])
            ->addColumn('create_time', 'datetime', ['null' => 1, 'comment' => '创建时间'])
        ;

        $table->create();
    }
}