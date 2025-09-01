<?php
declare(strict_types=1);

namespace laytp\library;

use think\Model;
use think\facade\Db;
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
     * 通用导入（CSV/XLSX/ODS 自动识别）
     *
     * @param string|\SplFileInfo     $filePathOrFile  本地路径或上传文件对象
     * @param string|Model|array|null $target          表名/模型 | headerMap | null
     * @param callable|null           $rowHandler      fn(array $row, int $index, array $raw): bool|array|null
     * @param array                   $options         ['start_row'=>2,'max_rows'=>0,'batch'=>0,'batchHandler'=>callable,'skip_empty'=>true]
     * @return array{count:int, collected:array}
     */
    public static function import(
        string|\SplFileInfo $filePathOrFile,
        string|Model|array|null $target = null,
        ?callable $rowHandler = null,
        array $options = []
    ): array {
        $opt = array_merge([
            'start_row'   => 2,
            'max_rows'    => 0,
            'batch'       => 0,
            'batchHandler'=> null,
            'skip_empty'  => true,
        ], $options);

        [$filePath, $ext] = self::resolveFileAndType($filePathOrFile);
        $reader = self::createReader($ext);
        $reader->open($filePath);

        $count = 0;
        $collected = [];
        $batchBuffer = [];
        $batchIndex = 0;

        $targetTable = null;
        if (is_string($target) || $target instanceof Model) {
            $targetTable = self::resolveTableName($target);
        }
        $headerMap = is_array($target) ? $target : null;

        foreach ($reader->getSheetIterator() as $sheet) {
            $rowIndex = 0;
            $fileHeaders = [];

            foreach ($sheet->getRowIterator() as $row) {
                $rowIndex++;
                /** @var Row $row */
                $cells = $row->toArray();

                if ($rowIndex === 1) {
                    $fileHeaders = array_map(fn($x) => self::normalizeHeader((string)$x), $cells);
                    if ($targetTable && $headerMap === null) {
                        $headerMap = self::buildHeaderMapFromTable($targetTable, $fileHeaders);
                    }
                    continue;
                }

                if ($rowIndex < max(2, (int)$opt['start_row'])) continue;
                if ($opt['skip_empty'] && self::isRowEmpty($cells)) continue;

                // 组装为关联数组
                if ($headerMap === null) {
                    $assoc = [];
                    foreach ($fileHeaders as $i => $key) {
                        $assoc[$key] = $cells[$i] ?? null;
                    }
                } else {
                    $assoc = []; $i = 0;
                    foreach ($headerMap as $src => $dbField) {
                        $assoc[$dbField] = $cells[$i] ?? null; $i++;
                    }
                }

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
                        Db::table($targetTable)->insertAll($batchBuffer);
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
            Db::table($targetTable)->insertAll($batchBuffer);
        } elseif ($opt['batch'] > 0 && $batchBuffer && is_callable($opt['batchHandler'])) {
            ($opt['batchHandler'])($batchBuffer, $batchIndex);
        }

        $reader->close();
        return ['count' => $count, 'collected' => $collected];
    }

    /* ==================== 内部工具 ==================== */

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
        $path = $filePathOrFile instanceof \SplFileInfo
            ? ($filePathOrFile->getRealPath() ?: $filePathOrFile->getPathname())
            : $filePathOrFile;

        if (!is_file($path)) throw new \InvalidArgumentException("文件不存在：{$path}");

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv','xlsx','ods'], true)) $ext = 'csv';
        return [$path, $ext];
    }

    /** 行是否全空 */
    protected static function isRowEmpty(array $cells): bool
    {
        foreach ($cells as $c) if ($c !== null && $c !== '') return false;
        return true;
    }

    /** 规范化表头 */
    protected static function normalizeHeader(string $s): string
    {
        $s = trim($s);
        $s = preg_replace('/\s+/u', '_', $s);
        return $s;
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
