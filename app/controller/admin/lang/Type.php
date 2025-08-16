<?php

namespace app\controller\admin\lang;

use laytp\controller\Backend;
use think\facade\Config;
use laytp\library\CommonFun;

/**
 * 语言类型
 */
class Type extends Backend
{

    /**
     * lang_type模型对象
     * @var \app\model\lang\LangType
     */
    protected $model;
	protected $hasSoftDel=1;//是否拥有软删除功能

    protected $noNeedLogin = []; // 无需登录即可请求的方法
    protected $noNeedAuth = ['index', 'info']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new \app\model\lang\LangType();
    }

    
    //查看和搜索列表
    public function index(){
        $where  = $this->buildSearchParams();
        $order  = $this->buildOrder();
        $data   = $this->model->where($where)->order($order);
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

    

    

    
    //设置启用状态
    public function setStatus()
    {
        $id       = $this->request->post('id');
        $fieldVal = $this->request->post('field_val');
        $isRecycle = $this->request->post('is_recycle');
        $update['status'] = $fieldVal;
        try {
            if($isRecycle) {
                $updateRes = $this->model->onlyTrashed()->where('id', '=', $id)->update($update);
            } else {
                $updateRes = $this->model->where('id', '=', $id)->update($update);
            }
            if ($updateRes) {
                return $this->success(L('操作成功'));
            } else if ($updateRes === 0) {
                return $this->success(L('未作修改'));
            } else {
                return $this->error(L('操作失败'));
            }
        } catch (\Exception $e) {
            return $this->error(L('数据库异常，操作失败'));
        }
    }
		
    //设置是否默认
    public function setIsDefault()
    {
        $id       = $this->request->post('id');
        $fieldVal = $this->request->post('field_val');
        $isRecycle = $this->request->post('is_recycle');
        $update['is_default'] = $fieldVal;
        try {
            if($isRecycle) {
                $updateRes = $this->model->onlyTrashed()->where('id', '=', $id)->update($update);
            } else {
                $updateRes = $this->model->where('id', '=', $id)->update($update);
            }
            if ($updateRes) {
                return $this->success(L('操作成功'));
            } else if ($updateRes === 0) {
                return $this->success(L('未作修改'));
            } else {
                return $this->error(L('操作失败'));
            }
        } catch (\Exception $e) {
            return $this->error(L('数据库异常，操作失败'));
        }
    }
}
