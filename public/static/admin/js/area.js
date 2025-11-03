layui.use(["laytp"], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/area/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.area/");
        //数据表格ID
        window.laytpTableId = "laytp-tree-table-area";

        //表格渲染
        funController.tableRender = function (where) {
            //treeTable必须赋值，批量操作需要使用这个值获取复选框选中的数据
            laytpTreeTable = layui.treeTable.render({
                id: laytpTableId
                , elem: "#" + laytpTableId
                , headers: layui.context.get('ajaxHeaders')
                , url: facade.url("/admin.area/index", {is_tree:1})
                , where: where
                , method: "GET"
                , toolbar: "#default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultToolbar()
                , skin: 'line'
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
                    let colsArr = [
                        {type:'checkbox',fixed:'left'}
                        ,{field:'id',title:L('ID'),align:'center',width:80,fixed:'left'}
                        ,{field:'name',title:L('名称')}
                        ,{field:'first',title:L('首字母'),align:'center'}
                        ,{field:'lng',title:L('经度'),align:'center'}
                        ,{field:'lat',title:L('纬度'),align:'center'}
                        ,{field:'sort',title:L('排序'),align:'center',templet:function(d){
                            return laytpForm.tableForm.editInput('sort',d,'/admin.area/setSort');
                        }}
                        ,{field:'create_time',title:L('创建时间'),align:'center',width:160}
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
            layui.treeTable.on("toolbar("+laytpTableId+")", function (obj) {
                //默认按钮点击事件，包括添加按钮和回收站按钮
                var defaultTableToolbar = layui.context.get("defaultTableToolbar");
                if (defaultTableToolbar.indexOf(obj.event) !== -1) {
                    laytp.tableToolbar(obj, true);
                    //其他自定义按钮点击事件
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
            layui.treeTable.on("tool("+laytpTableId+")", function (obj) {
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
            });
        };

        funController.tableRender();

        window.funController = funController;
    });
});