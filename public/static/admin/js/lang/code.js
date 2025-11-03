layui.use(["laytp"], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/lang/code/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.lang.code/");
        //定义tableId
        window.laytpTableId = "laytp-table-lang-code";

        //表格渲染
        funController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-lang-code')
                , headers: layui.context.get('ajaxHeaders')
                , id: laytpTableId
                , url: facade.url("/admin.lang.code/index",{paging:1})
                , toolbar: "#default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 120
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-lang-code', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId);
                }
                , cols: [function(){
                    let colsArr = [
                        {type:'checkbox',fixed:'left'}
                        ,{field:'id',title:L('ID'),align:'center',width:80,fixed:'left'}
                        ,{field:'type_id',title:L('所属语言'),align:'center',templet:'<div>{{# if(d.type){ }}{{d.type.name}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'key_code',title:L('语言标识'),align:'center'}
                        ,{field:'explain',title:L('翻译结果'),align:'center'}
                        ,{field:'remarks',title:L('备注说明'),align:'center'}
                        ,{field:'app_tag',title:L('应用端'),align:'center',templet:function(d){
                            return laytp.tableFormatter.status('app_tag',d.app_tag,{"value":["1","2","3"],"text":[L("后台界面"),L("接口（包括前台接口和后台接口）"),L("前台界面")]});
                        }}
                        ,{field:'create_time',title:L('创建时间'),width:160,align:'center'}
                        ,{field:'operation',title:L('操作'),align:'center',toolbar:'#default-bar',width:160,fixed: 'right'}
                    ];

                    colsArr = layui.laytpTable.filterColsGet(colsArr, laytpTableId);
                    colsArr = layui.laytpTable.changeWidthColsGet(colsArr, laytpTableId);

                    return colsArr;
                }()]
            });

            //监听数据表格列宽改变事件
            layui.table.on("colResized("+laytpTableId+")", function (obj) {
                layui.data(laytpTableId+'-changeWidth-cols', {
                    key: obj.col.field
                    ,value: obj.col.width
                })
            });

            //监听字段筛选显示隐藏事件
            layui.table.on("colToggled("+laytpTableId+")", function (obj) {
                layui.data(laytpTableId+'-filter-cols', {
                    key: obj.col.field
                    ,value: obj.col.hide
                })
            });

            //监听数据表格顶部左侧按钮点击事件
            layui.table.on("toolbar("+laytpTableId+")", function (obj) {
                if (obj.event === "del") {
                    let checkData, checkStatus;
                    checkStatus = layui.table.checkStatus(obj.config.id);
                    checkData = checkStatus.data;
                    if (checkData.length === 0) {
                        facade.error(L("请选择数据"));
                        return false;
                    }
                    let ids = [];
                    let key;
                    for (key in checkData) {
                        ids.push(checkData[key].id);
                    }
                    facade.popupConfirm({
                        text: L("确定删除么") + "?",
                        route: window.apiPrefix + "del",
                        data: {ids: ids}
                    }, function (res) {
                        if (res.code === 0) {
                            layui.laytpLang.editLang();
                            layui.table.reloadData(laytpTableId);
                        }
                    });
                }else{
                    //默认按钮点击事件，包括添加按钮和回收站按钮
                    var defaultTableToolbar = layui.context.get("defaultTableToolbar");
                    if (defaultTableToolbar.indexOf(obj.event) !== -1) {
                        laytp.tableToolbar(obj);
                    } else {
                        // //自定义按钮点击事件
                        // switch(obj.event){
                        // //自定义按钮点击事件
                        // case "":
                        //
                        //     break;
                        // }
                    }
                }
            });

            //监听数据表格[操作列]按钮点击事件
            layui.table.on("tool("+laytpTableId+")", function (obj) {
                var defaultTableTool = layui.context.get("defaultTableTool");
                if (defaultTableTool.indexOf(obj.event) !== -1) {
                    laytp.tableTool(obj);
                } else {
                    // //自定义按钮点击事件
                    // switch(obj.event){
                    // //自定义按钮点击事件
                    // case "":
                    //
                    //     break;
                    // }
                }
            });

            //监听表头排序事件
            layui.table.on("sort("+laytpTableId+")", function(obj){
                layui.table.reloadData(laytpTableId, {
                    initSort: obj //记录初始排序，如果不设的话，将无法标记表头的排序状态。
                    , where: {
                        "order_param" : {
                            "field" : obj.field,
                            "type" : obj.type
                        }
                    }
                });
            });
        };

        funController.tableRender();

        window.funController = funController;
    });
});