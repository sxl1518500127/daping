<?php

namespace app\controller\admin\api;

use app\model\api\ApiLog;
use laytp\controller\Backend;

/**
 * Api请求日志
 */
class Log extends Backend
{

    /**
     * api_log模型对象
     * @var ApiLog
     */
    protected $model;
    protected $hasSoftDel = 0;//是否拥有软删除功能

    protected $noNeedLogin = []; // 无需登录即可请求的方法
    protected $noNeedAuth  = ['index', 'info']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new ApiLog();
    }

    //查看详情
    public function info()
    {
        $id   = $this->request->param('id');
        $info = $this->model->find($id);
        return $this->success(L('数据获取成功'), $info);
    }


}
