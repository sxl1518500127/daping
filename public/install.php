<?php

define('DS', DIRECTORY_SEPARATOR);
define('LT_ROOT', __DIR__ . DS . '..');

error_reporting(E_ERROR);
ini_set('display_errors', 'Off');

session_save_path(__DIR__ . '/../runtime/session');
session_start();

$GP = array_merge($_GET, $_POST);

function json($data, $code = 200)
{
    if ($code != 200)
        http_response_code($code);
    echo json_encode($data);
    exit();
}

function path_join(string $basepath, array $path)
{
    return str_replace(DS . DS, DS, $basepath . DS . implode(DS, $path));
}

function bool2str(string|int $data)
{
    switch (gettype($data)) {
        case "string":
            return $data == "true" ? 'true' : 'false';
        default:
            return $data ? 'true' : 'false';
    }
}

// 递归删除目录下的所有文件，并且将目录一并删除
function del_dir(string $dir)
{
    if (file_exists($dir)) {
        $dh = opendir($dir);
        while ($file = readdir($dh)) {
            if ($file != "." && $file != "..") {
                $fullpath = $dir . "/" . $file;
                if (!is_dir($fullpath)) {
                    unlink($fullpath);
                } else {
                    del_dir($fullpath);
                }
            }
        }
        closedir($dh);
        rmdir($dir);
    }
}

function get_dotted_str(string $data, int $position)
{
    return explode('.', $data)[$position - 1];
}

function get_pure_domain(string $domain)
{
    return preg_replace("/\/.*/", '', preg_replace("/^(http:\/\/|https:\/\/)/", '', $domain));
}

function str_replace_batch(array $replacement, string &$string)
{
    foreach ($replacement as $pattern => $replace) {
        $string = str_replace($pattern, $replace, $string);
    }
}

function gp(string $key, string|array $filter = "", $default = null)
{
    if ($filter == "")
        $filter = "strip_tags";
    if (gettype($filter) == "string")
        $filter = explode('|', $filter);
    if (!$item = array_merge($_POST, $_GET)[$key])
        return $default;
    $item = trim($item);
    foreach ($filter as $f) {
        $item = $f($item);
    }
    return $item;
}

if (file_exists(path_join(LT_ROOT, ['.env'])) && file_exists(path_join(LT_ROOT, ['config', 'install.lock']))) {
    header('Location: /');
    exit();
}

if (!function_exists('exec'))
    json(['code' => 0, 'msg' => '请开启php的exec函数'], 500);

