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
namespace laytp\library;
use think\facade\Cache;

/**
 * Redis锁
 */
class Redis
{
    /**
     * 得到一个redis锁，循环获取锁，直到获取到锁为止
     * @param $name string 锁名称
     * @param $ttl int 锁存在的时间，单位秒，默认60秒
     * @return bool
     */
    public static function getLock($name, $ttl=60)
    {
        set_time_limit(0);
        $redis = Cache::store('redis')->handler();
        while(true){
            if($redis->set($name, 1, ['NX', 'EX'=>$ttl])){
                break;
            }
        }
        return true;
    }

    /**
     * 得到一个redis锁，仅尝试获取一次
     *
     * @param $name string 锁名称
     * @param $ttl int 锁存在的时间，单位秒，默认60秒
     * @return bool
     */
    public static function getOnceLock($name, $ttl=60)
    {
        set_time_limit(0);
        $redis = Cache::store('redis')->handler();
        if($redis->set($name, 1, ['NX', 'EX'=>$ttl])){
            return true;
        }
        return false;
    }

    /**
     * 删除一个redis锁
     * @param $name string 锁名称
     * @return bool
     */
    public static function delLock($name)
    {
        $redis = Cache::store('redis')->handler();
        $redis->del($name);
        return true;
    }
}