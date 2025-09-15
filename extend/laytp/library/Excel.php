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

declare(strict_types=1);

namespace laytp\library;

use think\Model;
use app\helper\Db;
use think\db\Query;

// ===== OpenSpout v4.31.0 =====
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;

use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use OpenSpout\Writer\ODS\Writer  as OdsWriter;

use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Reader\ODS\Reader  as OdsReader;

// Row 兜底需要的 Cell 类型（防止部分子版本无 Row::fromValues）
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\BooleanCell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\DateIntervalCell;

/**
 * Excel 服务（适配 OpenSpout v4.31.0）
 *
 * - 单/多 Sheet 导出（CSV/XLSX/ODS），大数据量流式写入
 * - 导入（CSV/XLSX/ODS），可仅传表名/模型自动映射表头->字段并批量入库
 * - 表头自动：优先字段注释，缺省回退字段名
 * - 文件名自动：表注释（或表名） + 时间戳
 * - 自动调宽“时间类”列（匹配表头/字段名关键词）
 */
class Excel
{
    /** “时间类列”匹配关键词（表头或字段名包含其一即视为时间列） */
    private const TIME_HEADER_KEYWORDS = ['时间', '日期', 'time', 'date', 'created', 'updated', 'deleted', 'expire', 'expired', 'deadline'];
    /** 时间列默认宽度（Excel 宽度单位） */
    private const TIME_COL_DEFAULT_WIDTH = 20;
    /** 非时间列最小宽度（<=0 表示不设置） */
    private const MIN_COL_WIDTH = 0;

    /**
     * 通用导出（单 Sheet）
     *
     * @param string|Model  $modelOrTable  模型类名/模型实例/表名
     * @param array|null    $columns       列配置（null=自动）
     *   简写：['id'=>'ID','email'=>'邮箱']
     *   进阶：['created_at'=>['title'=>'创建时间','format'=>fn($v,$row)=>date('Y-m-d H:i:s',(int)$v)]]
     * @param string        $fileBaseName  为空则用表注释或表名
     * @param string        $type          csv|xlsx|ods（默认 xlsx）
     * @param callable|null $queryBuilder  fn(Query $q){ ... } 追加条件/排序
     * @param callable|null $rowFilter     fn(array $row):?array 逐行过滤；返回 null 跳过
     * @param array         $excludeFields 排除字段（默认 ['password']）
     * @param bool          $appendMissing 未在 $columns 声明的字段是否补齐（默认 true）
     * @param bool          $preferCommentWhenMissingTitle 标题缺失是否用注释兜底（默认 true）
     * @param array         $csvOptions    仅 CSV：['delimiter'=>',','enclosure'=>'"','bom'=>true,'flushThreshold'=>500]
     */
    public static function export(
        string|Model $modelOrTable,
        ?array $columns = null,
        string $fileBaseName = '',
        string $type = 'xlsx',
        ?callable $queryBuilder = null,
        ?callable $rowFilter = null,
        array $excludeFields = ['password'],
        bool $appendMissing = true,
        bool $preferCommentWhenMissingTitle = true,
        array $csvOptions = ['delimiter' => ',', 'enclosure' => '"', 'bom' => true, 'flushThreshold' => 500]
    ): void {
        // 基础查询 & 列
        [$table, $query] = self::makeBaseQuery($modelOrTable);
        [$finalCols, $fields, $headers] = self::makeColumns($table, $columns, $excludeFields, $appendMissing, $preferCommentWhenMissingTitle);

        $query->field($fields);
        if ($queryBuilder) $queryBuilder($query);
        if (!$query->getOptions('order') && in_array('id', $fields, true)) {
            $query->order('id', 'asc');
        }

        // 文件名：表注释(或表名) + 时间戳
        if ($fileBaseName === '') $fileBaseName = self::getTableComment($table);
        $ext = in_array(strtolower($type), ['xlsx','ods']) ? strtolower($type) : 'csv';
        $downloadName = self::buildDownloadName($fileBaseName === '' ? self::getTableComment($table) : $fileBaseName, $ext);

        // 输出并打开 writer
        self::prepareOutput();
        $writer = self::createWriter($ext, $csvOptions);
        $writer->openToBrowser($downloadName);

        // 表头
        if ($ext === 'csv') {
            $writer->addRow(self::rowFromArray($headers));
        } else {
            $headerStyle = new Style(['fontBold' => true]);
            $writer->addRow(self::rowFromArray($headers, $headerStyle));
            // 自动调宽（仅 xlsx/ods 有效）
            self::autoSetColumnWidths($writer->getCurrentSheet(), $headers, $fields);
        }

        // 数据（cursor 流式）
        foreach ($query->cursor() as $row) {
            $rowArr = $row instanceof Model ? $row->toArray() : (array)$row;
            if ($rowFilter) {
                $rowArr = $rowFilter($rowArr);
                if ($rowArr === null) continue;
            }
            $line = [];
            foreach ($finalCols as $field => $cfg) {
                $val = $rowArr[$field] ?? '';
                if (isset($cfg['format']) && is_callable($cfg['format'])) {
                    $val = $cfg['format']($val, $rowArr);
                }
                $line[] = (is_null($val) ? '' : (string)$val);
            }
            $writer->addRow(self::rowFromArray($line));
        }

        $writer->close();
        exit;
    }

