<?php

use app\model\lang\LangType;
use app\model\lang\LangCode;
use \app\service\ConfServiceFacade;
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
            $langTypeId = LangType::where('file_name', '=', $langType)->value('id');
            $langExplain = LangCode::where([
                ['type_id', '=', $langTypeId],
                ['app_tag', '=', $appTag],
                ['key_code', '=', $langCode],
            ])->value('explain');
            //如果数据库有语言包，则返回数据库中的语言包
            if($langExplain){
                return $langExplain;
            }else{
                //如果数据库没有语言包，则通过配置信息自动生成语言包
                $langAbility = ConfServiceFacade::get('lang.ability.autoCreateApiLanguagePack');
                if($langAbility == 1){
                    $returnExplain = '';
                    // 取出开启的语言包类型
                    $langTypeList = LangType::where([
                        ['status', '=', 1]
                    ])->select()->toArray();

                    foreach($langTypeList as $lang){
                        $langArr = explode('-', $lang['file_name']);
                        $tempTranslateRes = TranslateServiceFacade::translateText("", $langArr[0], [$langCode]);
                        $explain = $tempTranslateRes[0]['Translation'];
                        if(str_contains($langType, $lang['file_name'])){
                            $returnExplain = $explain;
                        }
                        // 查询一下是否已经有了
                        $existId = LangCode::where([
                            ['type_id', '=', $lang['id']],
                            ['key_code', '=', $langCode],
                            ['app_tag', '=', $appTag],
                        ])->value('id');
                        if($existId){
                            LangCode::update([
                                'explain' => $explain,
                            ],['id' => $existId]);
                        }else{
                            LangCode::create([
                                'type_id' => $lang['id'],
                                'key_code' => $langCode,
                                'explain' => $explain,
                                'app_tag' => $appTag,
                            ]);
                        }

                        // 重新设置语言包的缓存信息
                        $langCodeList[$lang['file_name']] = LangCode::where([
                            ['type_id', '=', $lang['id']],
                            ['app_tag', '=', $appTag],
                        ])->column('explain', 'key_code');
                        Cache::set('laytp_lang_code_' . $appTag, $langCodeList, 0);
                    }
                    return $returnExplain;
                }else{
                    return $langCode;
                }
            }
        }
    }
}
