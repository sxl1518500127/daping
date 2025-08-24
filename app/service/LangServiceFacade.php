<?php

namespace app\service;

use think\Facade;

/**
 * 多语言服务门面
 * @package app\service
 * @method static mixed getLangTypeList() 获取开启了的语言包列表
 * @method static mixed setLang($param) 设置语言包
 * @method static mixed setVersion() 重新设置语言包版本
 * @method static mixed getVersion() 重新设置语言包版本
 * @method static mixed updateAllCache() 更新所有语言包的缓存
 * @method static mixed updateAppTagCache($appTag, $needCodeList = false) 更新指定$appTag语言包的缓存
 * @method static mixed getAppTagCache($appTag) 获取指定$appTag语言包的缓存
 */
class LangServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Lang::class;
    }
}
