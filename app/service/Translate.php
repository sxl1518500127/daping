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

use laytp\traits\Error;

/**
 * 机器翻译实现者
 * Class Translate
 * @package app\service
 */
class Translate
{
    use Error;
    protected $_accessKey = ''; //火山翻译的accessKey
    protected $_secretKey = ''; //火山翻译的secretKey
    protected $_translator; //火山翻译的类实例

    public function getTranslateInstance()
    {
        if($this->_translator){
            return $this->_translator;
        }

        if(!$this->_accessKey){
            $accessKey = ConfServiceFacade::get('lang.volcengine.accessKey');
            if(!$accessKey){
                return $this->setError('火山翻译的accessKey未配置');
            }
            $this->_accessKey = $accessKey;
        }

        if(!$this->_secretKey){
            $secretKey = ConfServiceFacade::get('lang.volcengine.secretKey');
            if(!$secretKey){
                return $this->setError('火山翻译的secretKey未配置');
            }
            $this->_secretKey = $secretKey;
        }

        $translator = \laytp\library\Translate::getInstance();
        $translator->setAccessKey($this->_accessKey);
        $translator->setSecretKey($this->_secretKey);

        $this->_translator = $translator;

        return $translator;
    }

    /**
     * @throws \Throwable
     */
    public function langDetect(array $textList)
    {
        if(!$textList){
            return $this->setError('待翻译的文本为空');
        }

        $translator = $this->getTranslateInstance();
        if(!$translator){
            return $this->setError($this->getError());
        }

        try{
            return $translator->langDetect($textList);
        }catch (\Throwable $e){
            return $this->setError($e->getMessage());
        }
    }

    public function translateText(string $sourceLanguage, string $targetLanguage, array $textList)
    {
        if(!$textList){
            return $this->setError('待翻译的文本不能为空');
        }

        if(!$targetLanguage){
            return $this->setError('翻译目标语言不能为空');
        }

        $translator = $this->getTranslateInstance();
        if(!$translator){
            return $this->setError($this->getError());
        }

        try{
            return $translator->translateText($sourceLanguage, $targetLanguage, $textList);
        }catch (\Throwable $e){
            return $this->setError($e->getMessage());
        }
    }
}