layui.use(["laytp"], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/login/log/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.login.log/");
        //定义tableId
        window.laytpTableId = "laytp-table-admin-login-log";

        //表格渲染
        funController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-login-log')
                , headers: layui.context.get('ajaxHeaders')
                , id: laytpTableId
                , url: facade.url("/admin.login.log/index",{paging:1})
                , toolbar: "#default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 120
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-login-log', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId);
                }
                , cols: [function(){
                    let colsArr = [
                        {type:'checkbox',fixed:'left'}
                        ,{field:'id',title:'ID',align:'center',width:80,fixed:'left'}
                        ,{field:'login_status',title:L('登录状态'),align:'center',templet:function(d){
                            return laytp.tableFormatter.status('login_status',d.login_status,{"value":["1","2"],"text":["成功","失败"],"default":0});
                        }}
                        ,{field:'admin_id',title:L('登录者'),align:'center',templet:'<div>{{# if(d.adminUser){ }}{{d.adminUser.nickname}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'request_body',title:L('请求体'),align:'center',templet:function(d){
                            return layui.laytpl('{{=d.request_body}}').render({request_body:d.request_body});
                        }}
                        ,{field:'request_header',title:L('请求头'),align:'center',templet:function(d){
                            return layui.laytpl('{{=d.request_header}}').render({request_header:d.request_header});
                        }}
                        ,{field:'ip',title:'IP',align:'center',templet:function(d){
                            return layui.laytpl('{{=d.ip}}').render({ip:d.ip});
                        }}
                        ,{field:'create_time',title:L('创建时间'),align:'center'}
                        ,{field:'operation',title:L('操作'),align:'center',toolbar:'#default-bar',width:180,fixed:'right'}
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
            });

            //监听数据表格[操作列]按钮点击事件
            layui.table.on("tool("+laytpTableId+")", function (obj) {
                var defaultTableTool = layui.context.get("defaultTableTool");
                if (defaultTableTool.indexOf(obj.event) !== -1) {
                    laytp.tableTool(obj);
                } else {
                    //自定义按钮点击事件
                    // switch(obj.event){
                    //     //自定义按钮点击事件
                    //     case "detail":
                    //         let options = {};
                    //         options.title = L("查看详情");
                    //         options.path = facade.compatibleHtmlPath(window.htmlPrefix) + "info.html?id=" + obj.data.id;
                    //         facade.popupDiv(options);
                    //         break;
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