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
namespace laytp\traits;

use laytp\library\CommonFun;
use laytp\library\Excel;
use think\facade\Config;
use app\helper\Db;

trait Backend
{
    /**
     * 列表
     * @return mixed
     */
    public function index()
    {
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
        return $this->success('数据获取成功', $data);
    }

    //查看详情
    public function info()
    {
        $id   = $this->request->param('id');
        $info = $this->model->find($id);
        return $this->success('数据获取成功', $info);
    }

    //添加
    public function add()
    {
        $post = CommonFun::filterPostData($this->request->post());
        try {
            if ($this->model->create($post)) {
                return $this->success('添加成功', $post);
            } else {
                return $this->error('操作失败');
            }
        } catch (\Exception $e) {
            return $this->exceptionError($e);
        }
    }

    //编辑
    public function edit()
    {
        $id   = $this->request->param('id');
        $info = $this->model->find($id);
        if (!$info) {
            return $this->error('ID参数错误');
        }
        $post = CommonFun::filterPostData($this->request->post());
        foreach ($post as $k => $v) {
            $info->$k = $v;
        }
        try {
            $updateRes = $info->save();
            if ($updateRes) {
                return $this->success('编辑成功');
            } else if ($updateRes === 0) {
                return $this->success('未做修改');
            } else if ($updateRes === null) {
                return $this->error('操作失败');
            }
        } catch (\Exception $e) {
            return $this->exceptionError($e);
        }
    }

    //删除
    public function del()
    {
        $ids = array_filter($this->request->post('ids'));
        if (!$ids) {
            return $this->error('参数ids不能为空');
        }
        try {
            if ($this->model->destroy($ids)) {
                return $this->success('数据删除成功');
            } else {
                return $this->error('数据删除失败');
            }
        } catch (\Exception $e) {
            return $this->exceptionError($e);
        }
    }

    //回收站
    public function recycle()
    {
        $where        = $this->buildSearchParams();
        $order        = $this->buildOrder();
        $data         = $this->model->onlyTrashed()->where($where)->order($order);
        $limit        = $this->request->param('limit', Config::get('paginate.limit'));
        $data         = $data->paginate($limit)->toArray();
        $data['data'] = $this->getSelectedData($data['data']);
        return $this->success('数据获取成功', $data);
    }

    //还原
    public function restore()
    {
        $where[] = ['id', 'in', $this->request->post('ids')];
        if ($this->model->restore($where)) {
            return $this->success('数据成功还原');
        } else {
            return $this->error('操作失败');
        }
    }

    //真实删除
    public function trueDel()
    {
        Db::startTrans();
        try {
            $ids = $this->request->post('ids');
            $res = $this->model->onlyTrashed()->where('id', 'in', $ids)->select();
            foreach ($res as $key => $item) {
                $delRes = $item->force()->delete();
                if (!$delRes) throw new \Exception('删除失败');
            }

            Db::commit();
            return $this->success('数据已经彻底删除');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('数据库异常，操作失败');
        }
    }

    /**
     * 导出
     * 封装的Excel服务，基于OpenSpout v4.31.0，导出方法是流式返回的，无需手动return，Excel::export()方法支持很多参数，具体请查看Excel服务类
     * 前端调用时，要使用单独封装的facade.fetchDownload方法，避免使用facade.ajax方法，因为要独立使用浏览器原生的fetch方法，不能使用JQuery的ajax方法
     * @return void
     */
    public function export()
    {
        Excel::export($this->model::class);
    }

    public function import()
    {
        $file = $this->request->file('laytpUploadFile');
        $res = Excel::import($file, $this->model::class);
        return $this->success('导入成功', $res);
    }
}