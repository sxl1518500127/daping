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

class Conf extends Migrator
{
    public function change()
    {
        $table = $this->table('conf', [
            'engine'    => 'InnoDB',
            'comment'   => '系统配置',
            'collation' => 'utf8mb4_bin',
        ]);

        //删除表
        if ($table->exists()) {
            $table->drop();
        }

        $table
            ->addColumn('module', 'string', ['limit' => 255, 'default' => '', 'comment' => '模块'])
            ->addColumn('group', 'string', ['limit' => 255, 'default' => '', 'comment' => '配置分组'])
            ->addColumn('key', 'string', ['limit' => 255, 'default' => '', 'comment' => '配置key'])
            ->addColumn('value', 'text', ['comment' => '配置值'])
            ->addColumn('form_type', 'string', ['limit' => 255, 'default' => '', 'comment' => '配置表单元素'])
        ;

        $data = [
            '1' => [
                'module'    => 'system',
                'group'     => 'system.upload',
                'key'       => 'defaultType',
                'value'     => 'local',
                'form_type' => 'xmSelect',
            ],
            '2' => [
                'module'    => 'system',
                'group'     => 'system.upload',
                'key'       => 'size',
                'value'     => '200MB',
                'form_type' => 'input',
            ],
            '3' => [
                'module'    => 'system',
                'group'     => 'system.upload',
                'key'       => 'mime',
                'value'     => 'png,jpg,gif,jpeg,doc,xls,xlsx,cvs,pdf,docx,mp4,mp3,zip,zipx,rarrarx,7z,7zx,txt,md,ppt,pptx,svg,psd,ai,eps,ps,ttf,woff,woff2,eot,ico,webp,apk,apkx,dmg,jar,apkx,ipa,deb,rpm,,tar,gz,bz2,tgz',
                'form_type' => 'input',
            ],
        ];

        $table->setData($data)->create();
    }
}