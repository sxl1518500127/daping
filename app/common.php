<?php

use app\model\lang\LangType;
use app\model\lang\LangCode;
use \app\service\ConfServiceFacade;
use app\service\LangServiceFacade;
use app\service\TranslateServiceFacade;
use think\facade\Cache;

/**
 * 获取语言包
 */
if(!function_exists('L')){
    function L($langCode, $appTag = 2): string
    {
        $langType = \think\facade\Request::header('accept-language'); // zh-CN,zh;q=0.9
        $langTypeArr = explode(';', $langType);
        $langTypeArrTemp = explode(',', $langTypeArr[0]);
        $langType = $langTypeArrTemp[0];
        $langCodeCache = Cache::get('laytp_lang_code_' . $appTag);
        if($langCodeCache && isset($langCodeCache[$langType][$langCode])){
            return $langCodeCache[$langType][$langCode];
        }else{
            LangServiceFacade::batchGenerate(['langKeyCodeArr' => [$langCode]], $appTag);
            return $langCode;
        }
    }
}
