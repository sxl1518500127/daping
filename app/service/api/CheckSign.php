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
namespace app\service\api;

use app\service\ConfServiceFacade;
use laytp\traits\Error;
use think\facade\Config;
use think\facade\Env;
use think\facade\Request;

/**
 * Api验证签名服务实现者
 * Class CheckSign
 * @package app\api\service
 */
class CheckSign
{
    use Error;
    protected $_noNeedCheckSign = [];//无需验证签名的方法名数组

    /**
     * 设置无需验证签名的方法名数组
     * @param array $noNeedCheckSign
     */
    public function setNoNeedCheckSign($noNeedCheckSign = [])
    {
        $this->_noNeedCheckSign = $noNeedCheckSign;
    }

    /**
     * 获取无需验证签名的方法名数组
     * @return array
     */
    public function getNoNeedCheckSign()
    {
        return $this->_noNeedCheckSign;
    }

    /**
     * 当前节点是否需要验证签名
     * @param bool $noNeedCheckSign
     * @return bool true:需要验证签名,false:不需要验证签名
     */
    public function needCheckSign($noNeedCheckSign = false)
    {
        $noNeedCheckSign === false && $noNeedCheckSign = $this->getNoNeedCheckSign();
        $noNeedCheckSign = is_array($noNeedCheckSign) ? $noNeedCheckSign : explode(',', $noNeedCheckSign);
        //为空表示所有方法都需要验证签名，返回true
        if (!$noNeedCheckSign) {
            return true;
        }
        $noNeedCheckSign = array_map('strtolower', $noNeedCheckSign);
        $request         = Request::instance();
        //判断当前请求的操作名是否存在于不需要验证签名的方法名数组中，如果存在，表明不需要验证签名，返回false
        if (in_array(strtolower($request->action()), $noNeedCheckSign) || in_array('*', $noNeedCheckSign)) {
            return false;
        }

        //默认为需要验证签名
        return true;
    }

    /**
     * 验证签名
     */
    public function check()
    {
        $request = Request::instance();
        $requestTime = $request->header('request-time');
        $sign = $request->header('sign');
        $signKey = ConfServiceFacade::get('system.basic.signKey');
        $backendSign = strtoupper(md5(md5($requestTime).md5($signKey)));
        if($sign != $backendSign){
            $this->setError($backendSign);
            return false;
        }

        return true;
    }
}