<?php

namespace app\service\admin;

use think\Facade;

/**
 * 后台权限服务门面
 * @package app\service\admin
 * @mixin Auth
 */
class AuthServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Auth::class;
    }
}
