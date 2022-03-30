<?php

namespace plugin\qiniu_kodo\service;

use app\service\ConfServiceFacade;
use laytp\traits\Error;
use Qiniu\Auth;
use Qiniu\Storage\UploadManager;

/**
 * Class Kodo
 * @package plugin\qiniu\service
 */

class Kodo
{
    use Error;

    protected static $instance;

    /**
     * 单例
     * @return static
     */
    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new static();
        }
        return self::$instance;
    }

    /**
     * 初始化七牛云
     * @return bool
     */

    public function init()
    {
        if (ConfServiceFacade::get('qiniuKodo.conf.switch') != 1) {
            throw new \Exception('未开启七牛云KODO存储，请到七牛云KODO配置中开启');
        }
        $accessKey = ConfServiceFacade::get('qiniuKodo.conf.accessKeyID');
        if (!$accessKey) {
            throw new \Exception('初始化失败，请先配置七牛云的accessKeyID');
        }
        $secretKey = ConfServiceFacade::get('qiniuKodo.conf.secretKey');
        if (!$secretKey) {
            throw new \Exception('初始化失败，请先配置七牛云的secretKey');
        }
        $bucket = ConfServiceFacade::get('qiniuKodo.conf.bucket');
        if (!$bucket) {
            throw new \Exception('初始化失败，请先配置七牛云的bucket置');
        }
        $domain = ConfServiceFacade::get('qiniuKodo.conf.domain');
        if (!$domain) {
            throw new \Exception('初始化失败，请先配置七牛云的domain');
        }
        return [
            'accessKey' => $accessKey,
            'secretKey' => $secretKey,
            'bucket' => $bucket,
            'domain' => $domain,
        ];
    }

    /**
     * 上传文件
     * @param $localFileName
     * @param $saveFileName
     * @param $config
     * @return bool
     * @throws Exception
     */

    public function upload($localFileName, $saveFileName, $config)
    {
        try {
            $init = $this->init();
            $client = new Auth($init['accessKey'], $init['secretKey']);
            $token = $client->uploadToken($init['bucket']);
            $uploadMgr = new UploadManager();
            list($ret, $err) = $uploadMgr->putFile($token, $saveFileName, $localFileName);
            if ($err !== null) {
                $this->setError('上传失败，' . $err);
                return false;
            } else {
                return $init['domain'] . '/' . $saveFileName;
            }
        } catch (\Exception $e) {
            $this->setError('上传失败，' . $e->getMessage());
            return false;
        }
    }

    /**
     * 删除七牛云上的文件
     * @param $config
     * @return bool
     */

    public function del($path)
    {
        try {
            $init = $this->init();
            $file = parse_url($path);
            $filename = preg_replace('/^\//', '', $file['path']);
            $auth = new Auth($init['accessKey'], $init['secretKey']);
            $bucketManager = new \Qiniu\Storage\BucketManager($auth);
            return $bucketManager->delete($init['bucket'], $filename);
        } catch (\Exception $e) {
            $this->setError($e->getMessage());
        }
    }

    /**
     * 客户端获取上传凭证token，然后由客户端JS-SDK将文件上传到七牛云KODO
     * @param $config
     * @return bool
     */

    public function token($config)
    {
        try {
            $init = $this->init();
            $client = new Auth($init['accessKey'], $init['secretKey']);
            $token = $client->uploadToken($init['bucket']);
            if ($token) {
                return $token;
            } else {
                $this->setError('七牛云上传凭证Token获取失败');
                return false;
            }
        } catch (\Exception $e) {
            $this->setError($e->getMessage());
            return false;
        }
    }
}
