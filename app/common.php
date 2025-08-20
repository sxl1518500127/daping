<?php

use think\facade\Cache;

/**
 * 获取语言包
 */
if(!function_exists('L')){
    function L($langCode, $appTag = 2): string
    {
        $langType = \think\facade\Request::header('accept-language');
        $langCodeCache = Cache::get('laytp_lang_code_' . $appTag);
        if($langCodeCache && isset($langCodeCache[$langType][$langCode])){
            return $langCodeCache[$langType][$langCode];
        }else{
            $langTypeId = \app\model\lang\LangType::where('file_name', '=', $langType)->value('id');
            $langExplain = \app\model\lang\LangCode::where([
                ['type_id', '=', $langTypeId],
                ['app_tag', '=', $appTag],
                ['key_code', '=', $langCode],
            ])->value('explain');
            //如果数据库有语言包，则返回数据库中的语言包
            if($langExplain){
                return $langExplain;
            }else{
                //如果数据库没有语言包，则通过配置信息自动生成语言包
                return $langExplain ?? $langCode;
            }
        }
    }
}
