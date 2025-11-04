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

namespace app\service\api;

use laytp\library\Str;
use laytp\library\Token;
use laytp\traits\Error;
use laytp\library\Random;

/**
 * Api用户服务实现者
 * @package app\api\service
 */
class Member
{
    use Error;

    protected $_member = null;//实例化的用户对象
    protected $_token = null;//用户登录凭证,token
    protected $_isLogin = null;//当前用户是否登录
    protected $memberModel = null;//用户数据模型
    protected $allowFields = ['id', 'email', 'nickname', 'avatar'];
    protected $tokenKeepTime = 10 * 365 * 24 * 60 * 60;//Token默认有效时长,单位秒,365天

    /**
     * 初始化
     * @param $token
     * @return bool
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function init($token)
    {
        if (!$token) {
            $this->setError('token不能为空，请重新登录');
            return false;
        }

        $data = Token::get($token);
        if (!$data) {
            $this->setError('token无效，请重新登录');
            return false;
        }

        $memberId = intval($data['member_id']);
        if ($memberId > 0) {
            $member = \app\model\Member::find($memberId);
            if (!$member) {
                $this->setError('账号不存在，请重新登录');
                return false;
            }
            //用户状态 1正常 2锁定
            if ($member['status'] != 1) {
                $this->setError('账号被锁定，请联系管理员');
                return false;
            }
            $this->_member  = $member;
            $this->_isLogin = true;
            $this->_token   = $token;
            return true;
        } else {
            $this->setError('账号不存在，请重新登录');
            return false;
        }
    }

    /**
     * 邮箱+密码注册登录
     * @param $params
     * @return bool
     */
    public function emailRegLogin($params)
    {
        try {
            $member = \app\model\Member::where('email', '=', $params['email'])->find();
            if (!$member) {
                $data = [
                    'email'      => $params['email'],
                    'password'   => Str::createPassword($params['password']),
                    'status'     => 1,
                    'login_time' => date('Y-m-d H:i:s'),
                    'login_ip'   => request()->ip(),
                ];

                $member        = \app\model\Member::create($data);
                $this->_member = \app\model\Member::find($member->id);
            } else {
                $this->_member = $member;
            }

            //设置Token
            $this->_token = Random::uuid();
            Token::set($this->_token, $member->id, $this->tokenKeepTime);
            return true;
        } catch (\Exception $e) {
            $this->setError('操作异常');
            return false;
        }
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        if (!$this->_isLogin) {
            $this->setError('你没有登录');
            return false;
        }
        //设置登录标识
        $this->_isLogin = false;
        //删除Token
        Token::delete($this->_token);
        return true;
    }

    /**
     * 兼容调用member模型的属性
     *
     * @param string $name
     * @return mixed
     */
    public function __get($name)
    {
        return $this->_member ? $this->_member->$name : null;
    }

    /**
     * 获取登录用户信息
     */
    public function getMemberInfo()
    {
        $data        = $this->_member->toArray();
        $allowFields = $this->getAllowFields();
        $memberInfo  = array_intersect_key($data, array_flip($allowFields));
        $memberInfo  = array_merge($memberInfo, ['token' => $this->_token]);
        return $memberInfo;
    }

    /**
     * 获取允许输出的字段
     * @return array
     */
    public function getAllowFields()
    {
        return $this->allowFields;
    }

    public function getMemberId()
    {
        if ($this->_isLogin) {
            return $this->_member->id;
        } else {
            return 0;
        }
    }

    /**
     * 获取Member模型
     * @return Member
     */
    public function getMember()
    {
        return $this->_member;
    }

    /**
     * 判断是否登录
     * @return boolean
     */
    public function isLogin()
    {
        if ($this->_isLogin) {
            return true;
        }
        return false;
    }

    /**
     * 获取当前Token
     * @return string
     */
    public function getToken()
    {
        return $this->_token;
    }

    /**
     * 获取当前Token
     * @return string
     */
    public function getTokenKeepTime()
    {
        return $this->tokenKeepTime;
    }
}