    /**
     * 多 Sheet 导出（xlsx/ods）
     *
     * @param string|Model $modelOrTable 列元数据来源（读该表字段注释/顺序）
     * @param array        $sheets       形如：
     *   [
     *     ['name'=>'启用','queryBuilder'=>fn(Query $q)=>$q->where('status',1),'columns'=>[...]],
     *     ['name'=>'禁用','queryBuilder'=>fn(Query $q)=>$q->where('status',0)],
     *   ]
     * @param string       $fileBaseName 为空则用表注释
     * @param string       $type          xlsx|ods（默认 xlsx）
     */
    public static function exportMultiSheet(
        string|Model $modelOrTable,
        array $sheets,
        string $fileBaseName = '',
        string $type = 'xlsx',
        array $excludeFields = ['password'],
        bool $appendMissing = true,
        bool $preferCommentWhenMissingTitle = true
    ): void {
        $type = strtolower($type);
        if (!in_array($type, ['xlsx','ods'], true)) {
            throw new \InvalidArgumentException('exportMultiSheet 仅支持 xlsx/ods');
        }

        [$table, $baseQuery] = self::makeBaseQuery($modelOrTable);
        if ($fileBaseName === '') $fileBaseName = self::getTableComment($table);
        $downloadName = self::buildDownloadName($fileBaseName === '' ? self::getTableComment($table) : $fileBaseName, $type);

        self::prepareOutput();
        $writer = $type === 'xlsx' ? new XlsxWriter() : new OdsWriter();
        $writer->openToBrowser($downloadName);

        $headerStyle = new Style(['fontBold' => true]);

        foreach ($sheets as $i => $cfg) {
            $sheetName = self::sanitizeSheetName((string)($cfg['name'] ?? ('Sheet'.($i+1))));
            if ($i === 0) {
                $writer->getCurrentSheet()->setName($sheetName);
            } else {
                $writer->addNewSheetAndMakeItCurrent()->setName($sheetName);
            }

            /** @var Query $q */
            $q = clone $baseQuery;

            $columns = $cfg['columns'] ?? null;
            [$finalCols, $fields, $headers] = self::makeColumns($table, $columns, $excludeFields, $appendMissing, $preferCommentWhenMissingTitle);

            if (empty($cfg['queryBuilder']) || !is_callable($cfg['queryBuilder'])) {
                throw new \InvalidArgumentException("Sheet {$sheetName} 缺少 queryBuilder 回调");
            }
            $q->field($fields);
            ($cfg['queryBuilder'])($q);
            if (!$q->getOptions('order') && in_array('id', $fields, true)) {
                $q->order('id','asc');
            }

            $writer->addRow(self::rowFromArray($headers, $headerStyle));
            self::autoSetColumnWidths($writer->getCurrentSheet(), $headers, $fields);

            foreach ($q->cursor() as $row) {
                $rowArr = $row instanceof Model ? $row->toArray() : (array)$row;
                $line = [];
                foreach ($finalCols as $field => $c) {
                    $val = $rowArr[$field] ?? '';
                    if (isset($c['format']) && is_callable($c['format'])) {
                        $val = $c['format']($val, $rowArr);
                    }
                    $line[] = (is_null($val) ? '' : (string)$val);
                }
                $writer->addRow(self::rowFromArray($line));
            }
        }

        $writer->close();
        exit;
    }

