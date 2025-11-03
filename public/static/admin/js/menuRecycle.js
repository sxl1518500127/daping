layui.use(['laytp'], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funRecycleController = {};
        //静态页面地址前缀
        window.htmlPrefix = "/admin/menu/";
        //后端接口地址前缀
        window.apiPrefix  = "/admin.menu/";
        //定义tableId
        window.laytpTableId = "laytp-table-admin-menu-recycle";

        //表格渲染
        funRecycleController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-menu-recycle')
                , id: laytpTableId
                , url: facade.url("/admin.menu/recycle",{paging:1})
                , toolbar: "#recycle-default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultRecycleToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 80
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-menu-recycle', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId, 26, true);
                }
                , cols: [function(){
                    let colsArr = [ //表头
                        {type: 'checkbox'}
                        , {field: 'id', title: L('ID'), align: 'center', width: 60}
                        , {field: 'pid', title: L('上级ID'), align: 'center', width: 80}
                        , {field: 'name', title: L('名称')}
                        , {field: 'rule', title: L('路由规则')}
                        , {field: "icon", title: L("图标"), align: "center", width: 80, templet: function (d) {
                            return "<i class=\"" + d.icon + "\"></i>";
                        }}
                        , {field: 'sort', title: L('排序'), align: 'center', width: 60}
                        , {field: 'is_menu', title: L('菜单'), align: 'center', width: 90, templet: function (d) {
                            return laytpForm.tableForm.recycleSwitch('is_menu', d, {
                                "open": {"value": 1, "text": L("是")},
                                "close": {"value": 0, "text": L("否")}
                            });
                        }}
                        , {field: 'is_show', title: L('显示'), align: 'center', width: 90, templet: function (d) {
                            return laytpForm.tableForm.recycleSwitch('is_show', d, {
                                "open": {"value": 1, "text": L("是")},
                                "close": {"value": 0, "text": L("否")}
                            });
                        }}
                        , {
                            field: 'operation',
                            title: L('操作'),
                            toolbar: '#recycle-default-bar',
                            fixed: 'right',
                            align: 'center',
                            width: 180
                        }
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
                if (obj.event === "restore") {
                    let checkStatus = layui.table.checkStatus(obj.config.id);
                    let checkData = checkStatus.data;
                    if (checkData.length === 0) {
                        facade.error(L("请选择数据"));
                        return false;
                    }
                    let key;
                    let ids = [];
                    for (key in checkData) {
                        ids.push(checkData[key].id);
                    }
                    facade.ajax({
                        route: window.apiPrefix + "restore",
                        data: {ids: ids.join(",")},
                        showLoading: true
                    }).done(function (res) {
                        if (res.code === 0) {
                            parent.funController.tableRender();
                            funRecycleController.tableRender();
                            parent.parent.renderMenu();//重新渲染菜单
                        }
                    });
                }else{
                    var defaultTableToolbar = layui.context.get("defaultTableToolbar");
                    if (defaultTableToolbar.indexOf(obj.event) !== -1) {
                        //默认按钮点击事件
                        laytp.tableToolbar(obj);
                    } else {
                        // //自定义按钮点击事件
                        // switch(obj.event){
                        // //自定义按钮点击事件
                        // case '':
                        //
                        //     break;
                        // }
                    }
                }
            });

            //监听数据表格[操作列]按钮点击事件
            layui.table.on("tool("+laytpTableId+")", function (obj) {
                if (obj.event === "restore") {
                    facade.ajax({route: window.apiPrefix + "restore", data: {ids: [obj.data.id]}}).done(function (res) {
                        if (res.code === 0) {
                            parent.funController.tableRender();
                            funRecycleController.tableRender();
                            parent.parent.parent.renderMenu();//重新渲染菜单
                        }
                    });
                } else {
                    var defaultTableTool = layui.context.get("defaultTableTool");
                    if (defaultTableTool.indexOf(obj.event) !== -1) {
                        laytp.tableTool(obj);
                    } else {
                        // //自定义按钮
                        // switch(obj.event){
                        // //自定义按钮点击事件
                        // case '':
                        //
                        //     break;
                    }
                }
            });
        };

        funRecycleController.tableRender();

        window.funRecycleController = funRecycleController;
    });
});