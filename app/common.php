<?php

use app\service\LangServiceFacade;
use think\facade\Cache;

/**
 * 获取语言包
 */
if(!function_exists('L')){
    function L($langCode, $appTag = 2): string
    {
        $tempLangCode = '';
        if(is_array($langCode)){
            if(isset($langCode[0]) && isset($langCode[1]) && is_array($langCode[1])){
                $tempLangCode = $langCode[0];
            }
        }else{
            $tempLangCode = $langCode;
        }
        $langType = \think\facade\Request::header('accept-language'); // zh-CN,zh;q=0.9
        $langTypeArr = explode(';', $langType);
        $langTypeArrTemp = explode(',', $langTypeArr[0]);
        $langType = $langTypeArrTemp[0];
        $langCodeCache = Cache::get('laytp_lang_code_' . $appTag);
        if($langCodeCache && isset($langCodeCache[$langType][$tempLangCode])){
            $langCodeTemplate = $langCodeCache[$langType][$tempLangCode];

        }else{
            LangServiceFacade::batchGenerate(['langKeyCodeArr' => [$tempLangCode]], $appTag);
            $langCodeTemplate = $tempLangCode;
        }
        if(is_array($langCode)){
            if(isset($langCode[0]) && isset($langCode[1]) && is_array($langCode[1])){
                foreach($langCode[1] as $key => $value){
                    $langCodeTemplate = str_replace(':' . $key, $value, $langCodeTemplate);
                }
            }
        }
        return $langCodeTemplate;
    }
}