    /**
     * 通用导入（首行表头=数据库字段名）
     *
     * @param string|\SplFileInfo     $filePathOrFile  本地路径或上传文件对象
     * @param string|Model|null       $target          表名/模型；为 null 则仅返回数据不入库
     * @param callable|null           $rowHandler      fn(array $row, int $index, array $raw): bool|array|null
     * @param array                   $options         ['start_row'=>2,'max_rows'=>0,'batch'=>0,'batchHandler'=>callable,'skip_empty'=>true]
     * @return array{count:int, collected:array}
     */
    public static function import(
        string|\SplFileInfo $filePathOrFile,
        string|Model|null $target = null,
        ?callable $rowHandler = null,
        array $options = []
    ): array {
        $opt = array_merge([
            'start_row'    => 2,
            'max_rows'     => 0,
            'batch'        => 0,
            'batchHandler' => null,
            'skip_empty'   => true,
        ], $options);

        [$filePath, $ext] = self::resolveFileAndType($filePathOrFile);
        $reader = self::createReader($ext);
        $reader->open($filePath);

        $count = 0;
        $collected = [];
        $batchBuffer = [];
        $batchIndex = 0;
        $insertedTotal = 0;           // ★ 新增：累计插入条数
        $debugMatched = [];           // ★ 调试：本次匹配到的字段
        $debugUnmatched = [];         // ★ 调试：首行未匹配的表头

        // 目标表元数据
        $targetTable = null;
        $dbMeta = null;
        if (is_string($target) || $target instanceof Model) {
            $targetTable = self::resolveTableName($target);
            $meta = Db::query('SHOW FULL COLUMNS FROM `' . str_replace('`','', $targetTable) . '`');
            $dbMeta = [];
            foreach ($meta as $col) {
                $field   = (string)($col['Field'] ?? '');
                if ($field === '') continue;
                $typeRaw = strtolower((string)($col['Type'] ?? ''));
                $comment = (string)($col['Comment'] ?? '');
                $dbMeta[$field] = [
                    'type'        => $typeRaw,
                    'comment'     => $comment,
                    'is_time_int' => self::isTimeIntField($field, $comment, $typeRaw),
                ];
            }
        }

        foreach ($reader->getSheetIterator() as $sheet) {
            $rowIndex  = 0;
            $headers   = [];
            $idx2field = [];

            // 小工具：清除 BOM/零宽字符
            $stripInvisibles = static function (string $s): string {
                return preg_replace('/[\x{FEFF}\x{200B}-\x{200D}\x{2060}]/u', '', $s) ?? $s;
            };

            // 大小写映射（不区分大小写）
            $dbLowerMap = [];
            if ($dbMeta) {
                foreach ($dbMeta as $f => $_) $dbLowerMap[strtolower($f)] = $f;
            }

            foreach ($sheet->getRowIterator() as $row) {
                $rowIndex++;
                /** @var \OpenSpout\Common\Entity\Row $row */
                $cells = $row->toArray();

                // 第一行：字段名
                if ($rowIndex === 1) {
                    $headers = array_map(fn($x) => trim((string)$x), $cells);

                    if ($targetTable) {
                        foreach ($headers as $i => $fieldRaw) {
                            if ($fieldRaw === '') continue;
                            $field = $stripInvisibles($fieldRaw);

                            // 1) 精确匹配
                            if (isset($dbMeta[$field])) {
                                $idx2field[$i] = $field;
                                $debugMatched[] = $field;
                                continue;
                            }
                            // 2) 不区分大小写
                            $fl = strtolower($field);
                            if (isset($dbLowerMap[$fl])) {
                                $idx2field[$i] = $dbLowerMap[$fl];
                                $debugMatched[] = $dbLowerMap[$fl];
                                continue;
                            }
                            // 3) 清理不可见字符后再试一次（避免 BOM 或零宽字符影响）
                            $field2 = $stripInvisibles($field);
                            $fl2 = strtolower($field2);
                            if ($field2 !== $field && isset($dbLowerMap[$fl2])) {
                                $idx2field[$i] = $dbLowerMap[$fl2];
                                $debugMatched[] = $dbLowerMap[$fl2];
                                continue;
                            }

                            // 未匹配
                            $debugUnmatched[] = $fieldRaw;
                        }
                    }
                    continue;
                }

                if ($rowIndex < max(2, (int)$opt['start_row'])) continue;
                if ($opt['skip_empty'] && self::isRowEmpty($cells)) continue;

                // 组装行为关联数组 + 整型时间字段转换
                if ($targetTable) {
                    $assoc = [];
                    foreach ($idx2field as $i => $field) {
                        $val = $cells[$i] ?? null;
                        if ($dbMeta[$field]['is_time_int']) {
                            $val = self::toUnixTimestamp($val);
                        }
                        $assoc[$field] = $val;
                    }
                } else {
                    $assoc = [];
                    foreach ($headers as $i => $field) {
                        if ($field === '') continue;
                        $assoc[$field] = $cells[$i] ?? null;
                    }
                }

                if (empty($assoc)) continue;

                if ($rowHandler) {
                    $res = $rowHandler($assoc, $count + 1, $cells);
                    if ($res === false || $res === null) {
                        // skip
                    } elseif (is_array($res)) {
                        $collected[] = $res;
                    }
                } elseif ($targetTable) {
                    $batchBuffer[] = $assoc;
                    if ($opt['batch'] > 0 && count($batchBuffer) >= $opt['batch']) {
                        $ret = Db::table($targetTable)->insertAll($batchBuffer);
                        $insertedTotal += (int)$ret;     // ★ 统计插入数量
                        $batchBuffer = []; $batchIndex++;
                    }
                } else {
                    $collected[] = $assoc;
                }

                $count++;
                if ($opt['max_rows'] > 0 && $count >= $opt['max_rows']) break 2;
            }
        }

        if ($targetTable && $batchBuffer) {
            $ret = Db::table($targetTable)->insertAll($batchBuffer);
            $insertedTotal += (int)$ret;              // ★ 统计插入数量
        } elseif ($opt['batch'] > 0 && $batchBuffer && is_callable($opt['batchHandler'])) {
            ($opt['batchHandler'])($batchBuffer, $batchIndex);
        }

        $reader->close();
        return [
            'count'             => $count,
            'inserted'          => $insertedTotal,    // ★ 实际入库条数
            'matched_fields'    => array_values(array_unique($debugMatched)),  // ★ 匹配到的字段
            'unmatched_headers' => array_values(array_unique($debugUnmatched)),// ★ 未匹配到的表头
            'collected'         => $collected,
            'table'             => $targetTable,      // ★ 目标表名（便于检查是否传错模型）
        ];
    }



