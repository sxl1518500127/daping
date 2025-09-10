<?php

namespace app\service\admin;

use think\Facade;

/**
 * 后台用户服务门面
 * @package app\service\admin
 * @mixin User
 */
class UserServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return User::class;
    }
}
