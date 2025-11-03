/**
 * 数据表格处理
 * @version: 1.0
 * @Author:  JunStar
 * @Date:    2021-9-8 23:56:21
 * @Last Modified by:   JunStar
 * @Last Modified time: 2021-09-22 17:19:12
 */
layui.define([

],function (exports) {
    const MOD_NAME = "laytpTable";
    let $ = layui.$;

    let laytpTable = {
        /**
         * 数据表格渲染完成调用的方法
         * @param res array 数据集
         * @param curr int 当前页码
         * @param count int 数据数量
         * @param origin any 回调函数所执行的来源
         * @param tableId
         * @param reduceHeight
         * @param isTreeTable
         */
        done : function(res, curr, count, origin, tableId, reduceHeight, isTreeTable){
            layui.laytpTable.hideSearchForm(tableId);
            layui.laytpTable.setLineHeight(res, curr, count, origin, tableId);
            layui.laytpTable.calcHeight(reduceHeight, tableId, isTreeTable);
            layui.laytpTable.filterColsSave(tableId, isTreeTable);
            layui.laytpTable.laytpFrameLoadHide();
            setTimeout(function(){
                $('.layui-table-fixed-r').css('right', '-1px');
            }, 100);
            facade.batchGenerateLang();
        },

        // 获取筛选列缓存
        filterColsGet: function(colsArr, tableId){
            var local = layui.data(tableId+'-filter-cols'); // 获取对应的本地记录
            layui.each(colsArr, function(index, item){
                if(item.field in local){
                    item.hide = local[item.field];
                }
            });
            return colsArr;
        },

        // 存储筛选列缓存
        filterColsSave:function(tableId, isTreeTable){
            let elemStr = 'div[lay-table-id="'+tableId+'"] input[lay-filter="LAY_TABLE_TOOL_COLS"]+';
            $(document).off('mousedown', elemStr).on('mousedown', elemStr, function(){
                var input = $(this).prev()[0];
                // 此处表名可任意定义
                layui.data(tableId+'-filter-cols', {
                    key: input.name
                    ,value: input.checked
                })
            });
        },

        laytpFrameLoadHide: function(){
            facade.removeAllIframeLoading();
            // top.$("#content").find("[id^='laytp-tab-loading']").remove();
        },

        /**
         * 隐藏搜索表单缓存生效
         */
        hideSearchForm: function(tableId){
            let cacheKey = 'laytp-search-form-hide-cache';
            let cacheData = layui.context.get(cacheKey);
            if(Array.isArray(cacheData)){
                cacheData.forEach(function(item){
                    let searchFormDom = $('#'+item);
                    if(searchFormDom.length > 0){
                        searchFormDom.hide();
                        let buttonElem = $('div[lay-table-id="'+ tableId +'"]').find('.layui-table-tool-self [lay-event="showHiddenSearchForm"]');
                        buttonElem.html('<i class="layui-icon layui-icon-eye"></i>');
                    }
                });
            }
        },

        /**
         * 主要工作，让layui-table-body的最大高度最多就是当前可见屏幕，超过了当前可见高度，就出现滚动条
         * layui2.9.1+，表格组件新增了一个参数height，可以实现自动计算表格高度，但是他不能自动计算搜索区域的高度，所以还是用这个方法
         * @param reduceHeight int 减少的高度，单位px
         * @param tableId string 表格的ID
         * @param isTreeTable 是否使用的树形表格，不是树形表格的，有分页要展示，但是又没计算到页面上，所以设置的高度不一样
         */
        calcHeight: function(reduceHeight, tableId, isTreeTable){
            if(!reduceHeight){
                reduceHeight = 0;
            }
            // 获取屏幕可见高度
            var windowHeight = $(window).height();
            // 获取搜索表单的高度
            let searchFormId = 'search-form';
            // 如果页面是自定义的，有很多数据表格，每个数据表格有自定义的搜索表单，搜索表单的ID设置成 [数据表格ID-search-form] 隐藏/显示搜索 按钮就可以控制隐藏不同的搜索表单
            if ($('#search-form-' + tableId).length > 0) {
                searchFormId = 'search-form-' + tableId;
            }
            let searchFormDom = $('#'+searchFormId);
            let display = searchFormDom.css('display');
            let searchFormHeight = searchFormDom.height() ?? 0;
            if (display === 'none') {
                searchFormHeight = 0;
            }

            var maxHeight = 0;
            // 138和182是因为使用了padding，计算不到高度，反正也是写死的，这里就集中计算出来直接减掉就行
            if(isTreeTable){
                maxHeight = parseInt(windowHeight) - (138 + reduceHeight + searchFormHeight);
            }else{
                maxHeight = parseInt(windowHeight) - (182 + reduceHeight + searchFormHeight);
            }
            // 设置.layui-table-body的最大高度和y轴滚动条自动出现
            // 为了防止fixed="left" 固定层也出现滚动条，增加上.layui-table-main类的限制
            if(!tableId){
                $(".layui-table-body.layui-table-main").css("height", maxHeight + 'px');
                $(".layui-table-body.layui-table-main").css("max-height", maxHeight + 'px');
                $(".layui-table-body.layui-table-main").css("overflow-y", "auto");
            }else{
                $("div[lay-table-id='"+tableId+"'] .layui-table-body.layui-table-main").css("height", maxHeight + 'px');
                $("div[lay-table-id='"+tableId+"'] .layui-table-body.layui-table-main").css("max-height", maxHeight + 'px');
                $("div[lay-table-id='"+tableId+"'] .layui-table-body.layui-table-main").css("overflow-y", "auto");
            }
        },

        /**
         * 根据操作列设置行数值，给表格的具体行设置高度，根据传入的tableId兼容一个页面多个表格的情况，下面是操作列的一个DEMO，主要用于操作列有多个按钮的情况，想换行展示操作列的按钮
         * <script type="text/html" id="default-bar">
         *     {{# var row = 0; }}
         *     {{# if(facade.hasAuth("/admin.lang.code/edit")){ }}
         *     <button class="laytp-btn laytp-btn-primary laytp-btn-xs" lay-event="edit"><i class="layui-icon layui-icon-edit"></i> {{L('编辑翻译结果')}}</button>
         *     {{# row++; }}
         *     {{# } }}
         *     {{# if(facade.hasAuth("/admin.lang.code/del")){ }}
         *     {{# if((d.id % 2) == '1'){ }}
         *     {{# row++; }}
         *     <button class="laytp-btn laytp-btn-danger laytp-btn-xs" lay-event="del"><i class="layui-icon layui-icon-delete"></i> {{L('删除')}}</button>
         *     {{# } }}
         *     {{# } }}
         *     <!-- 下面的data-row的值就是说明这一行数据的操作列要有多少个行高>
         *     <div class="operationRow" data-row="{{row}}"></div>
         * </script>
         */
        setLineHeight: function(res, curr, count, origin, tableId){
            if(typeof tableId == "undefined")tableId = "laytp-table";
            res.data.forEach(function(item, index){
                var row = $('div[lay-table-id="'+tableId+'"] .layui-table tr[data-index="' + index + '"] td[data-field=operation] .layui-table-cell .operationRow').data('row');
                if(typeof row != "undefined"){
                    var tr = $('div[lay-table-id="'+tableId+'"] .layui-table tr[data-index="' + index + '"]');
                    // 设置表格的高度，34是表格一行的高度，在原本的样式表中定义的
                    var height = Math.imul(row, 34);
                    tr.css('height', height +'px');
                    var operationTableCell = $('div[lay-table-id="'+tableId+'"] .layui-table tr[data-index="' + index + '"] td[data-field=operation] .layui-table-cell');
                    operationTableCell.css('height', height +'px');
                    operationTableCell.css('white-space', 'normal');
                    var idTableCell = $('div[lay-table-id="'+tableId+'"] .layui-table tr[data-index="' + index + '"] td[data-field=id] .layui-table-cell');
                    idTableCell.css('height', height +'px');
                    idTableCell.css('line-height', height +'px');
                }
            });
        },

        // /**
        //  * 树形数据表格渲染完成调用的方法 这个方法弃用了，统一使用calcHeight方法
        //  *  主要工作，让layui-table-body的最大高度最多就是当前可见屏幕，超过了当前可见高度，就出现滚动条
        //  *  增加参数reduceHeight的设置，是当底部有浮动的层时，需要把底部浮动层的高度也减去
        //  *  弹窗展示数据表格时，底部可能需要加上操作按钮，reduceHeight的值设置上浮动层高度即可
        //  * @param reduceHeight int 减少的高度，单位px
        //  * @param tableId string 表格的ID
        //  */
        // treeDone : function(reduceHeight, tableId){
        //     if(!reduceHeight){
        //         reduceHeight = 0;
        //     }
        //     // 获取屏幕可见高度
        //     var windowHeight = $(window).height();
        //     var maxHeight = parseInt(windowHeight) - (130 + reduceHeight);
        //     // 设置.layui-table-body的最大高度和y轴滚动条自动出现
        //     // 为了防止fixed="left" 固定层也出现滚动条，增加上.layui-table-main类的限制
        //     if(!tableId){
        //         $(".layui-table-body.layui-table-main").css("height", maxHeight + 'px');
        //         $(".layui-table-body.layui-table-main").css("max-height", maxHeight + 'px');
        //         $(".layui-table-body.layui-table-main").css("overflow-y", "auto");
        //     }else{
        //         $("div[lay-table-id="+tableId+"] .layui-table-body.layui-table-main").css("height", maxHeight + 'px');
        //         $("div[lay-table-id="+tableId+"] .layui-table-body.layui-table-main").css("max-height", maxHeight + 'px');
        //         $("div[lay-table-id="+tableId+"] .layui-table-body.layui-table-main").css("overflow-y", "auto");
        //     }
        // },

        // 表格分页，记住用户选择的每页数量
        setLimit: function(key, limit){
            facade.setLimit(key, limit);
        },

        // 正常表格，右上角工具
        defaultToolbar: function(){
            return [
                {
                    title: L('刷新'),
                    layEvent: 'refresh',
                    icon: 'layui-icon-refresh',
                },
                {
                    name: 'search-form',
                    title: L('隐藏/显示搜索'),
                    layEvent: 'showHiddenSearchForm',
                    icon: 'layui-icon-eye-invisible',
                },
                {
                    name: 'filter',
                    title: L('筛选列'),
                },
                {
                    name: 'print',
                    title: L('打印'),
                },
                {
                    name: 'exports',
                    title: L('导出'),
                    onClick: function(obj){
                        layui.laytpTable.exportOnClickFun(obj);
                    }
                }
            ];
        },

        // 回收站表格，右上角工具，选择附件弹窗表格也是用的这个函数，这个函数应该是搜索表单使用右侧弹出形式的数据表格专用
        defaultRecycleToolbar: function(){
            return [
                {
                    title: L('刷新'),
                    layEvent: 'recycle-refresh',
                    icon: 'layui-icon-refresh',
                },
                {
                    name: 'filter',
                    title: L('筛选列'),
                },
                {
                    name: 'print',
                    title: L('打印'),
                },
                {
                    name: 'exports',
                    title: L('导出'),
                    onClick: function(obj){
                        layui.laytpTable.exportOnClickFun(obj);
                    }
                }
            ];
        },

        // 为了实现多语言，表格顶部导出按钮统一调用方法
        exportOnClickFun : function(obj){
            // 获得数据并清除临时字段
            layui.table.clearCacheKey(obj.data);
            // 当前示例配置项
            var options = obj.config;
            // 弹出面板
            obj.openPanel({
                list: [ // 列表
                    '<li data-type="csv">' + L('导出 CSV 文件') + '</li>',
                ].join(''),
                done: function(panel, list) { // 操作列表
                    list.on('click', function() {
                        var type = $(this).data('type')
                        if (type === 'csv') {
                            // 调用内置导出方法
                            layui.table.exportFile(options.id, null, type);
                        } else if(type === 'xlsx') {
                            // 自助处理导出 - 如借助 sheetjs 库或服务端导出
                            // …
                        }
                    });
                }
            });
            return true;
        },

        // 分装表格底部分页展示函数
        pageFormatShow: function(page){
            return {
                curr: page,
                skipText:[L('到第'), L('页'), L('确定')],
                countText:[L('共') + ' ',' ' + L('条')],
                limitTemplet:function(item){
                    return item + ' / ' + L('页');
                }
            }
        },

        /**
         * 顶部 toolbar 根据点击的对象，获取到点击的按钮
         * @param options object
         *  options.tableId string layui.table表格ID，默认laytp-table
         *  options.event string 点击的按钮的lay-event
         * @returns {*}
         */
        getToolbarBtn: function(options) {
            const tableId = options.tableId ? options.tableId : 'laytp-table';
            const $root   = $('div[lay-table-id="'+ tableId +'"]');
            // 工具区或下拉面板里，和 obj.event 同名的按钮
            return $root.find(
                '.layui-table-tool [lay-event="'+ options.event +'"],' +
                '.layui-table-tool-panel [lay-event="'+ options.event +'"]'
            ).last();                                        // 取可见的那一个
        },

        /**
         * 获取右侧工具列按钮
         * @param options object
         *  options.tableId string layui.table表格ID，默认laytp-table
         *  options.id int 数据行ID id和rowIndex二选一即可
         *  options.rowIndex int 数据行index id和rowIndex二选一即可
         *  options.event string 点击的按钮的lay-event
         *  options.field string 字段名，默认operation
         * @returns {*}
         */
        getRowToolBtn: function(options) {
            const tableId  = options.tableId ? options.tableId : 'laytp-table';
            const field  = options.field ? options.field : 'operation';
            const rowIndex = options.rowIndex ? options.rowIndex : layui.laytpTable.getRowIndex({tableId: tableId, id: options.id});
            console.log(rowIndex);
            const $root    = $('div[lay-table-id="'+ tableId +'"]');
            const scopes   = [
                '.layui-table-body',                           // 主体
                '.layui-table-fixed-l .layui-table-body',      // 左固定
                '.layui-table-fixed-r .layui-table-body'       // 右固定
            ];
            const sel = scopes.map(s =>
                `${s} table tbody tr[data-index="${rowIndex}"] td[data-field="${field}"] [lay-event="${options.event}"]`
            ).join(',');
            return $root.find(sel).last();
        },

        /**
         * 通过数据行ID获取到表格的index
         * @param options
         *  options.tableId string layui.table表格ID，默认laytp-table
         *  options.id int 数据行ID
         * @returns {number}
         */
        getRowIndex: function(options) {
            const tableId = options.tableId ? options.tableId : 'laytp-table';
            const rowId = options.id;
            var data = layui.table.cache[tableId];
            var rowIndex = -1;

            for (var i = 0; i < data.length; i++) {
                if (data[i].id.toString() === rowId.toString()) {
                    rowIndex = i;
                    break;
                }
            }
            return rowIndex;
        }
    };

    //输出模块
    exports(MOD_NAME, laytpTable);
});