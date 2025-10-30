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
namespace app\controller\admin;

use app\service\admin\UserServiceFacade;
use app\service\ConfServiceFacade;
use laytp\library\UploadDomain;
use plugin\ali_oss\service\Oss;
use plugin\qiniu_kodo\service\Kodo;
use laytp\controller\Backend;
use think\facade\Env;
use think\facade\Filesystem;
use think\File;

class Common extends Backend
{
    protected $noNeedAuth  = ['*'];
    protected $noNeedLogin = ['getLoginNeedCaptchaConf'];

    /**
     * 获取静态资源版本号
     *  静态资源版本号三个地方需要一致，这个前提条件很重要
     *      /public/admin/index.html localStorage.setItem("version","4.0.0.Release");//静态资源版本号
     *      /public/admin/login.html localStorage.setItem("version","4.0.0.Release");//静态资源版本号
     *      /app/controller/admin/Common.php getStaticVersion方法返回的version值
     *  本接口的作用：
     *      程序员修改了js文件，css文件时，需要修改静态资源版本号，否则浏览器会缓存旧文件
     *      哪怕三处地方都修改了，前端用户生效最新的静态资源的前提是，需要刷新整个页面
     *      对于正在使用后台的用户，在没有刷新整个页面时，不会获取最新的静态资源
     *      为了能让正在使用后台的用户能及时刷新页面运行最新的静态资源代码，这里提供获取静态资源版本号的接口
     *      前端代码什么时机会请求此接口：
     *          - 一开始想的是，前端循环请求此接口，发现与本地版本号不一致就弹窗刷新，但是循环请求此接口会影响开发体验，因为循环请求接口在F12的调试工具里面会不断展示AJAX请求
     *          - 优化解决方案（一）：这个方案废弃，废弃时间 2025-10-31 04:00:28，
     *              - facade.ajax函数执行完成会请求此接口，实际请求方法，facade.getStaticVersion()
     *              - 数据表格渲染完成，会请求此接口
     *          - 优化解决方案（二）：
     *               - 每次点击菜单时，会请求此接口
     * @return bool|string|\think\response\Json
     */
    public function getStaticVersion()
    {
        return $this->success('获取成功', ['version' => ConfServiceFacade::get('system.basic.adminStaticVersion', '4.0.0.Release')]);
    }

    /**
     * 获取登录后台是否需要验证码的配置
     * 这个接口是后台登录界面使用的，给这个接口独立的访问权限，无需登录，无需鉴权
     */
    public function getLoginNeedCaptchaConf()
    {
        return $this->success('获取成功', ConfServiceFacade::get('system.basic.loginNeedCaptcha', 0));
    }