    /* ==================== 内部工具 ==================== */
    // 把单元格值转换为 Unix 时间戳（秒）。
    // 规则：优先识别 10/13 位时间戳 -> 其次识别秒/毫秒数值区间 -> 再识别 Excel OADate -> 最后尝试 strtotime。
    // 失败返回 null。
    protected static function toUnixTimestamp(mixed $v): ?int
    {
        if ($v === null) return null;

        // 合理的秒级时间戳区间（可按需调整）：1990-01-01 ~ 2100-01-01
        $SEC_MIN = 631152000;    // 1990-01-01
        $SEC_MAX = 4102444800;   // 2100-01-01

        // 1) 纯数字字符串：优先按长度判断 10/13 位时间戳
        if (is_string($v)) {
            $s = trim($v);
            if ($s === '') return null;

            if (ctype_digit($s)) {
                $len = strlen($s);

                // 13~16 位：毫秒/微秒/纳秒风格 -> 归一到秒（保留四舍五入）
                if ($len >= 13 && $len <= 16) {
                    // 除以 10^(len-10)，例如 13 位除以 1000
                    $pow = $len - 10;
                    $sec = (int)round(((float)$s) / pow(10, $pow));
                    return ($sec >= $SEC_MIN && $sec <= $SEC_MAX) ? $sec : $sec;
                }

                // 10 位：秒级时间戳
                if ($len === 10) {
                    $sec = (int)$s;
                    return ($sec >= $SEC_MIN && $sec <= $SEC_MAX) ? $sec : $sec;
                }

                // 其它位数的纯数字，后面再按数值区间判断
            } else {
                // 非纯数字字符串：尝试 strtotime
                $ts = strtotime($s);
                return $ts === false ? null : $ts;
            }
        }

        // 2) 数值：优先判断是否像秒/毫秒的时间戳
        if (is_int($v)) {
            // 已经是整数：当作秒（不转换），除非明显超界再处理
            if ($v > $SEC_MAX) {
                // 极大值按毫秒矫正
                return (int)round($v / 1000);
            }
            return $v;
        }

        if (is_numeric($v)) {
            $num = (float)$v;

            // 2.1 看起来像“毫秒级时间戳”
            if ($num >= 1e12) {
                return (int)round($num / 1000);
            }

            // 2.2 看起来像“秒级时间戳”
            if ($num >= $SEC_MIN && $num <= $SEC_MAX) {
                return (int)round($num);
            }

            // 3) Excel OADate（日期序列号），常见范围 20000~100000（大约 1920~2245）
            if ($num > 20000 && $num < 100000) {
                // OADate -> Unix： (serial - 25569) * 86400
                // 25569 = days between 1899-12-30 and 1970-01-01
                $ts = (int)round(($num - 25569) * 86400);
                return $ts >= 0 ? $ts : null;
            }
        }

        // 4) 兜底：其它字符串尝试 strtotime
        if (is_string($v)) {
            $ts = strtotime($v);
            return $ts === false ? null : $ts;
        }

        return null;
    }


