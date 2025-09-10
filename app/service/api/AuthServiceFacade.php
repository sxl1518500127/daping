<?php

namespace app\service\api;

use think\Facade;

/**
 * Api权限服务门面
 * @package app\api\service
 * @mixin Auth
 */
class AuthServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Auth::class;
    }
}
