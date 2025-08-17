<?php

namespace laytp\controller;

use app\middleware\admin\ActionLog;
use app\middleware\admin\Auth;
use app\service\admin\AuthServiceFacade;
use Closure;
use laytp\BaseController;

/**
 * 后台应用admin控制器基类
 * @package laytp\controller
 */
class Backend extends BaseController
{
    use \laytp\traits\Backend;

    protected $noNeedLogin = [];//无需登录，也无需鉴权的方法名列表，支持*通配符定义所有方法
    protected $noNeedAuth = [];//需要登录，但是无需鉴权的方法名列表，支持*通配符定义所有方法
    protected $hasSoftDel = 0;//当前访问的模型是否有软删除功能
    protected $orderRule = ['id' => 'desc'];//默认排序规则

    /**
     * 中间件
     * @var array
     */
    protected $middleware = [
        Auth::class,
        ActionLog::class,
    ];

    /**
     * 基类初始化方法
     */
    protected function initialize()
    {
        //将无需登录的方法名数组设置到权限服务中
        AuthServiceFacade::setNoNeedLogin($this->noNeedLogin);
        //将无需鉴权的方法名数组设置到权限服务中
        AuthServiceFacade::setNoNeedAuth($this->noNeedAuth);
        $this->_initialize();
    }

    //子类初始化
    protected function _initialize()
    {
    }

    //    /**
    //     * 生成查询条件
    //     *  post方式传递了search_param参数，就说明是进行筛选搜索
    //     *  search_param格式：
    //     *      search_param : {
    //     *          数据库字段 : {
    //     *              value : 值,
    //     *              condition : 搜索条件
    //     *          }
    //     *      }
    //     * @return array
    //     */
    //    public function buildSearchParams()
    //    {
    //        $where   = [];
    //        $whereOr = [];
    //        //传递了search_param就说明是进行搜索查询
    //        $searchParam = $this->request->param('search_param');
    //        if ($searchParam) {
    //            foreach ($searchParam as $field => $valueCondition) {
    //                if ($valueCondition['value'] !== '') {
    //                    $condition = trim(strtoupper($valueCondition['condition']));
    //                    switch ($condition) {
    //                        case '=':
    //                            $where[] = [$field, '=', $valueCondition['value']];
    //                            break;
    //                        case 'FIND_IN_SET':
    //                            $values = explode(',', $valueCondition['value']);
    //                            foreach ($values as $val) {
    //                                $whereOr[] = [$field, 'find in set', $val];
    //                            }
    //                            if ($whereOr) {
    //                                $where[] = function ($query) use ($whereOr) {
    //                                    $query->whereOr($whereOr);
    //                                };
    //                            }
    //                            break;
    //                        case 'LIKE':
    //                            $where[] = [$field, 'like', '%' . $valueCondition['value'] . '%'];
    //                            break;
    //                        case 'IN':
    //                            $where[] = [$field, 'in', $valueCondition['value']];
    //                            break;
    //                        case 'BETWEEN':
    //                            $arrBetween = explode(' - ', $valueCondition['value']);
    //                            $where[]    = [$field, 'between', $arrBetween[0] . ',' . $arrBetween[1]];
    //                            break;
    //                        case 'BETWEEN_STRTOTIME':
    //                            $arrBetween = explode(' - ', $valueCondition['value']);
    //                            $begin_time = strtotime($arrBetween[0]);
    //                            $end_time   = strtotime($arrBetween[1]);
    //                            $where[]    = [$field, 'between', $begin_time . ',' . $end_time];
    //                            break;
    //                        case '>':
    //                            $where[] = [$field, '>', $valueCondition['value']];
    //                            break;
    //                        case '>=':
    //                            $where[] = [$field, '>=', $valueCondition['value']];
    //                            break;
    //                        case '<':
    //                            $where[] = [$field, '<', $valueCondition['value']];
    //                            break;
    //                        case '<=':
    //                            $where[] = [$field, '<=', $valueCondition['value']];
    //                            break;
    //                        case '<>':
    //                        case '!=':
    //                            $where[] = [$field, '<>', $valueCondition['value']];
    //                            break;
    //                    }
    //                }
    //            }
    //        }
    //        return $where;
    //    }

