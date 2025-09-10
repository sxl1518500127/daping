<?php

namespace app\service\api;

use think\Facade;

/**
 * Api用户服务门面
 * @package app\service\api
 * @mixin Member
 */
class MemberServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Member::class;
    }
}
