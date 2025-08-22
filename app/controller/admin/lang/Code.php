<?php

namespace app\controller\admin\lang;

use app\model\lang\LangCode;
use app\model\lang\LangType;
use app\service\Translate;
use app\service\TranslateServiceFacade;
use app\validate\admin\lang\code\GetLangJson;
use laytp\controller\Backend;
use laytp\library\Random;
use think\facade\Cache;
use think\facade\Config;
use think\facade\Db;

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
    protected $noNeedAuth = ['index', 'info', 'translate', 'version', 'getLangCode', 'batchGenerateLang']; // 无需鉴权即可请求的方法

    public function _initialize()
    {
        $this->model = new \app\model\lang\LangCode();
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
            // 获取语言类型列表
            $langTypeList = LangType::where([
                ['status', '=', 1]
            ])->column('*', 'id');

            foreach($param['type_id'] as $id){
                // 查询一下是否已经有了
                $existId = $this->model->where([
                    ['type_id', '=', $id],
                    ['key_code', '=', $param['key_code']],
                    ['app_tag', '=', $param['app_tag']],
                ])->value('id');
                if($existId){
                    LangCode::update([
                        'remarks' => $param['remarks'][$id],
                        'explain' => $param['explain'][$id],
                    ],['id' => $existId]);
                }else{
                    LangCode::create([
                        'type_id' => $id,
                        'key_code' => $param['key_code'],
                        'remarks' => $param['remarks'][$id],
                        'explain' => $param['explain'][$id],
                        'app_tag' => $param['app_tag'],
                    ]);
                }

                // 重新设置语言包的缓存信息
                $langCodeList[$langTypeList[$id]['file_name']] = $this->model->where([
                    ['type_id', '=', $id],
                    ['app_tag', '=', $param['app_tag']],
                ])->column('explain', 'key_code');
                Cache::set('laytp_lang_code_' . $param['app_tag'], $langCodeList, 0);
            }

            // 修改语言包版本号
            Cache::set('laytp_lang_version', Random::uuid(), 0);
            Db::commit();
            return $this->success('添加成功');
        }catch (\Exception $e){
            Db::rollback();
            return $this->exceptionError($e);
        }
    }

    //获取语言包的数据，提供给后台界面调用
    public function getLangCode(){
        $params['lang'] = $this->request->param('lang');
        $validate = new GetLangJson();
        if(!$validate->check($params)){
            return $this->error($validate->getError());
        }
        $langCodeCache = Cache::get('laytp_lang_code_1');
        if($langCodeCache){
            return $this->success('数据获取成功', $langCodeCache);
        }else{
            $langCodeList[$params['lang']] = $this->model->where([
                ['type_id', '=', $validate->data['langTypeId']],
                ['app_tag', '=', 1],
            ])->column('explain', 'key_code');
            return $this->success('数据获取成功', $langCodeList);
        }
    }

    /**
     * 获取语言包版本号，提供给后台界面调用
     * @return false|string|\think\response\Json
     */
    public function version(){
        return $this->success('获取语言包版本号成功', [
            'version' => Cache::get('laytp_lang_version', '1.0.0')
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
        $params = $this->request->param();
    }
}