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

use app\model\admin\AdminRole;
use app\model\admin\menu\AdminMenuRole;
use app\model\admin\role\AdminRoleUser;
use laytp\controller\Backend;
use laytp\library\CommonFun;
use think\facade\Config;
use app\helper\Db;
use think\facade\Request;
use think\response\Json;

/**
 * 角色控制器
 */
class Role extends Backend
{
    protected $noNeedAuth = ['getMenuIds'];

    public $model;

    public function _initialize()
    {
        $this->model = new AdminRole();
    }

    /**
     * 列表
     *  all_data参数的值为true时，表示查询表中所有数据集，否则进行分页查询
     * @return false|string|Json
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

    /**
     * 添加，同时添加lt_plugin_core_role和lt_plugin_core_role_menu两个表的数据
     * @return Json
     */
    public function add()
    {
        Db::startTrans();
        try {
            $post     = CommonFun::filterPostData($this->request->post());
            $roleInfo = $this->model->getByName($post['name']);
            if ($roleInfo) throw new \Exception('角色名已存在');

            $menuIds = explode(',', $post['menu_ids']);
            unset($post['menu_ids']);
            $saveMenu = $this->model->save($post);
            if (!$saveMenu) throw new \Exception('保存角色基本信息失败');

            $saveAllData = [];
            foreach ($menuIds as $menu_id) {
                $saveAllData[] = [
                    'admin_role_id' => $this->model->id,
                    'admin_menu_id' => $menu_id,
                ];
            }
            $menu        = new AdminMenuRole();
            $saveAllMenu = $menu->saveAll($saveAllData);
            if (!$saveAllMenu) throw new \Exception('保存角色权限失败');

            Db::commit();
            return $this->success('操作成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('数据库异常，操作失败');
        }
    }

    /**
     * 编辑，同时编辑lt_plugin_core_role和lt_plugin_core_role_menu两个表的数据
     * @return bool|Json
     */
    public function edit()
    {
        $id = $this->request->param('id');

        $postData = Request::only(['id', 'name', 'menu_ids']);
        $post     = CommonFun::filterPostData($postData);

        $roleInfo = $this->model->getByName($post['name']);
        if ($roleInfo && ($roleInfo['id'] != $id)) {
            return $this->error('角色名已存在');
        }

        Db::startTrans();
        try {
            $menuIds = explode(',', $post['menu_ids']);
            unset($post['menu_ids']);
            $updateRes = $this->model->where('id', '=', $id)->update($post);
            if (!is_numeric($updateRes)) throw new \Exception('保存角色基本信息失败');

            $delRes = AdminMenuRole::where('admin_role_id', '=', $id)->delete();
            if (!is_numeric($delRes)) throw new \Exception('删除角色权限失败');

            $saveAllData = [];
            foreach ($menuIds as $menu_id) {
                $saveAllData[] = [
                    'admin_role_id' => $id,
                    'admin_menu_id' => $menu_id,
                ];
            }
            $menu = new AdminMenuRole();
            $menu->saveAll($saveAllData);

            Db::commit();
            return $this->success('操作成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('数据库异常，操作失败');
        }
    }

    /**
     * 真实删除
     *  lt_admin_role、lt_admin_menu_role、lt_admin_role_user三表数据都要真实删除
     * @return Json
     */
    public function trueDel()
    {
        $ids = $this->request->param('ids');
        Db::startTrans();
        try {
            $roles = $this->model->onlyTrashed()->where('id', 'in', $ids)->select();
            foreach ($roles as $key => $item) {
                $delRes = $item->force()->delete();
                if (!$delRes) throw new \Exception('角色删除失败');
            }
            $delRes = AdminMenuRole::where('admin_role_id', 'in', $ids)->delete();
            if (!is_numeric($delRes)) throw new \Exception('角色权限删除失败');

            $delRes = AdminRoleUser::where('admin_role_id', 'in', $ids)->delete();
            if (!is_numeric($delRes)) throw new \Exception('角色用户删除失败');

            Db::commit();
            return $this->success('操作成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->exceptionError($e);
        }
    }

    /**
     * 获取编辑页面权限设置应该选中的菜单id
     *  只能获取最低级别的菜单id，有子菜单的菜单id不能返回
     *  原因：比如tree.setChecked('auth_node',1);会选中整棵树，因为layui的树组件，模拟点击了树的首节点
     * @return false|string|Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getMenuIds()
    {
        $id   = $this->request->param('id');
        $auth = AdminMenuRole::where('admin_role_id', '=', $id)->column('admin_menu_id');
        return $this->success('数据获取成功', $auth);
    }
}