    //上传接口
    public function upload()
    {
        try {
            $defaultType = ConfServiceFacade::get('system.upload.defaultType', 'local');
            $uploadType  = $this->request->param('upload_type', 'default');
            if ($uploadType == 'default') $uploadType = $defaultType;
            if (!in_array($uploadType, ['local', 'ali-oss', 'qiniu-kodo'])) {
                return $this->error($uploadType . '上传方式未定义');
            }
            $file = $this->request->file('laytpUploadFile'); // 获取上传的文件
            if (!$file) {
                return $this->error('上传失败，请选择需要上传的文件');
            }
            $fileExt      = strtolower($file->getOriginalExtension());
            $uploadDomain = new UploadDomain();
            if (!$uploadDomain->check($file->getOriginalName(), $file->getSize(), $fileExt, $file->getMime())) {
                return $this->error($uploadDomain->getError());
            }
            $saveName = date("Ymd") . "/" . md5(uniqid(mt_rand())) . ".{$fileExt}";
            /**
             * 不能以斜杆开头
             *  - 因为OSS存储时，不允许以/开头
             */
            $uploadDir = $this->request->param('dir', '');
            $object    = $uploadDir ? $uploadDir . '/' . $saveName : $saveName;//设置了上传目录的上传文件名
            $filePath  = $object; //保存到lt_files中的path

            //如果上传的是图片，验证图片的宽和高
            $accept = $this->request->param('accept');
            if ($accept == "image") {
                $width  = $this->request->param('width');
                $height = $this->request->param('height');
                if ($width || $height) {
                    $imageInfo = getimagesize($file->getFileInfo());
                    if (($width && $imageInfo[0] > $width) || ($height && $imageInfo[1] > $height)) {
                        return $this->error('上传失败，图片尺寸要求宽：' . $width . 'px，高：' . $height . 'px，实际上传文件[ ' . $file->getOriginalName() . ' ]的尺寸为宽' . $imageInfo[0] . 'px，高：' . $imageInfo[1] . 'px');
                    }
                }
            }

            $inputValue = "";
            //上传至七牛云
            if ($uploadType == 'qiniu-kodo') {
                if (ConfServiceFacade::get('plugin.qiniu_kodo.switch') != 1) {
                    return $this->error('未开启七牛云KODO存储，请到七牛云KODO配置中开启，如果未安装七牛云KODO存储插件，请先到插件市场进行安装');
                }
                $kodoConf = [
                    'accessKey' => ConfServiceFacade::get('plugin.qiniu_kodo.accessKey'),
                    'secretKey' => ConfServiceFacade::get('plugin.qiniu_kodo.secretKey'),
                    'bucket'    => ConfServiceFacade::get('plugin.qiniu_kodo.bucket'),
                    'domain'    => ConfServiceFacade::get('plugin.qiniu_kodo.domain'),
                ];
                $kodo     = Kodo::instance();
                $kodoRes  = $kodo->upload($file->getPathname(), $object, $kodoConf);
                if ($kodoRes) {
                    $inputValue = $kodoRes;
                } else {
                    return $this->error($kodo->getError());
                }
            }

            //上传至阿里云
            if ($uploadType == 'ali-oss') {
                if (ConfServiceFacade::get('plugin.ali_oss.switch') != 1) {
                    return $this->error('未开启阿里云OSS存储，请到阿里云OSS配置中开启');
                }
                $ossConf      = [
                    'accessKeyID'     => ConfServiceFacade::get('plugin.ali_oss.accessKeyID'),
                    'accessKeySecret' => ConfServiceFacade::get('plugin.ali_oss.accessKeySecret'),
                    'bucket'          => ConfServiceFacade::get('plugin.ali_oss.bucket'),
                    'endpoint'        => ConfServiceFacade::get('plugin.ali_oss.endpoint'),
                    'domain'          => ConfServiceFacade::get('plugin.ali_oss.domain'),
                ];
                $oss          = Oss::instance();
                $ossUploadRes = $oss->upload($file->getPathname(), $object, $ossConf);
                if ($ossUploadRes) {
                    $inputValue = $ossUploadRes;
                } else {
                    return $this->error($oss->getError());
                }
            }

            //本地上传
            if ($uploadType == 'local') {
                $uploadDir    = ltrim('/', $uploadDir);
                $saveName     = Filesystem::putFileAs('/' . $uploadDir, $file, '/' . $object);
                $filePath     = $saveName;
                $staticDomain = Env::get('domain.static');
                if ($staticDomain) {
                    $inputValue = $staticDomain . '/storage/' . $saveName;
                } else {
                    $inputValue = request()->domain() . '/static/storage/' . $saveName;
                }
            }

            //将inputValue存入lt_files表中
            $filesModel = new \app\model\Files();
            $fileId     = $filesModel->insertGetId([
                'category_id'          => 0,
                'name'                 => $file->getOriginalName(),
                'file_type'            => $this->request->param('accept'),
                'path'                 => $filePath,
                'upload_type'          => $uploadType,
                'size'                 => $file->getSize(),
                'ext'                  => $file->getExtension(),
                'create_admin_user_id' => UserServiceFacade::getUser()->id,
                'update_admin_user_id' => UserServiceFacade::getUser()->id,
                'create_time'          => date('Y-m-d H:i:s'),
                'update_time'          => date('Y-m-d H:i:s'),
            ]);

            return $this->success('上传成功', [
                'id'   => $fileId,
                'path' => $inputValue,
                'name' => $file->getOriginalName(),
            ]);
        } catch (\Exception $e) {
            return $this->exceptionError($e);
        }
    }