    /*
     * 生成查询条件（兼容旧格式 + 新 DSL，支持任意嵌套 AND/OR）
     * post/get方式传递了search_param参数，就说明是进行筛选搜索
     *      search_param参数兼容老格式：{ field: { "value":"filed值", condition:"filed查询的条件" } }
     *      search_param参数新格式：{ logic: 'AND'|'OR', rules: [ {field,op,value} | {group:{...}} ] }
               新格式举例1：
                - 条件结果：(a=1 AND b>10) OR (c LIKE '%xxx%' AND d IN (2,3,4))
                - search_param参数内容：
                {
                    "logic": "OR",
                    "rules": [
                        {
                            "group": {
                                "logic": "AND",
                                "rules": [
                                    { "field": "a", "op": "=", "value": 1 },
                                    { "field": "b", "op": ">", "value": 10 }
                                    ]
                            }
                        },
                        {
                            "group": {
                                "logic": "AND",
                                "rules": [
                                    { "field": "c", "op": "LIKE", "value": "xxx" },
                                    { "field": "d", "op": "IN", "value": [2,3,4] }
                                ]
                            }
                        }
                    ]
                }
                新格式举例2：
                 - 条件结果：(x BETWEEN 1–5 OR y IS NULL) AND z NOT IN ('a','b')
                 - search_param参数内容：
                    {
                      "logic": "OR",
                      "rules": [
                        { "group": { "logic": "AND", "rules": [
                          { "field": "a", "op": "=", "value": 1 },
                          { "field": "b", "op": "=", "value": 2 }
                        ]}},
                        { "group": { "logic": "AND", "rules": [
                          { "field": "c", "op": "IN", "value": [3,4] },
                          { "field": "d", "op": "LIKE", "value": "x" }
                        ]}}
                      ]
                    }

     * @return array|Closure
     */
    public function buildSearchParams(): array|Closure
    {
        // ThinkPHP 建议用 /a 强制为数组
        $sp = $this->request->param('search_param/a', []);
        if (empty($sp))
            return [];

        // （可选）字段白名单，避免列名注入；在控制器里定义：
        // protected array $allowedSearchFields = ['id','username','status','created_at', ...];
        $allowed = property_exists($this, 'allowedSearchFields') ? (array)$this->allowedSearchFields : [];

        // 统一规范为 {logic, rules[]} 结构；自动兼容旧格式
        $group = $this->normalizeGroup($sp);
        if (!$group)
            return [];

        // 用闭包保证括号分组正确生成
        return function ($query) use ($group, $allowed) {
            $this->applyGroup($query, $group, $allowed);
        };
    }

    /**
     * 规范化为分组结构
     * - 新 DSL: {logic, rules[]} -> 原样返回（大小写规范化）
     * - 旧格式: { field: {value, condition} } -> 转为 {logic:'AND', rules:[...]}
     */
    protected function normalizeGroup(array $sp): ?array
    {
        // 新 DSL：含 logic & rules
        if (isset($sp['logic'], $sp['rules']) && is_array($sp['rules'])) {
            return [
                'logic' => strtoupper($sp['logic'] ?: 'AND'),
                'rules' => array_values($sp['rules']),
            ];
        }

        // 旧格式：{ field: {value, condition} }
        $rules = [];
        foreach ($sp as $field => $vc) {
            if (!is_array($vc))
                continue;
            $hasValueKey = array_key_exists('value', $vc);
            $val         = $hasValueKey ? $vc['value'] : null;
            $cond        = strtoupper(trim((string)($vc['condition'] ?? '=')));

            $needValue = !in_array($cond, ['IS NULL', 'IS NOT NULL'], true);
            if ($needValue && ($val === '' || $val === null))
                continue; // 保留 0

            $rules[] = [
                'field' => $field,
                'op'    => $cond,
                'value' => $val,
            ];
        }
        if (!$rules)
            return null;

        return ['logic' => 'AND', 'rules' => $rules];
    }

