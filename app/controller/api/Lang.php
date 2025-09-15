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
namespace app\controller\api;

use app\service\ConfServiceFacade;
use app\service\LangServiceFacade;
use laytp\controller\Api;

/**
 * 多语言接口
 */
class Lang extends Api
{
    /*@formatter:off*/
    /**
     * @ApiTitle    (获取多语言的版本号)
     * @ApiSummary  (获取多语言的版本号)
     * @ApiMethod   (GET)
     * @ApiRoute    (/api.lang/version)
     * @ApiHeaders  (name="token", type="string", required="true", description="请求的Token")
     * @ApiReturnParams   (name="code", type="integer", description="接口返回码.0=常规正确码，表示常规操作成功；1=常规错误码，客户端仅需提示msg；其他返回码与具体业务相关。框架实现了的唯一其他返回码：10401，前端需要跳转至登录界面。在一个复杂的交互过程中，你可能需要自行定义其他返回码")
     * @ApiReturnParams   (name="msg", type="string", description="返回描述")
     * @ApiReturnParams   (name="time", type="integer", description="请求时间，Unix时间戳，单位秒")
     * @ApiReturnParams   (name="data", type="object", description="返回的数据对象")
     */
    /*@formatter:on*/
    public function version(){
        return $this->success('获取语言包版本号成功', [
            'version' => LangServiceFacade::getVersion()
        ]);
    }

    /*@formatter:off*/
    /**
     * @ApiTitle    (获取语言包的数据)
     * @ApiSummary  (获取语言包的数据)
     * @ApiMethod   (GET)
     * @ApiRoute    (/api.lang/getLangCode)
     * @ApiHeaders  (name="token", type="string", required="true", description="请求的Token")
     * @ApiReturnParams   (name="code", type="integer", description="接口返回码.0=常规正确码，表示常规操作成功；1=常规错误码，客户端仅需提示msg；其他返回码与具体业务相关。框架实现了的唯一其他返回码：10401，前端需要跳转至登录界面。在一个复杂的交互过程中，你可能需要自行定义其他返回码")
     * @ApiReturnParams   (name="msg", type="string", description="返回描述")
     * @ApiReturnParams   (name="time", type="integer", description="请求时间，Unix时间戳，单位秒")
     * @ApiReturnParams   (name="data", type="object", description="返回的数据对象")
     */
    /*@formatter:on*/
    public function getLangCode(){
        return $this->success('数据获取成功', LangServiceFacade::getAppTagCache(3));
    }

    /*@formatter:off*/
    /**
     * @ApiTitle    (批量生成语言包)
     * @ApiSummary  (批量生成语言包)
     * @ApiMethod   (POST)
     * @ApiRoute    (/api.lang/batchGenerateLang)
     * @ApiHeaders  (name="token", type="string", required="true", description="请求的Token")
     * @ApiParams   (name="langKeyCodeArr", type="array", required="true", description="['待翻译字符串1','待翻译字符串2']")
     * @ApiReturnParams   (name="code", type="integer", description="接口返回码.0=常规正确码，表示常规操作成功；1=常规错误码，客户端仅需提示msg；其他返回码与具体业务相关。框架实现了的唯一其他返回码：10401，前端需要跳转至登录界面。在一个复杂的交互过程中，你可能需要自行定义其他返回码")
     * @ApiReturnParams   (name="msg", type="string", description="返回描述")
     * @ApiReturnParams   (name="time", type="integer", description="请求时间，Unix时间戳，单位秒")
     * @ApiReturnParams   (name="data", type="object", description="返回的数据对象")
     */
    /*@formatter:on*/
    public function batchGenerateLang(){
        $langAbility = ConfServiceFacade::get('lang.ability.autoCreateApiLanguagePack');
        if($langAbility == 1){
            $params = $this->request->param();
            if(!isset($params['langKeyCodeArr'])){
                return $this->error('没有要生成的语言包');
            }
            $res = LangServiceFacade::batchGenerate($params);
            if($res){
                return $this->success('语言包已自动生成', $params);
            }else{
                return $this->error(LangServiceFacade::getError());
            }
        }else{
            return $this->error('自动生成语言包已关闭');
        }
    }
}