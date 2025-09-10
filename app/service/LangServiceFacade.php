<?php

namespace app\service;

use think\Facade;

/**
 * 多语言服务门面
 * @package app\service
 * @mixin Lang
 */
class LangServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Lang::class;
    }
}
