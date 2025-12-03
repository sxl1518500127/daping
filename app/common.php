<?php
/**
 * LayTp - 基于 ThinkPHP + LayUI 的极速后台开发框架
 * ============================================================================
 * 开源协议: Apache License 2.0（仅限非商业用途免费使用）
 * 商用授权: 如需用于商业项目，请到官方网站购买商业授权
 * 官方网站: https://www.laytp.com
 * 仓库地址: https://gitee.com/junstar/laytp
 * 技术支持: 523723269@qq.com
 * 作   者: JunStar
 * ----------------------------------------------------------------------------
 * © 2025 LayTp 开发团队。保留所有权利。
 * 未经商业授权，禁止将本框架用于盈利性项目、SaaS 平台或商业产品分发。
 * ============================================================================
 */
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
        $langType = \think\facade\Request::header('accept-language', 'zh-CN'); // zh-CN,zh;q=0.9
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
