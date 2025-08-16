<?php

namespace app\service;

use think\Facade;

/**
 * 机器翻译服务门面
 * @package app\service
 * @method static mixed langDetect(array $textList) 鉴别语言
 * @method static mixed translateText(string $sourceLanguage, string $targetLanguage, array $textList) 翻译
 */
class TranslateServiceFacade extends Facade
{
    protected static function getFacadeClass()
    {
        return Translate::class;
    }
}
