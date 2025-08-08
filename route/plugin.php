<?php
//laytp插件路由
use think\facade\Route;

//Route::rule('/plugin/:plugin', "laytp\library\PluginRoute@execute");
Route::rule('/plugin/:plugin', function(){
    $plugin = request()->param('plugin');
    $pluginRoute = new \laytp\library\PluginRoute(app());
    return $pluginRoute->execute($plugin);
});
