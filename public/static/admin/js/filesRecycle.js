layui.use(['laytp'], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funRecycleController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/files/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.files/");
        //数据表格ID
        window.laytpTableId = "laytp-table-admin-files-recycle";

        //表格渲染
        funRecycleController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('admin-files-recycle')
                , id: laytpTableId
                , url: facade.url("/admin.files/recycle",{paging:1})
                , toolbar: "#recycle-default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultRecycleToolbar()
                , where: where
                , method: "GET"
                , cellMinWidth: 120
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('admin-files-recycle', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId, 26, true);
                }
                , cols: [function(){
                    let colsArr = [ //表头
                        {type:'checkbox',fixed:'left'}
                        ,{field:'id',title:'ID',align:'center',width:80,fixed:'left'}
                        ,{field:'category_id',title:L('所属分类'),align:'center',templet:'<div>{{# if(d.category){ }}{{d.category.name}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'name',title:L('文件名称'),align:'center',templet:function(d){
                                return layui.laytpl('{{=d.name}}').render({name:d.name});
                            }}
                        ,{field:'file_type',title:L('文件类型'),align:'center',templet:function(d){
                                return laytp.tableFormatter.status('file_type',d.file_type,{"value":["image","video","audio","file"],"text":[L("图片"),L("视频"),L("音频"),L("文件")]});
                            }}
                        ,{field:'path',title:L('文件路径'),align:'center',templet:function(d){
                                // return laytp.tableFormatter.file(d.path);
                                if(d.file_type === "image"){
                                    return laytp.tableFormatter.images(d.path);
                                }else if(d.file_type === "video"){
                                    return laytp.tableFormatter.video(d.path);
                                }else if(d.file_type === "audio"){
                                    return laytp.tableFormatter.audio(d.path);
                                }else if(d.file_type === "file"){
                                    return laytp.tableFormatter.file(d.path);
                                }
                            }}
                        ,{field:'upload_type',title:L('上传方式'),align:'center',templet:function(d){
                                return laytp.tableFormatter.status('upload_type',d.upload_type,{"value":["local","ali-oss","qiniu-kodo"],"text":[L("本地上传"),L("阿里云OSS"),L("七牛云KODO")]});
                            }}
                        ,{field:'create_admin_user_id',title:L('创建者'),align:'center',templet:'<div>{{# if(d.createAdminUser){ }}{{d.createAdminUser.nickname}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'update_admin_user_id',title:L('最后更新者'),align:'center',templet:'<div>{{# if(d.updateAdminUser){ }}{{d.updateAdminUser.nickname}}{{# }else{ }}-{{# } }}</div>'}
                        ,{field:'create_time',title:L('创建时间'),align:'center',width:160}
                        ,{field:'update_time',title:L('更新时间'),align:'center',width:160}
                        ,{field:'delete_time',title:L('删除时间'),align:'center',width:160}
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