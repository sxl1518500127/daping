<?php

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
                ['type_id', '=', $id],
                ['key_code', '=', $param['key_code']],
                ['app_tag', '=', $param['app_tag']],
            ])->value('id');
            if($existId){
                LangCode::update([
                    'remarks' => $param['remarks'][$id],
                    'explain' => $param['explain'][$id],
                ],['id' => $existId]);
            }else{
                LangCode::create([
                    'type_id' => $id,
                    'key_code' => $param['key_code'],
                    'remarks' => $param['remarks'][$id],
                    'explain' => $param['explain'][$id],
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

    public function getAppTagCache($appTag)
    {
        $langCodeCache = Cache::get('laytp_lang_code_1');
        if($langCodeCache){
            return $langCodeCache;
        }else{
            return $this->updateAppTagCache(1, true);
        }
    }
}