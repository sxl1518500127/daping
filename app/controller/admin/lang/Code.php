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
namespace app\controller\admin\lang;

use app\model\lang\LangCode;
use app\model\lang\LangType;
use app\service\ConfServiceFacade;
use app\service\LangServiceFacade;
use app\service\TranslateServiceFacade;
use laytp\controller\Backend;
use think\facade\Config;
use app\helper\Db;

/**
 * 语言详情
 */
class Code extends Backend
{

    /**
     * lang_code模型对象
     * @var \app\model\lang\LangCode
     */
    protected $model;
	protected $hasSoftDel=1;//是否拥有软删除功能

    protected $noNeedLogin = ['version', 'getLangCode']; // 无需登录即可请求的方法
    protected $noNeedAuth = ['index', 'info', 'translate', 'version', 'getLangCode', 'batchGenerateLang', 'clearCache']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new \app\model\lang\LangCode();
    }

    // 清空多语言的缓存
    public function clearCache()
    {
        // 重新设置语言包的缓存信息
        LangServiceFacade::updateAllCache();
        // 修改语言包版本号
        LangServiceFacade::setVersion();
        return $this->success('清除成功');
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
        return $this->success('数据获取成功', $data);
    }

    // 翻译，本接口无需鉴权，只要登录即可请求
    public function translate()
    {
        $keyCode = $this->request->param('key_code');
        $forceTranslate = $this->request->param('force_translate', 0);

        $langList = LangType::where([
            ['status', '=', 1]
        ])->select()->toArray();

        if(!$langList){
            return $this->error('没有需要翻译的语言，请到语言列表中启用语言');
        }

        $res = [];
        foreach($langList as $lang){
            $langArr = explode('-', $lang['file_name']);
            if(!$forceTranslate){
                // 查询出数据库已经有了的翻译结果，如果数据库有，就不请求翻译接口了
                $explain = LangCode::where([
                    ['type_id', '=', $lang['id']],
                    ['key_code', '=', $keyCode],
                ])->value('explain');

                if(!$explain){
                    $tempTranslateRes = TranslateServiceFacade::translateText("", $langArr[0], [$keyCode]);
                    $explain = $tempTranslateRes[0]['Translation'];
                }
            }else{
                $tempTranslateRes = TranslateServiceFacade::translateText("", $langArr[0], [$keyCode]);
                $explain = $tempTranslateRes[0]['Translation'];
            }

            $res[] = [
                'id' => $lang['id'],
                'name' => $lang['name'],
                'file_name' => $lang['file_name'],
                'text' => $keyCode,
                'translation_res' => $explain,
            ];
        }

//        $resJson = ' [
//        {
//            "id": 1,
//            "name": "中文",
//            "file_name": "zh-CN",
//            "text": "获取成功",
//            "translation_res": "获取成功"
//        },
//        {
//            "id": 2,
//            "name": "English",
//            "file_name": "en-US",
//            "text": "获取成功",
//            "translation_res": "Get success"
//        },
//        {
//            "id": 10,
//            "name": "ViệtName",
//            "file_name": "vi-VN",
//            "text": "获取成功",
//            "translation_res": "Thành công"
//        }
//    ]';
//
//        $res = json_decode($resJson, true);

        return $this->success('获取成功', $res);
    }

    //查看详情
    public function info()
    {
        $id   = $this->request->param('id');
        $info = $this->model->find($id);
        return $this->success('数据获取成功', $info);
    }

    // 编辑获取数据
    public function editInfo()
    {
        $id   = $this->request->param('id');
        $codeInfo = $this->model->where('id', $id)->find()->toArray();
        $langCodeList = $this->model->where([
            ['key_code', '=', $codeInfo['key_code']]
        ])->with(['type'])->select()->toArray();
        return $this->success('数据获取成功', [
            'key_code' => $codeInfo['key_code'],
            'app_tag' => $codeInfo['app_tag'],
            'langCodeList' => $langCodeList,
        ]);
    }

    // 设置语言包
    public function setLang()
    {
        $param = $this->request->param();
        Db::startTrans();
        try{
            // 设置语言包
            LangServiceFacade::setLang($param);
            // 重新设置语言包的缓存信息
            LangServiceFacade::updateAllCache();
            // 修改语言包版本号
            LangServiceFacade::setVersion();
            Db::commit();
            return $this->success('添加成功');
        }catch (\Exception $e){
            Db::rollback();
            return $this->exceptionError($e);
        }
    }

    //获取语言包的数据，提供给后台界面调用
    public function getLangCode(){
        return $this->success('数据获取成功', LangServiceFacade::getAppTagCache(1));
    }

    /**
     * 获取语言包版本号，提供给后台界面调用
     * @return false|string|\think\response\Json
     */
    public function version(){
        return $this->success('获取语言包版本号成功', [
            'version' => LangServiceFacade::getVersion()
        ]);
    }
    
    //回收站
    public function recycle(){
        $where = $this->buildSearchParams();
        $order = $this->buildOrder();
        $limit = $this->request->param('limit', 10);
        $data  = $this->model->onlyTrashed()
                 ->with(['type'])
                 ->order($order)->where($where)->paginate($limit)->toArray();
        return $this->success('数据获取成功', $data);
    }

    //批量生成语言包接口
    public function batchGenerateLang(){
        $langAbility = ConfServiceFacade::get('lang.ability.autoCreateApiLanguagePack');
        if($langAbility == 1){
            $params = $this->request->param();
            if(!isset($params['langKeyCodeArr'])){
                return $this->error('没有要生成的语言包');
            }
            $res = LangServiceFacade::batchGenerate($params);
            if($res){
                return $this->success('语言包已自动生成', $params);
            }else{
                return $this->error(LangServiceFacade::getError());
            }
        }else{
            return $this->error('自动生成语言包已关闭');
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
                // 更新所有语言包的缓存信息
                LangServiceFacade::updateAllCache();
                // 修改语言包版本号
                LangServiceFacade::setVersion();
                return $this->success('数据删除成功');
            } else {
                return $this->error('数据删除失败');
            }
        } catch (\Exception $e) {
            return $this->exceptionError($e);
        }
    }

    //还原
    public function restore()
    {
        $where[] = ['id', 'in', $this->request->post('ids')];
        if ($this->model->restore($where)) {
            // 更新所有语言包的缓存信息
            LangServiceFacade::updateAllCache();
            // 修改语言包版本号
            LangServiceFacade::setVersion();
            return $this->success('数据成功还原');
        } else {
            return $this->error('操作失败');
        }
    }
}