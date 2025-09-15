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
namespace app\validate\admin\lang\code;

use app\model\lang\LangType;
use think\Validate;

class GetLangJson extends Validate
{
    public $data = [];
    //数组顺序就是检测的顺序
    protected $rule = [
        'lang' => 'require|checkLang:'
    ];

    //定义内置方法检验失败后返回的字符
    protected $message = [
        'lang.require' => '语言包名称不能为空',
    ];

    protected function checkLang($lang, $rule, $data){
        $langTypeId = LangType::where([
            ['file_name', '=', $lang]
        ])->value('id');
        if(!$langTypeId){
            return '语言包不存在';
        }
        $this->data['langTypeId'] = $langTypeId;
        return true;
    }
}