if (array_key_exists('install', $GP)) {
    $key = file_get_contents(path_join(LT_ROOT, ['install.key']));
    if (!array_key_exists('__token__', $_SESSION) || $_SESSION['__token__'] != $key) {
        return json(['code' => 0, 'msg' => '非法请求'], 403);
    }

    $env = <<<ENV
    APP_DEBUG     = {DEBUG}
    APP_TRACE     = {TRACE}
    CROS_RESTRICT = {DEBUG}

    [APP]
    DEFAULT_TIMEZONE = Asia/Shanghai
    
    [DATABASE]
    TYPE     = mysql
    HOSTNAME = {DB_HOST}
    DATABASE = {DB_NAME}
    USERNAME = {DB_USER}
    PASSWORD = {DB_PASS}
    HOSTPORT = {DB_PORT}
    PREFIX   = {DB_PREFIX}
    CHARSET  = utf8mb4
    DEBUG    = {DEBUG}

    [REDIS]
    HOST     = {RD_HOST}
    PORT     = {RD_PORT}
    PASSWORD = {RD_PASS}

    {DOMAIN}

    [LANG]
    default_lang = zh-cn
    ENV;

    $domain = <<<DOMAIN
    [DOMAIN]
    MAIN        = {MAIN_DOMAIN}
    CROS_ORIGIN = {MAIN_DOMAIN},{ADMIN_DOMAIN},{API_DOMAIN},{ADMINAPI_DOMAIN},{STATIC_DOMAIN}

    DOMAIN;
    if (gp('domain_mode', 'intval') == 2) {
        $domain .= <<<DOMAIN
        API         = {API_DOMAIN}
        ADMIN       = {ADMIN_DOMAIN}
        ADMINAPI    = {ADMINAPI_DOMAIN}
        STATIC      = {STATIC_DOMAIN}
        DOMAIN;

        // +++ generate localadmin nginx.htaccess
        $htaccess = <<<HTACCESS
        location / {
            index index.html;
        }
        location ~ .*\.(php|asp|aspx|asph)$ {
            deny all;
        }
        HTACCESS;
        str_replace_batch([
            '{ADMIN_DOMAIN}' => gp('admin_domain', 'get_pure_domain'),
            '{ADMIN_PATH}' => path_join(__DIR__, ['admin'])
        ], $htaccess);
        file_put_contents(path_join(__DIR__, ['admin', 'nginx.htaccess']), $htaccess);

        // +++ generate localstatic nginx.htaccess
        $htaccess = <<<HTACCESS
        location ~ .*\.(eot|ttf|otf|woff|woff2|svg|yml)$ {
            add_header Access-Control-Allow-Origin *;
            add_header Access-Control-Allow-Headers X-Requested-With;
            add_header Access-Control-Allow-Methods GET,POST,OPTIONS;
        }
        HTACCESS;
        str_replace_batch([
            '{STATIC_DOMAIN}' => gp('static_domain', 'get_pure_domain'),
            '{STATIC_PATH}' => path_join(__DIR__, ['static'])
        ], $htaccess);
        file_put_contents(path_join(__DIR__, ['static', 'nginx.htaccess']), $htaccess);

        // !!! patch /public/admin/index.html
        $content = file_get_contents(path_join(__DIR__, ['admin', 'index.html']));
        str_replace_batch([
            '{adminDomainModel}' => 'true',
            '{adminApiDomain}' => gp('adminapi_domain'),
            '{staticDomain}' => gp('static_domain')
        ], $content);
        file_put_contents(path_join(__DIR__, ['admin', 'index.html']), $content);

        // !!! patch /public/admin/login.html
        $content = file_get_contents(path_join(__DIR__, ['admin', 'login.html']));
        str_replace_batch([
            '{adminDomainModel}' => 'true',
            '{adminApiDomain}' => gp('adminapi_domain'),
            '{staticDomain}' => gp('static_domain')
        ], $content);
        file_put_contents(path_join(__DIR__, ['admin', 'login.html']), $content);

        // !!! patch /public/admin/conf/system/demo.html
        $content = file_get_contents(path_join(__DIR__, ['admin', 'conf', 'system', 'demo.html']));
        str_replace_batch([
            '/admin/ueditor.html' => '/ueditor.html'
        ], $content);
        file_put_contents(path_join(__DIR__, ['admin', 'conf', 'system', 'demo.html']), $content);

        // !!! patch /database/migrations/20201013152727_adminMenu.php
        $content = file_get_contents(path_join(LT_ROOT, ['database', 'migrations', '20201013152727_adminMenu.php']));
        $content = preg_replace("/\/admin./", '/', $content);
        file_put_contents(path_join(LT_ROOT, ['database', 'migrations', '20201013152727_adminMenu.php']), $content);

        // !!! patch /public/static/admin/component/laytp/config/laytp.config.json
        $content = file_get_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'laytp.config.json']));
        $content = preg_replace("/\/admin\//", '/', $content);
        $content = preg_replace("/\/static./", '/admin/', $content);
        file_put_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'laytp.config.json']), $content);

        // !!! patch /route/app.php
        $content = file_get_contents(path_join(LT_ROOT, ['route', 'app.php']));
        str_replace_batch([
            '{localapi}' => get_dotted_str(get_pure_domain(gp('api_domain')), 1),
            '{localadminapi}' => get_dotted_str(get_pure_domain(gp('adminapi_domain')), 1),
        ], $content);
        file_put_contents(path_join(LT_ROOT, ['route', 'app.php']), $content);

        // !!! patch /public/static/component/laytp/config/laytp.config.yml
        $content = file_get_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'laytp.config.yml']));
        $content = preg_replace("/\/admin\//", '/', $content);
        $content = preg_replace("/\/static./", '/admin/', $content);
        file_put_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'laytp.config.yml']), $content);

        // !!! patch /public/static/component/laytp/config/api.config.yml
        $content = file_get_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'api.config.yml']));
        $content = preg_replace("/\/admin\//", '/', $content);
        $content = preg_replace("/\/static./", '/admin/', $content);
        file_put_contents(path_join(__DIR__, ['static', 'component', 'laytp', 'config', 'api.config.yml']), $content);

        // !!! patch /app/controller/Index.php
        $content = file_get_contents(path_join(LT_ROOT, ['app', 'controller', 'Index.php']));
        str_replace_batch([
            '{adminUrl}' => gp('admin_domain')
        ], $content);
        file_put_contents(path_join(LT_ROOT, ['app', 'controller', 'Index.php']), $content);
    } else {
        // patch /public/admin/index.html
        $content = file_get_contents(path_join(__DIR__, ['admin', 'index.html']));
        str_replace_batch([
            '{adminDomainModel}' => 'false',
            '{adminApiDomain}' => '',
            '{staticDomain}' => ''
        ], $content);
        file_put_contents(path_join(__DIR__, ['admin', 'index.html']), $content);

        // patch /public/admin/login.html
        $content = file_get_contents(path_join(__DIR__, ['admin', 'login.html']));
        str_replace_batch([
            '{adminDomainModel}' => 'false',
            '{adminApiDomain}' => '',
            '{staticDomain}' => ''
        ], $content);
        file_put_contents(path_join(__DIR__, ['admin', 'login.html']), $content);

        // !!! patch /route/app.php
        $content = file_get_contents(path_join(LT_ROOT, ['route', 'app.php']));
        str_replace_batch([
            '{localapi}' => 'localapi',
            '{localadminapi}' => 'localadminapi'
        ], $content);
        file_put_contents(path_join(LT_ROOT, ['route', 'app.php']), $content);

        // !!! patch /app/controller/Index.php
        $content = file_get_contents(path_join(LT_ROOT, ['app', 'controller', 'Index.php']));
        str_replace_batch([
            '{adminUrl}' => '/admin/index.html'
        ], $content);
        file_put_contents(path_join(LT_ROOT, ['app', 'controller', 'Index.php']), $content);
    }

    str_replace_batch([
        '{DOMAIN}' => $domain,
        '{DB_HOST}' => gp('db_host'),
        '{DB_NAME}' => gp('db_name'),
        '{DB_USER}' => gp('db_user'),
        '{DB_PASS}' => gp('db_pass'),
        '{DB_PORT}' => gp('db_port'),
        '{DB_PREFIX}' => gp('db_prefix'),
        '{RD_HOST}' => gp('rd_host'),
        '{RD_PORT}' => gp('rd_port'),
        '{RD_PASS}' => gp('rd_pass'),
        '{MAIN_DOMAIN}' => gp('domain'),
        '{API_DOMAIN}' => gp('api_domain'),
        '{ADMIN_DOMAIN}' => gp('admin_domain'),
        '{ADMINAPI_DOMAIN}' => gp('adminapi_domain'),
        '{STATIC_DOMAIN}' => gp('static_domain'),
        '{DEBUG}' => gp('debug', 'intval|bool2str', 'false'),
        '{TRACE}' => gp('trace', 'intval|bool2str', 'false'),
    ], $env);
    file_put_contents(path_join(LT_ROOT, ['.env']), $env);
    file_put_contents(path_join(LT_ROOT, ['config', 'install.lock']), '');
    if (gp('fresh_install', 'intval|bool2str', 'false') == 'true')
        exec('php ' . path_join(LT_ROOT, ['think']) . ' migrate:rollback');
    exec('php ' . path_join(LT_ROOT, ['think']) . ' migrate:run');
    del_dir(path_join(LT_ROOT, ['runtime', 'cache']));
    del_dir(path_join(LT_ROOT, ['runtime', 'log']));
    del_dir(path_join(LT_ROOT, ['runtime', 'session']));
    rename(__FILE__, path_join(LT_ROOT, ['install.php.bak']));

    sleep(1);
    json(['code' => 1, 'msg' => '安装成功']);
}

