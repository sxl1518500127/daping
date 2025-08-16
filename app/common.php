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
            // 缓存没有，重建所有的缓存
            $langExplain = \app\model\lang\LangCode::where([
                ['type_id', '=', $langTypeId],
                ['app_tag', '=', $appTag],
                ['key_code', '=', $langCode],
            ])->value('explain');
            return $langExplain ?? $langCode;
        }
    }
}
