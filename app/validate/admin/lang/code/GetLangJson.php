<?php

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