$host = $_SERVER['HTTP_HOST'];
$scheme = $_SERVER['REQUEST_SCHEME'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/static/component/layui/css/layui.css">
    <script src="/static/component/layui/layui.js"></script>
    <script src="/static/component/jquery_3.3.1.js"></script>
    <style>
        body {
            background-color: #f0f0f0;
        }

        .layui-form-label.required::after {
            content: '*';
            color: #f00;
        }

        .invisible {
            display: none;
        }
    </style>
    <title>安装Laytp</title>
</head>

<body>

    <div class="layui-container" style="margin: 0 auto; padding: 8px;">
        <div class="layui-card">
            <div class="layui-card-header">安装向导</div>
            <div class="layui-card-body">

                <div class="layui-row">
                    <form class="layui-form" action="">
                        <div class="layui-col-md12">
                            <fieldset class="layui-elem-field">
                                <legend>基础配置</legend>
                                <div style="padding: 12px; margin-left: 12px;">
                                    <div><text style="color: #f00;">*</text>号为必填项</div>
                                </div>
                                <div class="layui-field-box">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">域名</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="domain" required lay-verify="required"
                                                   placeholder="请输入主域名"
                                                   value="<?php echo ($scheme) . '://'; ?><?php echo ($host); ?>"
                                                   autocomplete="off" class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">全新安装</label>
                                        <div class="layui-input-block">
                                            <input type="radio" lay-filter="fresh_install" name="fresh_install"
                                                   value="1" title="是" checked>
                                            <input type="radio" lay-filter="fresh_install" name="fresh_install"
                                                   value="0" title="否">
                                        </div>
                                        <div class="layui-form-mid layui-word-aux">全新安装将会重建数据库，请慎重</div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">APP_DEBUG</label>
                                        <div class="layui-input-block">
                                            <input type="radio" lay-filter="debug" name="debug" value="1" title="打开"
                                                   checked>
                                            <input type="radio" lay-filter="debug" name="debug" value="0" title="关闭">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">APP_TRACE</label>
                                        <div class="layui-input-block">
                                            <input type="radio" lay-filter="trace" name="trace" value="1" title="打开"
                                                   checked>
                                            <input type="radio" lay-filter="trace" name="trace" value="0" title="关闭">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">域名模式</label>
                                        <div class="layui-input-block">
                                            <input type="radio" lay-filter="domain_mode" name="domain_mode" value="1"
                                                   title="单域名" checked>
                                            <input type="radio" lay-filter="domain_mode" name="domain_mode" value="2"
                                                   title="多域名">
                                        </div>
                                    </div>
                                    <div id="domain-mode-field" class="invisible">
                                        <div class="layui-form-item">
                                            <label class="layui-form-label required">后台域名</label>
                                            <div class="layui-input-block">
                                                <input type="text" name="admin_domain" required lay-verify="required"
                                                       placeholder="请输入后台域名"
                                                       value="<?php echo ($scheme) . '://'; ?>admin.<?php echo ($host); ?>"
                                                       autocomplete="off" class="layui-input">
                                            </div>
                                        </div>
                                        <div class="layui-form-item">
                                            <label class="layui-form-label required">后台api域名</label>
                                            <div class="layui-input-block">
                                                <input type="text" name="adminapi_domain" required lay-verify="required"
                                                       placeholder="请输入后台api域名"
                                                       value="<?php echo ($scheme) . '://'; ?>adminapi.<?php echo ($host); ?>"
                                                       autocomplete="off" class="layui-input">
                                            </div>
                                        </div>
                                        <div class="layui-form-item">
                                            <label class="layui-form-label required">静态资源域名</label>
                                            <div class="layui-input-block">
                                                <input type="text" name="static_domain" required lay-verify="required"
                                                       placeholder="请输入静态资源域名"
                                                       value="<?php echo ($scheme) . '://'; ?>static.<?php echo ($host); ?>"
                                                       autocomplete="off" class="layui-input">
                                            </div>
                                        </div>
                                        <div class="layui-form-item">
                                            <label class="layui-form-label required">前端api域名</label>
                                            <div class="layui-input-block">
                                                <input type="text" name="api_domain" required lay-verify="required"
                                                       placeholder="请输入前端api域名"
                                                       value="<?php echo ($scheme) . '://'; ?>api.<?php echo ($host); ?>"
                                                       autocomplete="off" class="layui-input">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>

                        <div class="layui-col-md12">
                            <fieldset class="layui-elem-field">
                                <legend>数据库配置</legend>
                                <div style="padding: 12px; margin-left: 12px;">
                                    <div><text style="color: #f00;">*</text>号为必填项</div>
                                </div>
                                <div class="layui-field-box">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库地址</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_host" required lay-verify="required"
                                                   placeholder="请输入数据库地址" value="localhost" autocomplete="off"
                                                   class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库名称</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_name" required lay-verify="required"
                                                   placeholder="请输入数据库名称" value="laytp" autocomplete="off"
                                                   class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库前缀</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_prefix" required lay-verify="required"
                                                   placeholder="请输入数据库前缀" value="lt_" autocomplete="off"
                                                   class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库端口</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_port" required lay-verify="required"
                                                   placeholder="请输入数据库端口" value="3306" autocomplete="off"
                                                   class="layui-input">
                                            <div class="layui-form-mid layui-word-aux">默认3306</div>
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库用户</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_user" required lay-verify="required"
                                                   placeholder="请输入数据库用户名" value="root" autocomplete="off"
                                                   class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label required">数据库密码</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="db_pass" required placeholder="请输入数据库密码"
                                                   autocomplete="off" class="layui-input">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>

                        <div class="layui-col-md12">
                            <fieldset class="layui-elem-field">
                                <legend>Redis配置</legend>
                                <div style="padding: 12px; margin-left: 12px;">
                                    <div>如果你使用Redis，则填写下面的表单，每一项都要填</div>
                                </div>
                                <div class="layui-field-box">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">数据库地址</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="rd_host" placeholder="请输入数据库地址" value="localhost"
                                                   autocomplete="off" class="layui-input">
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">数据库端口</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="rd_port" placeholder="请输入数据库端口" value="6379"
                                                   autocomplete="off" class="layui-input">
                                            <div class="layui-form-mid layui-word-aux">默认6379</div>
                                        </div>
                                    </div>
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">数据库密码</label>
                                        <div class="layui-input-block">
                                            <input type="text" name="rd_pass" placeholder="请输入数据库密码" autocomplete="off"
                                                   class="layui-input">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>

                        <div class="layui-col-md12">
                            <button class="layui-btn" type="button" lay-submit lay-filter="form">安装</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        layui.use(['form', 'layer'], function () {
            var form = layui.form,
                layer = layui.layer;

            form.on('radio(domain_mode)', ev => {
                switch (ev.value) {
                    case '1':
                        $('#domain-mode-field').addClass('invisible');
                        break;

                    case '2':
                        $('#domain-mode-field').removeClass('invisible');
                        break;
                }
            });

            form.on('submit(form)', ev => {
                layer.confirm('确定要开始安装吗？', (layero) => {
                    layer.close(layero);
                    let load = layer.load(1, {
                        shade: 0.5
                    });
                    $.ajax({
                        url: '',
                        data: {
                            ...ev.field,
                            install: 1,
                        },
                        dataType: 'json',
                        error: err => { console.error(err); layer.alert(err.responseJSON.msg, { icon: 2, title: '错误' }) },
                        success: () => { window.location.href = ev.field.domain_mode == 1 ? '/' : ev.field.admin_domain },
                        complete: () => { layer.close(load) }
                    });
                });
            });

            form.render();
        });
    </script>
</body>

</html>