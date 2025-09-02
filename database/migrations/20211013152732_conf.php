<?php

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