    // 判断是否整型类型
    protected static function isIntType(string $type): bool
    {
        // 常见整型：int/bigint/smallint/mediumint/tinyint
        return (bool)preg_match('/\b(int|bigint|smallint|mediumint|tinyint)\b/i', $type);
    }

    // 判断是否“整型时间字段”：类型是 int 且 字段名/注释命中时间关键词
    protected static function isTimeIntField(string $field, string $comment, string $dbType): bool
    {
        if (!self::isIntType($dbType)) return false;

        // 关键词沿用你类里的 TIME_HEADER_KEYWORDS，并额外包含 *_at
        $needles = self::TIME_HEADER_KEYWORDS;
        $fieldL  = strtolower($field);
        $commentL= strtolower($comment);

        if (preg_match('/_at$/i', $field)) return true; // created_at/updated_at 等
        foreach ($needles as $kw) {
            if ($kw === '') continue;
            if (str_contains($fieldL, strtolower($kw)) || str_contains($commentL, strtolower($kw))) {
                return true;
            }
        }
        return false;
    }


    /** 模型/实例/表名 -> [表名, Query] */
    protected static function makeBaseQuery(string|Model $modelOrTable): array
    {
        if ($modelOrTable instanceof Model) {
            $table = $modelOrTable->getTable();
            return [$table, $modelOrTable->db()->table($table)];
        }
        if (is_string($modelOrTable)) {
            if (class_exists($modelOrTable)) {
                /** @var Model $m */
                $m = new $modelOrTable();
                if (!$m instanceof Model) {
                    throw new \InvalidArgumentException("{$modelOrTable} 不是有效的 ThinkPHP 模型类");
                }
                $table = $m->getTable();
                return [$table, $m->db()->table($table)];
            }
            return [$modelOrTable, Db::table($modelOrTable)];
        }
        throw new \InvalidArgumentException('参数必须是 模型类名、模型实例 或 表名');
    }

