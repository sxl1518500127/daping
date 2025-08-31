<?php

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