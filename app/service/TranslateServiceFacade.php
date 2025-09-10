<?php

namespace app\service;

use think\Facade;

/**
 * 机器翻译服务门面
 * @package app\service
 * @mixin Translate
 */
class TranslateServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Translate::class;
    }
}