    /** 仅解析表名（导入自动入库用） */
    protected static function resolveTableName(string|Model $tableOrModel): string
    {
        if ($tableOrModel instanceof Model) return $tableOrModel->getTable();
        if (is_string($tableOrModel)) {
            if (class_exists($tableOrModel)) {
                /** @var Model $m */
                $m = new $tableOrModel();
                if (!$m instanceof Model) {
                    throw new \InvalidArgumentException("{$tableOrModel} 不是有效的 ThinkPHP 模型类");
                }
                return $m->getTable();
            }
            return $tableOrModel;
        }
        throw new \InvalidArgumentException('参数必须是 模型类名、模型实例 或 表名');
    }

    /**
     * 生成列配置（表头/字段顺序）
     * @return array{0:array,1:array,2:array} [finalCols, fields, headers]
     */
    protected static function makeColumns(
        string $table,
        ?array $columns,
        array $excludeFields,
        bool $appendMissing,
        bool $preferCommentWhenMissingTitle
    ): array {
        $meta = Db::query('SHOW FULL COLUMNS FROM `' . str_replace('`','', $table) . '`');
        $tableCols = [];
        foreach ($meta as $col) {
            $f = (string)($col['Field'] ?? '');
            if ($f === '' || in_array($f, $excludeFields, true)) continue;
            $tableCols[$f] = ['title' => (string)($col['Comment'] ?? '') ?: $f];
        }

        $final = [];
        if (empty($columns)) {
            $final = $tableCols;
        } else {
            foreach ($columns as $field => $cfg) {
                if (in_array($field, $excludeFields, true)) continue;
                if (!is_array($cfg)) $cfg = ['title' => (string)$cfg];
                if ($preferCommentWhenMissingTitle && empty($cfg['title'])) {
                    $cfg['title'] = $tableCols[$field]['title'] ?? $field;
                }
                $cfg['title'] = $cfg['title'] ?? ($tableCols[$field]['title'] ?? $field);
                $final[$field] = $cfg;
            }
            if ($appendMissing) {
                foreach ($tableCols as $f => $cfg) {
                    if (!isset($final[$f])) $final[$f] = $cfg;
                }
            }
        }

        if (empty($final)) {
            throw new \RuntimeException("表 {$table} 无可导出的字段（或全被排除）");
        }

        $fields  = array_keys($final);
        $headers = array_map(fn($cfg) => (string)($cfg['title'] ?? ''), $final);
        return [$final, $fields, $headers];
    }

    /** 输出前清缓冲 & 取消超时限制 */
    protected static function prepareOutput(): void
    {
        if (function_exists('ob_get_level')) {
            while (ob_get_level() > 0) { @ob_end_clean(); }
        }
        @set_time_limit(0);
    }

    /** 创建 writer（按类型配置 CSV 选项） */
    protected static function createWriter(string $ext, array $csvOptions)
    {
        switch (strtolower($ext)) {
            case 'xlsx':
                return new XlsxWriter();

            case 'ods':
                return new OdsWriter();

            default: // csv
                $options = new CsvOptions();
                if (isset($csvOptions['delimiter'])) {
                    $options->FIELD_DELIMITER = (string)$csvOptions['delimiter'];
                }
                if (isset($csvOptions['enclosure'])) {
                    $options->FIELD_ENCLOSURE = (string)$csvOptions['enclosure'];
                }
                if (array_key_exists('bom', $csvOptions)) {
                    $options->SHOULD_ADD_BOM = (bool)$csvOptions['bom'];
                }
                if (isset($csvOptions['flushThreshold'])) {
                    $options->FLUSH_THRESHOLD = (int)$csvOptions['flushThreshold'];
                }
                return new CsvWriter($options);
        }
    }

    /** 创建 reader（按扩展名） */
    protected static function createReader(string $ext)
    {
        return match (strtolower($ext)) {
            'xlsx' => new XlsxReader(),
            'ods'  => new OdsReader(),
            default=> new CsvReader(),
        };
    }

