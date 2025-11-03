layui.use(['laytp'], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funRecycleController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/user/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.user/");
        //定义tableId
        window.laytpTableId = "laytp-table-admin-user-recycle";

        //表格渲染
        funRecycleController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-user-recycle')
                , id: laytpTableId
                , url: facade.url("/admin.user/recycle",{paging:1})
                , toolbar: "#recycle-default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultRecycleToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 80
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-user-recycle', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId, 26, true);
                }
                , cols: [function(){
                    let colsArr = [ //表头
                        {type: "checkbox"}
                        , {field: "id", title: "ID", align: "center", width: 80}
                        , {field: "username", title: L("用户名"), align: "center", width: 80}
                        , {field: "nickname", title: L("昵称"), align: "center", width: 80}
                        , {field: "avatar", title: L("头像"), align: "center", templet: function (d) {
                            return d.avatar_file ? laytp.tableFormatter.images(d.avatar_file.path) : laytp.tableFormatter.images("/static/admin/images/avatar.jpg");
                        }}
                        , {field: "is_super_manager", title: L("是否超管"), align: "center", width: 100, templet: function (d) {
                            return laytpForm.tableForm.recycleSwitch("is_super_manager", d, {
                                "open": {"value": 1, "text": L("是")},
                                "close": {"value": 2, "text": L("否")}
                            });
                        }}
                        , {field: "status", title: L("账号状态"), align: "center", width: 100, templet: function (d) {
                            return laytpForm.tableForm.recycleSwitch("status", d, {
                                "open": {"value": 1, "text": L("正常")},
                                "close": {"value": 2, "text": L("禁用")}
                            });
                        }}
                        , {field: "create_time", title: L("创建时间"), align: "center", width: 160}
                        , {field: 'operation', title: L('操作'), toolbar: '#recycle-default-bar', fixed: 'right', align: 'center',width: 180}
                    ];

                    colsArr = layui.laytpTable.filterColsGet(colsArr, laytpTableId);
                    colsArr = layui.laytpTable.changeWidthColsGet(colsArr, laytpTableId);

                    return colsArr;
                }()]
            });

            //监听数据表格顶部左侧按钮点击事件
            layui.table.on("toolbar("+laytpTableId+")", function (obj) {
                var defaultTableToolbar = layui.context.get("defaultTableToolbar");
                if (defaultTableToolbar.indexOf(obj.event) !== -1) {
                    //默认按钮点击事件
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
            });

            //监听数据表格[操作列]按钮点击事件
            layui.table.on("tool("+laytpTableId+")", function (obj) {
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
                    // }
                }
            });
        };

        funRecycleController.tableRender();

        window.funRecycleController = funRecycleController;
    });
});