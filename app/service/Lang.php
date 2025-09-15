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
namespace app\service;

use app\model\lang\LangCode;
use app\model\lang\LangType;
use laytp\library\Random;
use laytp\traits\Error;
use think\facade\Cache;

/**
 * 多语言包服务实现者
 * Class Lang
 * @package app\service
 */
class Lang
{
    use Error;
    private array $langTypeList = [];
    private array $appTagList = [1, 2, 3];

    public function __construct()
    {
        $this->setLangTypeList();
    }

    // 设置语言包列表
    public function setLangTypeList(): bool
    {
        if(!$this->langTypeList){
            $this->langTypeList = LangType::where([
                ['status', '=', 1]
            ])->column('*', 'id');
        }
        return true;
    }

    // 获取语言包列表
    public function getLangTypeList(): array
    {
        return $this->langTypeList;
    }

    /**
     * 设置语言包
     * @param $param
     *  [
     *      'key_code' => 1,
     *      'app_tag' => 1,
     *      'remarks' => [
     *          '语言列表的ID' => '描述文本',
     *      ],
     *      'explain' => [
     *          '语言列表的ID' => '描述文本',
     *      ],
     *      'type_id' => [
     *          '语言列表的ID' => '描述文本',
     *      ]
     *  ]
     * @return bool
     */
    public function setLang($param): bool
    {
        foreach($param['type_id'] as $id=>$langType){
            // 查询一下是否已经有了
            $existId = LangCode::where([
                ['type_id', '=', $langType],
                ['key_code', '=', $param['key_code']],
                ['app_tag', '=', $param['app_tag']],
            ])->value('id');
            if($existId){
                LangCode::update([
                    'remarks' => $param['remarks'][$langType],
                    'explain' => $param['explain'][$langType],
                ],['id' => $existId]);
            }else{
                LangCode::create([
                    'type_id' => $langType,
                    'key_code' => $param['key_code'],
                    'remarks' => $param['remarks'][$langType],
                    'explain' => $param['explain'][$langType],
                    'app_tag' => $param['app_tag'],
                ]);
            }
        }
        return true;
    }

    // 重新设置语言包版本
    public function setVersion()
    {
        Cache::set('laytp_lang_version', Random::uuid(), 0);
    }

    public function getVersion()
    {
        return Cache::get('laytp_lang_version', '1.0.0');
    }

    // 更新所有语言包的缓存
    public function updateAllCache(): bool
    {
        foreach($this->appTagList as $appTag){
            $langCodeList = [];
            foreach($this->langTypeList as $id=>$langType){
                // 重新设置语言包的缓存信息
                $langCodeList[$langType['file_name']] = LangCode::where([
                    ['type_id', '=', $id],
                    ['app_tag', '=', $appTag],
                ])->column('explain', 'key_code');
            }
            Cache::set('laytp_lang_code_' . $appTag, $langCodeList, 0);
        }
        return true;
    }

    /**
     * @param $appTag
     * @param bool $needCodeList
     * @return array|bool
     */
    public function updateAppTagCache($appTag, bool $needCodeList = false): bool|array
    {
        if(!in_array($appTag, $this->appTagList)){
            return $this->setError('appTag参数错误');
        }
        $langCodeList = [];
        foreach($this->langTypeList as $id=>$langType){
            // 重新设置语言包的缓存信息
            $langCodeList[$langType['file_name']] = LangCode::where([
                ['type_id', '=', $id],
                ['app_tag', '=', $appTag],
            ])->column('explain', 'key_code');
        }
        Cache::set('laytp_lang_code_' . $appTag, $langCodeList, 0);
        if($needCodeList){
            return $langCodeList;
        }else{
            return true;
        }

    }

    /**
     * 获取指定$appTag语言包的缓存
     * @param $appTag
     * @return array|bool|mixed
     */
    public function getAppTagCache($appTag)
    {
        $langCodeCache = Cache::get('laytp_lang_code_1');
        if($langCodeCache){
            return $langCodeCache;
        }else{
            return $this->updateAppTagCache(1, true);
        }
    }

    /**
     * @param $params
     * @return false
     */
    public function batchGenerate($params, $appTag = 1): bool
    {
        $langAbility = ConfServiceFacade::get('lang.ability.autoCreateApiLanguagePack');
        if($langAbility != 1){
            return $this->setError('自动生成语言包已关闭');
        }
        if($params['langKeyCodeArr']){
            foreach($this->langTypeList as $id=>$langType){
                $langArr = explode('-', $langType['file_name']);
                // $params['langKeyCodeArr']这个东西数据有可能很多，所以这里要分批次处理
                $tempLangKeyCodeArr = array_chunk($params['langKeyCodeArr'], 100);
                foreach($tempLangKeyCodeArr as $tempLangKeyCodeArrChunk){
                    $tempTranslateRes = TranslateServiceFacade::translateText("", $langArr[0], $tempLangKeyCodeArrChunk);
                    if($tempTranslateRes){
                        foreach($tempTranslateRes as $key => $trans){
                            if($langArr[0] == 'en' && ConfServiceFacade::get('lang.ability.ucfirstEn') == 1){
                                $trans['Translation'] = ucfirst($trans['Translation']);
                            }
                            // 查询一下是否已经有了
                            $langCodeInfo = LangCode::where([
                                ['type_id', '=', $id],
                                ['key_code', '=', $params['langKeyCodeArr'][$key]],
                                ['app_tag', '=', $appTag],
                            ])->findOrEmpty()->toArray();
                            if(isset($langCodeInfo['id']) && $langCodeInfo['id'] > 0){
                                if(!trim($langCodeInfo['explain'])){
                                    LangCode::update([
                                        'explain' => $trans['Translation'],
                                    ],['id' => $langCodeInfo['id']]);
                                }
                            }else{
                                LangCode::create([
                                    'type_id' => $id,
                                    'key_code' => $params['langKeyCodeArr'][$key],
                                    'explain' => $trans['Translation'],
                                    'app_tag' => $appTag,
                                ]);
                            }
                        }
                    }else{
                        return $this->setError('翻译接口异常');
                    }
                }
            }
            // 更新缓存
            $this->updateAppTagCache($appTag);
            // 修改语言包版本号
            $this->setVersion();
            return true;
        }else{
            return $this->setError('没有需要生成的语言包');
        }
    }
}