    // 获取阿里云sts的临时凭证，目前仅用于客户端直接上传到oss前获取到临时凭证进行上传
    public function aliSts()
    {
        if (ConfServiceFacade::get('plugin.ali_oss_sts.switch') != 1) {
            return $this->error('阿里云OSS存储的STS方式，请到阿里云STS配置中开启');
        }
        $uploadDomain = new UploadDomain();
        $fileName     = $this->request->param('name');
        $fileSize     = $this->request->param('size');
        $fileExt      = $this->request->param('ext');
        if (!$uploadDomain->check($fileName, $fileSize, $fileExt, '')) {
            return $this->error($uploadDomain->getError());
        }
        $stsConf = [
            'accessKeyID'     => ConfServiceFacade::get('plugin.ali_oss_sts.accessKeyID'),
            'accessKeySecret' => ConfServiceFacade::get('plugin.ali_oss_sts.accessKeySecret'),
            'ARN'             => ConfServiceFacade::get('plugin.ali_oss_sts.ARN'),
            'endpoint'        => ConfServiceFacade::get('plugin.ali_oss_sts.endpoint'),
            'domain'          => ConfServiceFacade::get('plugin.ali_oss_sts.domain'),
            'bucket'          => ConfServiceFacade::get('plugin.ali_oss_sts.bucket'),
        ];
        $oss     = Oss::instance();
        $sts     = $oss->sts($stsConf);
        $file    = new File('', false);

        if ($sts) {
            return $this->success('sts获取成功', [
                'sts'   => $sts,
                'path'  => str_replace('\\', '/', $file->hashName()) . $fileExt,
                'index' => $this->request->param('index'),
            ]);
        } else {
            return $this->error('sts获取失败，' . $oss->getError());
        }
    }

    // 获取kodo上传凭证token
    public function kodoToken()
    {
        if (ConfServiceFacade::get('plugin.qiniu_kodo.switch') != 1) {
            return $this->error('未开启七牛云KODO存储，请到七牛云KODO配置中开启');
        }
        $uploadDomain = new UploadDomain();
        $fileName     = $this->request->param('name');
        $fileSize     = $this->request->param('size');
        $fileExt      = $this->request->param('ext');
        if (!$uploadDomain->check($fileName, $fileSize, $fileExt, '')) {
            return $this->error($uploadDomain->getError());
        }
        $kodoConf = [
            'accessKey' => ConfServiceFacade::get('plugin.qiniu_kodo.accessKey'),
            'secretKey' => ConfServiceFacade::get('plugin.qiniu_kodo.secretKey'),
            'domain'    => ConfServiceFacade::get('plugin.qiniu_kodo.domain'),
            'bucket'    => ConfServiceFacade::get('plugin.qiniu_kodo.bucket'),
        ];
        $kodo     = Kodo::instance();
        $token    = $kodo->token($kodoConf);
        $file     = new File('', false);

        if ($token) {
            return $this->success('KodoToken获取成功', [
                'token'  => $token,
                'domain' => ConfServiceFacade::get('plugin.qiniu_kodo.domain'),
                'bucket' => ConfServiceFacade::get('plugin.qiniu_kodo.bucket'),
                'path'   => str_replace('\\', '/', $file->hashName()) . $fileExt,
                'index'  => $this->request->param('index'),
            ]);
        } else {
            return $this->error('KodoToken获取失败，' . $kodo->getError());
        }
    }

    //解锁屏幕
    function unLockScreen()
    {
        $password     = $this->request->post('password');
        $userId       = UserServiceFacade::getUser()->id;
        $passwordHash = User::where('id', '=', $userId)->value('password');
        if (!password_verify(md5($password), $passwordHash)) {
            return $this->error('解锁失败，密码错误');
        } else {
            return $this->success('解锁成功');
        }
    }
}
