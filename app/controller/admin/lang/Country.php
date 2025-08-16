<?php

namespace app\controller\admin\lang;

use laytp\controller\Backend;
use think\facade\Config;
use laytp\library\CommonFun;

/**
 * 地区列表
 */
class Country extends Backend
{

    /**
     * lang_country模型对象
     * @var \app\model\lang\LangCountry
     */
    protected $model;
	protected $hasSoftDel=0;//是否拥有软删除功能

    protected $noNeedLogin = []; // 无需登录即可请求的方法
    protected $noNeedAuth = ['index', 'info']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new \app\model\lang\LangCountry();
    }

    
    //查看和搜索列表
    public function index(){
        $where  = $this->buildSearchParams();
        $order  = $this->buildOrder();
        $data   = $this->model->where($where)->order($order)->with(['type']);
        $paging = $this->request->param('paging', false);
        if ($paging) {
            $limit        = $this->request->param('limit', Config::get('paginate.limit'));
            $data         = $data->paginate($limit)->toArray();
            $data['data'] = $this->getSelectedData($data['data']);
        } else {
            $data = $data->select()->toArray();
        }
        return $this->success(L('数据获取成功'), $data);
    }

    

    
    //查看详情
    public function info()
    {
        $id   = $this->request->param('id');
        $info = $this->model->find($id);
        return $this->success(L('数据获取成功'), $info);
    }

    

    
    //回收站
    public function recycle(){
        $where = $this->buildSearchParams();
        $order = $this->buildOrder();
        $limit = $this->request->param('limit', 10);
        $data  = $this->model->onlyTrashed()
                 ->with(['type'])
                 ->order($order)->where($where)->paginate($limit)->toArray();
        return $this->success(L('数据获取成功'), $data);
    }

    
}
