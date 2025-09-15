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
use think\facade\Config;
use think\migration\Migrator;

class LangCode extends Migrator
{
    public function change()
    {
        $table = $this->table('lang_code', [
            'engine' => 'InnoDB',
            'comment' => '语言详情',
            'collation' => 'utf8mb4_bin'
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
			->addColumn('app_tag', 'boolean', ['limit' => 4, 'null' => 1, 'default' => '1','comment' => '后台/前台.1=后台界面,2=接口(包括前台和后台),3=前台界面,默认:1'])
			->addColumn('create_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '创建时间'])
			->addColumn('update_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '更新时间'])
			->addColumn('delete_time', 'integer', ['limit' => 11, 'null' => 1, 'default' => '0','comment' => '删除时间'])
        ;

        // 添加索引
        $table->addIndex(['type_id','app_tag']);

        $table->create();
    }
}