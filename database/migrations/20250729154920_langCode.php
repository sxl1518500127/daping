<?php

use think\facade\Config;
use think\migration\Migrator;

class LangCode extends Migrator
{
    public function change()
    {
        $table = $this->table('lang_code', [
            'engine' => 'InnoDB',
            'comment' => '语言详情',
            'collation' => 'utf8mb4_general_ci'
        ]);

        //删除表
        if ($table->exists()) {
            $dbPrefix = Config::get('database.connections.' . Config::get('database.default') . '.prefix');
            $tableName = $table->getName();
            \think\facade\Db::execute('drop table if exists ' . $dbPrefix . $tableName);
//            $table->drop(); // 为什么不用这个方法来删除表，因为在我使用thinkphp6(thinkphp8就没去测有没有这个方法了，直接沿用)时，think-migrate的composer包并没有对这个方法进行具体实现，所以不能删除表
        }

        $table
            ->addColumn('type_id', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '所属语言'])
			->addColumn('key_code', 'text', ['null' => 1, 'comment' => '语言标识'])
			->addColumn('remarks', 'text', ['null' => 1, 'comment' => '备注说明'])
			->addColumn('explain', 'text', ['null' => 1, 'comment' => '翻译结果'])
			->addColumn('is_admin', 'boolean', ['limit' => 4, 'null' => 1, 'default' => '1','comment' => '后台/前台.1=后台,2=前台,默认:1'])
			->addColumn('create_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '创建时间'])
			->addColumn('update_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '更新时间'])
			->addColumn('delete_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '删除时间'])
        ;

        // 添加索引
        $table->addIndex(['type_id','app_tag']);

        $table->create();
    }
}