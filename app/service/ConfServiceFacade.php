<?php

namespace app\service;

use think\Facade;

/**
 * 系统配置服务门面
 * @package app\service
 * @mixin Conf
 */
class ConfServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Conf::class;
    }
}
