<?php

namespace app\service\admin;

use think\Facade;

/**
 * 插件市场服务门面
 * @package app\service\admin
 * @mixin Plugins
 */
class PluginsServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Plugins::class;
    }
}
