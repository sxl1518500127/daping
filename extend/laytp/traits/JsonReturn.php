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

declare (strict_types=1);

namespace laytp\traits;

use app\event\RecordLog;
use app\model\admin\action\AdminActionLog;
use app\model\api\ApiLog;
use laytp\library\Random;

/**
 * 所有接口success和error返回数据格式定义
 */
trait JsonReturn
{
    /**
     * 操作成功返回数据
     * @param string|array $msg 为了支持多语言翻译携带参数的形式，允许传入一个数组，数组的第一个元素为翻译模板，第二个元素为一个数组，key是模板中的变量，value是变量的值
     *  比如：[':a请输入用户名', ['a' => '测试']] 翻译结果为：测试请输入用户名
     * @param null $data
     * @param boolean $translate
     * @return false|string|\think\response\Json
     */
    public function success($msg = '', $data = null): bool|\think\response\Json|string
    {
        $requestId = Random::uuid();
        $result = [
            'request_id' => $requestId,
            'code' => 0,
            'msg'  => L($msg),
            'time' => time(),
            'data' => $data ?? new \stdClass(),
        ];
        //response返回的Content-Type:text/html; charset=utf-8，使用浏览器单独访问接口地址方便调试，
        //但是注意在javascript进行ajax请求时，要设置dataType: "json"，这样,javascript得到字符串后，会自动使用JSON.parse对字符串进行解析
        //        return json_encode($result,JSON_UNESCAPED_UNICODE);

        //使用json方法进行返回的好处：
        // 1.客户端在进行ajax请求时，不需要设置dataType: "json"，依旧会认为得到的数据是json
        // 2.APP_DEBUG = true，客户端得到的也仅仅是json部分数据，不会夹杂trace等debug代码
        //        return json($result);

        //记录Api请求日志
        if (str_starts_with(request()->pathinfo(), 'api.')) {
            ApiLog::create([
                'request_id'     => $requestId,
                'rule'           => request()->url(),
                'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
                'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
                'ip'             => request()->ip(),
                'status_code'    => 200,
                'response_body'  => json_encode($result, JSON_UNESCAPED_UNICODE),
                'create_time'    => date('Y-m-d H:i:s'),
            ]);
        }

        //最终做如下处理：在测试环境且传入的debug=1的参数，就返回html，否则返回json数据
        //在测试环境可以单独用浏览器打开接口地址，传入debug=1的参数对接口进行调试
        if (env('APP_DEBUG') && request()->param('debug')) {
            return json_encode($result, JSON_UNESCAPED_UNICODE);
        } else {
            return json($result);
        }
    }

    /**
     * 操作失败返回数据
     * @param string|array $msg 为了支持多语言翻译携带参数的形式，允许传入一个数组，数组的第一个元素为翻译模板，第二个元素为一个数组，key是模板中的变量，value是变量的值
     *   比如：[':a 请输入用户名', ['a' => '测试']] 翻译结果为：测试请输入用户名
     * @param int $code 错误码，为0表示没有错误，为1表示常规错误，前端仅需提示msg，其他值有具体含义，比如10401为未登录，前端需要跳转至登录界面
     * @param array $data
     * @param boolean $translate 是否翻译，异常错误时，不进行翻译
     * @param boolean $addApiLog 是否记录Api请求日志，异常错误时，在异常统一捕获方法里面记录日志，这里就不记录Api请求日志
     * @return false|string|\think\response\Json
     */
    public function error($msg = '', $code = 1, $data = null, $translate = true, $addApiLog = true, $requestId = ''): bool|\think\response\Json|string
    {
        $requestId = $requestId ?: Random::uuid();
        $result = [
            'request_id' => $requestId,
            'code' => $code,
            'msg'  => $translate ? L($msg) : $msg,
            'time' => time(),
            'data' => $data ?? new \stdClass(),
        ];

        if($addApiLog){
            event('RecordLog', $result);
            //记录Api请求日志
//            if (str_starts_with(request()->pathinfo(), 'api.')) {
//                ApiLog::create([
//                    'request_id'     => $requestId,
//                    'rule'           => request()->url(),
//                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
//                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
//                    'ip'             => request()->ip(),
//                    'status_code'    => 200,
//                    'response_body'  => json_encode($result, JSON_UNESCAPED_UNICODE),
//                    'create_time'    => date('Y-m-d H:i:s'),
//                ]);
//            }
//
//            //记录adminapi请求日志
//            if (str_starts_with(request()->pathinfo(), 'admin.')) {
//                AdminActionLog::create([
//                    'request_id'     => $requestId,
//                    'rule'           => request()->url(),
//                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
//                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
//                    'ip'             => request()->ip(),
//                    'status_code'    => 200,
//                    'response_body'  => json_encode($result, JSON_UNESCAPED_UNICODE),
//                    'create_time'    => date('Y-m-d H:i:s'),
//                ]);
//            }
        }

        if (env('APP_DEBUG') && request()->param('debug')) {
            return json_encode($result, JSON_UNESCAPED_UNICODE);
        } else {
            return json($result);
        }
    }

    /**
     * 捕获异常后返回数据
     * @param $e \Throwable
     * @return \think\response\Json
     */
    public function exceptionError($e): \think\response\Json
    {
        $data = [];
        $requestId = Random::uuid();

        if(env('APP_DEBUG')){
            // 测试环境到error方法里面统一记录日志，并且接口返回全部的错误信息
            $addApiLog = true;
            $data = [
                'request_id' => $requestId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace()
            ];
        }else{
            // 正式环境在这里记录日志，接口返回为空
            $apiData = [
                'request_id' => $requestId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace()
            ];

            $addApiLog = false;

            event('RecordLog', $apiData);
//            //记录Api请求日志
//            if (str_starts_with(request()->pathinfo(), 'api.')) {
//                ApiLog::create([
//                    'request_id'     => $requestId,
//                    'rule'           => request()->url(),
//                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
//                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
//                    'ip'             => request()->ip(),
//                    'status_code'    => 500,
//                    'response_body'  => json_encode($apiData, JSON_UNESCAPED_UNICODE),
//                    'create_time'    => date('Y-m-d H:i:s'),
//                ]);
//            }
//
//            //记录adminapi请求日志
//            if (str_starts_with(request()->pathinfo(), 'admin.')) {
//                AdminActionLog::create([
//                    'request_id'     => $requestId,
//                    'rule'           => request()->url(),
//                    'request_body'   => json_encode(request()->post(), JSON_UNESCAPED_UNICODE),
//                    'request_header' => json_encode(request()->header(), JSON_UNESCAPED_UNICODE),
//                    'ip'             => request()->ip(),
//                    'status_code'    => 500,
//                    'response_body'  => json_encode($apiData, JSON_UNESCAPED_UNICODE),
//                    'create_time'    => date('Y-m-d H:i:s'),
//                ]);
//            }
        }

        return $this->error($e->getMessage(), 1, $data, false, $addApiLog, $requestId);
    }
}