    /** 解析文件路径与类型 */
    protected static function resolveFileAndType(string|\SplFileInfo $filePathOrFile): array
    {
        // 取真实路径
        if ($filePathOrFile instanceof \SplFileInfo) {
            $path = $filePathOrFile->getRealPath() ?: $filePathOrFile->getPathname();
            $origExt = null;

            // 优先尝试常见“原始扩展名”的方法
            foreach (['getOriginalExtension','getClientOriginalExtension','extension','getExtension'] as $m) {
                if (method_exists($filePathOrFile, $m)) {
                    try { $origExt = strtolower((string)$filePathOrFile->$m()); } catch (\Throwable $e) {}
                    if ($origExt) break;
                }
            }
            // 再尝试从原始文件名中解析
            if (!$origExt && method_exists($filePathOrFile, 'getOriginalName')) {
                $name = (string)$filePathOrFile->getOriginalName();
                $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if ($ext) $origExt = $ext;
            }
        } else {
            $path = $filePathOrFile;
            $origExt = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        }

        if (!is_file($path)) {
            throw new \InvalidArgumentException("文件不存在：{$path}");
        }

        // 允许的扩展
        $ext = in_array($origExt, ['csv','xlsx','ods'], true) ? $origExt : null;

        // 无扩展名时按文件内容嗅探
        if (!$ext) {
            $ext = self::sniffSpreadsheetType($path) ?: 'csv';
        }

        return [$path, $ext];
    }

    protected static function sniffSpreadsheetType(string $path): ?string
    {
        // 读前 4 字节
        $fp = @fopen($path, 'rb');
        if ($fp) {
            $head = fread($fp, 4);
            fclose($fp);
            // ZIP 容器（xlsx/ods）
            if (is_string($head) && strlen($head) >= 2 && substr($head, 0, 2) === "PK") {
                if (class_exists(\ZipArchive::class)) {
                    $zip = new \ZipArchive();
                    if ($zip->open($path) === true) {
                        $isOds = false; $isXlsx = false;
                        // ODS：mimetype 文件里就是 MIME 字符串
                        if (($i = $zip->locateName('mimetype', \ZipArchive::FL_NOCASE)) !== false) {
                            $data = $zip->getFromIndex($i);
                            if (is_string($data) && str_contains($data, 'application/vnd.oasis.opendocument.spreadsheet')) {
                                $isOds = true;
                            }
                        }
                        // XLSX：通常包含 xl/ 目录或 workbook.xml
                        if ($zip->locateName('xl/workbook.xml') !== false || $zip->locateName('xl/', \ZipArchive::FL_NOCASE) !== false) {
                            $isXlsx = true;
                        }
                        $zip->close();
                        if ($isOds)  return 'ods';
                        if ($isXlsx) return 'xlsx';
                        return 'xlsx'; // 不确定，默认按 xlsx
                    }
                }
                return 'xlsx'; // 没有 ZipArchive 扩展，也按 xlsx 处理
            }
        }
        // 非 ZIP：按文本处理为 csv
        return 'csv';
    }


    /** 行是否全空 */
    protected static function isRowEmpty(array $cells): bool
    {
        foreach ($cells as $c) if ($c !== null && $c !== '') return false;
        return true;
    }

    // 1) 更安全的表头规范化
    protected static function normalizeHeader(string $s): string
    {
        // 编码兜底：尽量转成 UTF-8，防止 /u 报错
        if (!mb_check_encoding($s, 'UTF-8')) {
            // 先试 GBK→UTF-8（Excel 国区常见）
            $try = @iconv('GBK', 'UTF-8//IGNORE', $s);
            if ($try !== false) {
                $s = $try;
            } else {
                // 退而求其次自动探测
                $s = @mb_convert_encoding($s, 'UTF-8', 'auto') ?: $s;
            }
        }

        $s = trim($s);

        // 用 /u（Unicode）替换空白；若失败，再用非 /u 回退，最后保证返回字符串
        $r = @preg_replace('/\s+/u', '_', $s);
        if ($r === null) {
            $r = preg_replace('/\s+/', '_', $s);
        }

        return $r ?? $s;
    }

    /** Sheet 名称清洗（<=31 且去非法字符） */
    protected static function sanitizeSheetName(string $name): string
    {
        $name = preg_replace('/[\\:\\?\\*\\/\\\\\\[\\]]/', '_', $name);
        $name = trim($name);
        if ($name === '') $name = 'Sheet';
        return mb_substr($name, 0, 31);
    }

