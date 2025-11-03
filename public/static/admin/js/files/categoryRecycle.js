layui.use(['laytp'], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funRecycleController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/files/category/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.files.category/");
        //定义tableId
        window.laytpTableId = "laytp-table-files-category-recycle";

        //表格渲染
        funRecycleController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-files-category-recycle')
                , id: laytpTableId
                , url: facade.url("/admin.files.category/recycle",{paging:1})
                , toolbar: "#recycle-default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultRecycleToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 100
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-files-category-recycle', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, 'laytp-recycle-table', 10, true);
                }
                , cols: [function(){
                    let colsArr = [
                        {type:'checkbox',fixed:'left'}
                        ,{field:'id',title:'ID',align:'center',width:80,fixed:'left'}
                        ,{field:'name',title:L('分类名称')}
                        ,{field:'pid',title:L('父级'),align:'center',templet:'<div>{{# if(d.parent){ }}{{d.parent.name}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'create_time',title:L('创建时间'),align:'center'}
                        ,{field:'sort',title:L('排序'),align:'center',templet:function(d){
                                return laytpForm.tableForm.recycleEditInput('sort',d,'/admin.files.category/setSort');
                            }}
                        ,{field:'operation',title:L('操作'),align:'center',toolbar:'#recycle-default-bar',width:180,fixed:'right'}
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
                    //自定义按钮
                    // switch(obj.event){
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