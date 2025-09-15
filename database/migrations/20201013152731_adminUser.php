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

class AdminUser extends Migrator
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * http://docs.phinx.org/en/latest/migrations.html#the-abstractmigration-class
     *
     * The following commands can be used in this method and Phinx will
     * automatically reverse them when rolling back:
     *
     *    createTable
     *    renameTable
     *    addColumn
     *    renameColumn
     *    addIndex
     *    addForeignKey
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change()
    {
        $table = $this->table('admin_user', [
            'engine'    => 'InnoDB',
            'comment'   => '后台管理员',
            'collation' => 'utf8mb4_bin',
        ]);

        if ($table->exists()) {
            $table->drop();
        }

        $table
            ->addColumn('username', 'string', ['length' => 100, 'default' => '', 'comment' => '用户名'])
            ->addColumn('nickname', 'string', ['length' => 100, 'default' => '', 'comment' => '昵称'])
            ->addColumn('password', 'string', ['length' => 100, 'default' => '', 'comment' => '密码'])
            ->addColumn('avatar', 'string', ['length' => 100, 'default' => '', 'comment' => '头像'])
            ->addColumn('is_super_manager', 'boolean', ['length' => 4, 'default' => 2, 'comment' => '是否超管.2=否,1=是'])
            ->addColumn('status', 'boolean', ['length' => 4, 'default' => 1, 'comment' => '状态.2.禁用,1.正常'])
            ->addColumn('login_time', 'datetime', ['null' => 1, 'comment' => '登录时间'])
            ->addColumn('login_ip', 'string', ['length' => 255, 'default' => '', 'comment' => '登录IP'])
            ->addColumn('create_time', 'datetime', ['null' => 1, 'comment' => '创建时间'])
            ->addColumn('update_time', 'datetime', ['null' => 1, 'comment' => '更新时间'])
            ->addColumn('delete_time', 'datetime', ['null' => 1, 'comment' => '删除时间']);

        $data = [
            'username'         => 'admin',
            'nickname'         => '超级管理员',
            'password'         => \laytp\library\Str::createPassword('123456'),
            'is_super_manager' => 1,
            'create_time'      => date('Y-m-d H:i:s'),
            'update_time'      => date('Y-m-d H:i:s'),
        ];

        $table->insert($data)->create();
    }
}