    /** 获取表注释（MySQL），失败回退表名 */
    protected static function getTableComment(string $table): string
    {
        $row = Db::query("SHOW TABLE STATUS WHERE Name = ?", [$table]);
        return ($row && !empty($row[0]['Comment'])) ? (string)$row[0]['Comment'] : $table;
    }

    /* ====== 自动调宽（仅 xlsx/ods 生效） ====== */

    /**
     * 根据表头/字段名自动设置列宽（仅 xlsx/ods 生效）
     * 你的 OpenSpout 签名：setColumnWidth(float $width, int ...$columns)
     */
    protected static function autoSetColumnWidths($sheet, array $headers, array $fields): void
    {
        // 转为数字索引，避免 Undefined array key 0
        $headers = array_values($headers);
        $fields  = array_values($fields);

        $timeWidth = 26.0; // 时间列更宽一点
        $minWidth  = 0.0;  // 非时间列不设最小宽度（>0 才会设置）

        $keywords  = ['时间','日期','time','date','created','updated','deleted','expire','expired','deadline','at'];

        $timeCols  = [];
        $otherCols = [];

        $colCount = count($headers);
        for ($i = 0; $i < $colCount; $i++) {
            $title = (string)$headers[$i];
            $field = (string)($fields[$i] ?? '');
            $col   = $i + 1; // 1-based

            $isTime =
                self::containsAny($title, $keywords) ||
                self::containsAny($field, $keywords) ||
                preg_match('/\b(created|updated|deleted|created_at|updated_at|deleted_at)\b/i', $field);

            if ($isTime) {
                $timeCols[] = $col;
            } elseif ($minWidth > 0) {
                $otherCols[] = $col;
            }
        }

        // ★ 只有在“有列索引”的情况下才调用 setColumnWidth，避免 0 参数
        if (!empty($timeCols)) {
            $sheet->setColumnWidth($timeWidth, ...$timeCols);
        }
        if ($minWidth > 0 && !empty($otherCols)) {
            $sheet->setColumnWidth($minWidth, ...$otherCols);
        }
    }

    /** 多关键词匹配（不区分大小写） */
    protected static function containsAny(string $haystack, array $needles): bool
    {
        $s = mb_strtolower($haystack);
        foreach ($needles as $n) {
            if ($n === '') continue;
            if (str_contains($s, mb_strtolower($n))) return true;
        }
        return false;
    }

    /* ===== Row 构造：优先 Row::fromValues，兜底 Cell 数组 ===== */
    protected static function rowFromArray(array $values, ?Style $style = null): Row
    {
        if (method_exists(Row::class, 'fromValues')) {
            return Row::fromValues($values, $style);
        }
        $cells = [];
        foreach ($values as $v) {
            if ($v === '' || $v === null) { $cells[] = new EmptyCell(); continue; }
            if ($v instanceof \DateTimeInterface) { $cells[] = new DateTimeCell($v); continue; }
            if ($v instanceof \DateInterval) { $cells[] = new DateIntervalCell($v); continue; }
            if (is_bool($v))  { $cells[] = new BooleanCell($v); continue; }
            if (is_int($v) || is_float($v)) { $cells[] = new NumericCell($v); continue; }
            $cells[] = new StringCell((string)$v);
        }
        return new Row($cells, $style);
    }

    // 生成下载文件名：{表注释或表名}_{yyyy-mm-dd_HHMMSS}.{ext}
    protected static function buildDownloadName(string $fileBaseName, string $ext): string
    {
        $safeBase = self::sanitizeFileBaseName($fileBaseName); // ← 这里用到了
        $ts = date('Y-m-d_His');
        return "{$safeBase}_{$ts}.{$ext}";
    }

    // 清洗基础文件名（去掉非法字符）
    protected static function sanitizeFileBaseName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/[\\x00-\\x1F\\\\\\/\\:\\*\\?\\\"\\<\\>\\|]/u', '_', $name);
        $name = preg_replace('/\\s+/u', ' ', $name);
        return $name === '' ? 'export' : $name;
    }
}
