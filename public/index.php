<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2019 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

// [ 应用入口文件 ]
namespace think;

define('DS', DIRECTORY_SEPARATOR);
define('LT_VERSION', '3.0.0');
define('LT_ROOT', __DIR__ . DS . '..');

if (!file_exists(LT_ROOT . DS . 'vendor' . DS . 'autoload.php')) {
    echo '请先在控制台中，运行：<span style="font-size: 14px; padding: 2px; background-color: #f0f0f0; border-radius: 4px;">cd ' . realpath(LT_ROOT) . '; composer install;</span> 命令，安装composer依赖包';
    exit;
}

if (!function_exists('exec')) {
    echo '请开启php的exec函数';
    exit;
}

if (!file_exists(LT_ROOT . DS . '.env') || !file_exists(LT_ROOT . DS . 'config' . DS . 'install.lock')) {
    session_save_path(LT_ROOT . DS . '/runtime/session');
    session_start();
    file_put_contents(LT_ROOT . DS . 'install.key', uniqid());
    $_SESSION['__token__'] = file_get_contents(LT_ROOT . DS . 'install.key');
    header('Location: /install.php');
    exit();
}

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/common.php';

// 执行HTTP应用并响应
$http = (new App())->http;

$response = $http->run();

$response->send();

$http->end($response);
