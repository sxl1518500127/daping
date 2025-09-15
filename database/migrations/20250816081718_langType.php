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

class LangType extends Migrator
{
    public function change()
    {
        $table = $this->table('lang_type', [
            'engine' => 'InnoDB',
            'comment' => '语言类型',
            'collation' => 'utf8mb4_bin'
        ]);

        //删除表
        if ($table->exists()) {
            $dbPrefix = Config::get('database.connections.' . Config::get('database.default') . '.prefix');
            $tableName = $table->getName();
            \think\facade\Db::execute('drop table if exists ' . $dbPrefix . $tableName);
//            $table->drop(); // 为什么不用这个方法来删除表，因为在我使用thinkphp6时，think-migrate的composer包并没有对这个方法进行具体实现，所以不能删除表
        }

        $table
            ->addColumn('create_time', 'integer', ['limit' => 11, 'null' => 0, 'default' => '0', 'comment' => '创建时间'])
			->addColumn('delete_time', 'integer', ['limit' => 11, 'null' => 0, 'default' => '0', 'comment' => '删除时间'])
			->addColumn('file_name', 'string', ['limit' => 20, 'null' => 1, 'default' => '', 'comment' => '配置文件名称'])
			->addColumn('is_default', 'boolean', ['limit' => 1, 'null' => 0, 'default' => '2', 'comment' => '是否默认语言。1默认，2非默认，默认2'])
			->addColumn('name', 'string', ['limit' => 50, 'null' => 0, 'default' => '', 'comment' => '语言名称'])
			->addColumn('status', 'boolean', ['limit' => 1, 'null' => 0, 'default' => '2', 'comment' => '启用状态。1启用，2禁用，默认2'])
			->addColumn('update_time', 'integer', ['limit' => 11, 'null' => 0, 'default' => '0', 'comment' => '更新时间'])
            ->addIndex(['id'], ['name' => 'id'])
        ;

        $data = [
            [
    			'id' => '1',
				'name' => '中文',
				'file_name' => 'zh-CN',
				'status' => '1',
				'is_default' => '1',
				'create_time' => '1753767331',
				'update_time' => '1755220252',
				'delete_time' => '0',
            ],
			[
    			'id' => '2',
				'name' => 'English',
				'file_name' => 'en-US',
				'status' => '1',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1753767331',
				'delete_time' => '0',
            ],
			[
    			'id' => '3',
				'name' => '繁體中文',
				'file_name' => 'zh-Hant',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755216882',
				'delete_time' => '0',
            ],
			[
    			'id' => '4',
				'name' => 'Français',
				'file_name' => 'fr-FR',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1753767331',
				'delete_time' => '0',
            ],
			[
    			'id' => '5',
				'name' => 'Italiano',
				'file_name' => 'it-IT',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755217079',
				'delete_time' => '0',
            ],
			[
    			'id' => '6',
				'name' => '日本語',
				'file_name' => 'ja-JP',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755219789',
				'delete_time' => '0',
            ],
			[
    			'id' => '7',
				'name' => '한국어',
				'file_name' => 'ko-KR',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755219983',
				'delete_time' => '0',
            ],
			[
    			'id' => '8',
				'name' => 'Монгол',
				'file_name' => 'mn-MN',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755219983',
				'delete_time' => '0',
            ],
			[
    			'id' => '9',
				'name' => 'ภาษาไทย',
				'file_name' => 'th-TH',
				'status' => '2',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755219995',
				'delete_time' => '0',
            ],
			[
    			'id' => '10',
				'name' => 'ViệtName',
				'file_name' => 'vi-VN',
				'status' => '1',
				'is_default' => '2',
				'create_time' => '1753767331',
				'update_time' => '1755219983',
				'delete_time' => '0',
            ],
        ];

        $table->setData($data)->create();
    }
}