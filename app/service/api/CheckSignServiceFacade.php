<?php

namespace app\service\api;

use think\Facade;

/**
 * Api验证签名服务门面
 * @package app\api\service
 * @mixin CheckSign
 */
class CheckSignServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return CheckSign::class;
    }
}
