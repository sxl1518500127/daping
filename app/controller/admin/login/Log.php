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
namespace app\controller\admin\login;

use app\model\admin\login\AdminLoginLog;
use laytp\controller\Backend;
use think\facade\Config;

/**
 * 后台登录日志
 */
class Log extends Backend
{

    /**
     * admin_login_log模型对象
     * @var AdminLoginLog
     */
    protected $model;
    protected $hasSoftDel = 0;//是否拥有软删除功能

    protected $noNeedLogin = []; // 无需登录即可请求的方法
    protected $noNeedAuth  = ['index', 'info']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new AdminLoginLog();
    }


    //查看和搜索列表

    /**
     * @throws \think\db\exception\DbException
     */
    public function index()
    {
        $where        = $this->buildSearchParams();
        $order        = $this->buildOrder();
        $data         = $this->model->where($where)->order($order)->with(['adminUser']);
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
        $info = $this->model->with(['adminUser'])->find($id);
        return $this->success('数据获取成功', $info);
    }


    //回收站
    public function recycle()
    {
        $where = $this->buildSearchParams();
        $order = $this->buildOrder();
        $limit = $this->request->param('limit', Config::get('paginate.limit'));
        $data  = $this->model->onlyTrashed()
            ->where($where)
            ->with(['adminUser'])
            ->order($order)->paginate($limit)->toArray();
        return $this->success('数据获取成功', $data);
    }


}
