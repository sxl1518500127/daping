layui.use(["laytp"], function () {
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/menu/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.menu/");
        //定义tableId
        window.laytpTableId = "laytp-tree-table-admin-menu";

        //表格渲染
        funController.tableRender = function (where) {
            //treeTable必须赋值，批量操作需要使用这个值获取复选框选中的数据
            laytpTreeTable = layui.treeTable.render({
                id: laytpTableId
                , elem: "#" + laytpTableId
                , headers: layui.context.get('ajaxHeaders')
                , url: facade.url("/admin.menu/index",{is_tree:1})
                , where: where
                , method: "GET"
                , toolbar: "#menu-toolbar"
                , defaultToolbar: layui.laytpTable.defaultToolbar()
                , skin: 'line'
                , tree: {
                    customName:{
                        icon: "icon"
                    }
                }
                , parseData: function (res) {
                    return facade.parseTableData(res, false);
                }
                , done: function(res, curr, count, origin){
                    // 树形表格渲染完成后，展开第一行
                    layui.treeTable.expandNode(laytpTableId, {
                        index: 0, // 第一行
                        expandFlag: true // 展开
                    });

                    layui.laytpTable.done(res, curr, count, origin, laytpTableId, 0, true);
                }
                , cols: [function(){
                    let colsArr = [ //表头
                        {type: "checkbox"}
                        , {field: "id", title: L("ID"), align: "center", width: 80}
                        , {field: "name", title: L("名称")}
                        , {field: "rule", title: L("路由规则"), width: 200}
                        , {field: "icon", title: L("图标"), align: "center", width: 80, templet: function (d) {
                            return "<i class=\"" + d.icon + "\"></i>";
                        }}
                        , {field: "sort", title: L("排序"), width: 80, align: "center", templet:function(d){
                            return laytpForm.tableForm.editInput('sort',d,'/admin.menu/setSort');
                        }}
                        , {field: "is_menu", title: L("菜单"), align: "center", width: 90, templet: function (d) {
                            return laytpForm.tableForm.switch("is_menu", d, {
                                "open": {"value": 1, "text": L("是")},
                                "close": {"value": 2, "text": L("否")}
                            }, 'laytp-table-switch',true);
                        }}
                        , {field: "is_show", title: L("显示"), align: "center", width: 90, templet: function (d) {
                            return laytpForm.tableForm.switch("is_show", d, {
                                "open": {"value": 1, "text": L("是")},
                                "close": {"value": 2, "text": L("否")}
                            }, 'laytp-table-switch',true);
                        }}
                        , {field: "is_add_action_log", title: L("记录日志"), align: "center", width: 90, templet: function (d) {
                                return laytpForm.tableForm.switch("is_add_action_log", d, {
                                    "open": {"value": 1, "text": L("是")},
                                    "close": {"value": 2, "text": L("否")}
                                }, 'laytp-table-switch',true);
                            }}
                        , {
                            field: "operation",
                            title: L("操作"),
                            toolbar: "#default-bar",
                            fixed: "right",
                            align: "center",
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
            layui.treeTable.on("toolbar("+laytpTableId+")", function (obj) {
                if (obj.event === "del") {
                    let checkData = layui.treeTable.checkStatus(obj.config.id).data;
                    if (checkData.length === 0) {
                        facade.error(L("请选择数据"));
                        return false;
                    }
                    let ids = [];
                    let key;
                    for (key in checkData) {
                        ids.push(checkData[key].id);
                    }
                    facade.popupConfirm({text: L("确定删除么?"), route: window.apiPrefix + "del", data: {ids: ids}}, function(){
                        layui.treeTable.reloadData(laytpTableId);
                        parent.parent.renderMenu();//重新渲染菜单
                    });
                }else{
                    //默认按钮点击事件，包括添加按钮和回收站按钮
                    var defaultTableToolbar = layui.context.get("defaultTableToolbar");
                    if (defaultTableToolbar.indexOf(obj.event) !== -1) {
                        laytp.tableToolbar(obj, true);
                        //其他自定义按钮点击事件
                    } else {
                        //自定义按钮点击事件
                        switch(obj.event){
                            //复制
                            case "copy":
                                var checkData = layui.treeTable.checkStatus(obj.config.id).data;
                                if (checkData.length === 0) {
                                    facade.error(L("请选择数据"));
                                    return false;
                                }
                                facade.popupDiv({
                                    title: L("复制菜单"),
                                    path: facade.compatibleHtmlPath(window.htmlPrefix) + "copy.html"
                                });
                                break;
                            //移动
                            case "move":
                                var checkData = layui.treeTable.checkStatus(obj.config.id).data;
                                if (checkData.length === 0) {
                                    facade.error(L("请选择数据"));
                                    return false;
                                }
                                facade.popupDiv({
                                    title: L("移动菜单"),
                                    path: facade.compatibleHtmlPath(window.htmlPrefix) + "move.html"
                                });
                                break;
                        }
                    }
                }
            });

            //监听数据表格[操作列]按钮点击事件
            layui.treeTable.on("tool("+laytpTableId+")", function (obj) {
                if (obj.event === "del") {
                    facade.popupConfirm({text: L("真的删除么?"), route: window.apiPrefix + "del", data: {ids: [obj.data.id]}},function(){
                        layui.treeTable.reloadData(laytpTableId);
                        parent.parent.renderMenu();//重新渲染菜单
                    });
                }else{
                    var defaultTableTool = layui.context.get("defaultTableTool");
                    if (defaultTableTool.indexOf(obj.event) !== -1) {
                        laytp.tableTool(obj, true);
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
        };

        funController.tableRender();

        window.funController = funController;
    });
});