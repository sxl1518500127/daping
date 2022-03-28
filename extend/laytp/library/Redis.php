<?php

namespace laytp\library;
use think\facade\Cache;

/**
 * Redis锁
 */
class Redis
{
       /**
     * @desc 得到一个redis锁
     * @param string $name  锁名称
     * @param int $ttl 锁存在的时间，单位秒，默认60秒
     * @param int $try_times 尝试次数
     * @return bool
     */
    public static function getLock( $name,  $ttl=60,  $try_times =100)
    {
        set_time_limit(0);
        $result =false;
        $redis = Cache::store('redis')->handler();
        while($try_times > 0){
            usleep(1000);
            if($redis->setnx($name, 1)){
                $redis->expire($name, $ttl);
                $result = true;
                break;
            }
            $try_times --;
        }
       return $result;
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