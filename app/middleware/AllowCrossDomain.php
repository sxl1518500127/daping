<?php

namespace app\middleware;

use laytp\BaseMiddleware;
use think\Request;

/**
 * 允许跨域中间件
 * Class Auth
 * @package app\middleware
 */
class AllowCrossDomain extends BaseMiddleware
{
    /**
     * 执行中间件
     * @param Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        $header = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PATCH, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
        ];

        if (env('CROS_RESTRICT', 'false') == 'true') {
            $header['Access-Control-Allow-Origin'] = '';
            foreach (explode(',', env('DOMAIN.CROS_ORIGIN', '')) as $domain) {
                if ($request->header('origin') == $domain) {
                    $header['Access-Control-Allow-Origin'] = $domain;
                    break;
                }
            }
        }

        // Chromium Options 头，实际不传参，多域名部署时需要拦截
        if ($request->isOptions())
            return response('', 200, $header);

        return $next($request)->header($header);
    }
}