    /**
     * 递归应用一个分组 {logic, rules[]}
     */
    protected function applyGroup($query, array $group, array $allowed = []): void
    {
        $logic  = strtoupper($group['logic'] ?? 'AND');
        $method = $logic === 'OR' ? 'whereOr' : 'where';

        foreach ($group['rules'] as $rule) {
            // 子分组：{ group: {logic, rules[]} }
            if (isset($rule['group']) && is_array($rule['group'])) {
                $query->$method(function ($q) use ($rule, $allowed) {
                    $this->applyGroup($q, $rule['group'], $allowed);
                });
                continue;
            }

            // 叶子条件：{field, op, value}
            $field = $rule['field'] ?? null;
            $op    = strtoupper(trim((string)($rule['op'] ?? '=')));
            $val   = $rule['value'] ?? null;
            if (!$field)
                continue;
            if ($allowed && !in_array($field, $allowed, true))
                continue;

            $needValue = !in_array($op, ['IS NULL', 'IS NOT NULL'], true);
            if ($needValue && ($val === '' || $val === null))
                continue;

            switch ($op) {
                case '=':
                case '>':
                case '>=':
                case '<':
                case '<=':
                case '<>':
                case '!=':
                    $query->$method($field, $op === '!=' ? '<>' : $op, $val);
                    break;

                case 'LIKE':
                    $query->$method($field, 'like', '%' . $val . '%');
                    break;
                case 'NOT LIKE':
                    $query->$method($field, 'not like', '%' . $val . '%');
                    break;

                case 'IN':
                case 'NOT IN':
                    $arr = is_array($val) ? $val : explode(',', (string)$val);
                    $arr = array_values(array_filter(array_map('trim', $arr), static fn($v) => $v !== '' && $v !== null));
                    if ($arr)
                        $query->$method([$field, strtolower($op), $arr]);
                    break;

                case 'BETWEEN':
                    if (is_array($val) && count($val) >= 2) {
                        [$a, $b] = [$val[0], $val[1]];
                    } else {
                        [$a, $b] = array_map('trim', explode(' - ', (string)$val) + [null, null]);
                    }
                    if ($a !== null && $b !== null) {
                        $query->$method($field, 'between', [$a, $b]);
                    }
                    break;

                case 'BETWEEN_TIME': // 日期时间区间 -> 时间戳
                case 'BETWEEN_STRTOTIME':
                    if (is_array($val) && count($val) >= 2) {
                        [$s, $e] = [$val[0], $val[1]];
                    } else {
                        [$s, $e] = array_map('trim', explode(' - ', (string)$val) + [null, null]);
                    }
                    if ($s && $e) {
                        $begin = strtotime($s);
                        $end   = strtotime($e);
                        if ($begin !== false && $end !== false) {
                            if (!str_contains((string)$e, ':')) {
                                $end = strtotime(date('Y-m-d 23:59:59', $end));
                            }
                            if ($begin > $end) {
                                [$begin, $end] = [$end, $begin];
                            }
                            $query->$method($field, 'between', [$begin, $end]);
                        }
                    }
                    break;

                case 'FIND_IN_SET':
                    $vals = is_array($val) ? $val : explode(',', (string)$val);
                    $vals = array_values(array_filter(array_map('trim', $vals), static fn($v) => $v !== '' && $v !== null));
                    if ($vals) {
                        $query->$method(function ($q) use ($field, $vals) {
                            $or = [];
                            foreach ($vals as $v)
                                $or[] = [$field, 'find in set', $v];
                            $q->whereOr($or);
                        });
                    }
                    break;

                case 'IS NULL':
                    $this->applyNull($query, $method, $field, false);
                    break;
                case 'IS NOT NULL':
                    $this->applyNull($query, $method, $field, true);
                    break;

                default:
                    // 未识别操作符：忽略或记录日志
                    break;
            }
        }
    }

    /**
     * 兼容式应用 NULL 条件
     * @param \think\db\Query|\think\Model $query
     * @param string $method 'where' | 'whereOr'
     * @param string $field
     * @param bool $not true=IS NOT NULL, false=IS NULL
     */
    protected function applyNull($query, string $method, string $field, bool $not = false): void
    {
        $useOr = ($method === 'whereOr');

        // TP6：优先使用 whereNull / whereNotNull
        if (method_exists($query, 'whereNull') && method_exists($query, 'whereNotNull')) {
            if ($useOr) {
                $query->whereOr(function ($q) use ($field, $not) {
                    $not ? $q->whereNotNull($field) : $q->whereNull($field);
                });
            } else {
                $not ? $query->whereNotNull($field) : $query->whereNull($field);
            }
            return;
        }

        // 兼容：whereExp
        if (method_exists($query, 'whereExp')) {
            $expr = $not ? 'IS NOT NULL' : 'IS NULL';
            $query->$method(function ($q) use ($field, $expr) {
                $q->whereExp($field, $expr);
            });
            return;
        }

        // 最兜底（更老版本）：用 exp 写法
        $expr = $not ? 'IS NOT NULL' : 'IS NULL';
        $query->$method(function ($q) use ($field, $expr) {
            $q->where($field, 'exp', $expr);
        });
    }


    /**
     * 生成排序条件
     */
    public function buildOrder()
    {
        $order = $this->orderRule;
        //传递了order_param字段，就说明是进行排序搜索
        $orderParam = $this->request->param('order_param');
        if ($orderParam && $orderParam['field'] && in_array(strtolower($orderParam['type']), ['asc', 'desc'])) {
            if (isset($order[$orderParam['field']])) {
                $order[$orderParam['field']] = $orderParam['type'];
            } else {
                $order = array_merge([$orderParam['field'] => $orderParam['type']], $order);
            }
        }
        return $order;
    }

    /**
     * 获取已选中项
     */
    public function getSelectedData($data)
    {
        if (!$data)
            return [];

        $selectedVal = $this->request->param('selected');
        if (is_array($selectedVal) && $selectedVal) {
            $selectedField = $this->request->param('selectedField', 'id');
            $columns       = array_column($data, $selectedField);
            $selectedVal   = array_filter(array_unique(array_diff($selectedVal, $columns)));
            if ($selectedVal) {
                $selectedData = $this->model->where($selectedField, 'in', $selectedVal)->select()->toArray();
                $selectedData && $data = array_merge($data, $selectedData);
            }
        }
        return $data;
    }
}