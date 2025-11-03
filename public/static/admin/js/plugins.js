layui.use(["laytp", "operationDropdown", "context"], function () {
    // 先渲染一遍模板引擎，实现多语言
    layui.laytpl($("#appTemplate").html()).render({},function(string) {
        $("#app").html(string);
        //渲染表单元素
        layui.form.render();
        layui.laytpForm.render();

        const funController = {};
        //静态页面地址前缀
        window.htmlPrefix = facade.compatibleHtmlPath("/admin/plugins/");
        //后端接口地址前缀
        window.apiPrefix  = facade.compatibleApiRoute("/admin.plugins/");
        //定义tableId
        window.laytpTableId = "laytp-table-plugins";

        //表格渲染
        funController.tableRender = function (where, page) {
            layui.table.render({
                elem: "#" + laytpTableId
                , text: {none:L('无数据')}
                , limit: facade.getLimit('plugins')
                , headers: layui.context.get('ajaxHeaders')
                , id: laytpTableId
                , url: facade.url('/plugins/index',{paging:1})
                , toolbar: "#default-toolbar"
                , defaultToolbar: layui.laytpTable.defaultToolbar()
                , where: where
                , autoSort: false
                , method: "GET"
                , cellMinWidth: 80
                , skin: 'line'
                , loading: true
                , page: layui.laytpTable.pageFormatShow(page)
                , parseData: function (res) { //res 即为原始返回的数据
                    layui.laytpTable.setLimit('plugins', res.data.per_page);
                    return facade.parseTableData(res, true);
                }
                , done: function(res, curr, count, origin){
                    layui.laytpTable.done(res, curr, count, origin, laytpTableId);

                    var data = res.data;
                    var dropdownList = [];
                    var dk,key = 0;
                    for(dk in data){
                        var versions = data[dk].versions
                        dropdownList = [];
                        for(key in versions){
                            dropdownList[key] = {
                                id: 'version_list_' + data[dk].id,
                                title: versions[key].version_num + L('，依赖LT：') + versions[key].lt_version,//文字标题
                                data: {
                                    id: data[dk].id,
                                    alias: data[dk].alias,
                                    version_num: versions[key].version_num,
                                    lt_version: versions[key].lt_version,
                                }
                            }
                        }
                        layui.operationDropdown.render({
                            elem: '.version_list_' + data[dk].id,
                            width: 190,
                            options: dropdownList,
                            click: function(option){
                                var ltVersionArr = option.data.lt_version.split(' - ');
                                var ltVersionBoolean = true;
                                if(ltVersionArr.length == 2){
                                    if(parent.window.ltVersion < ltVersionArr[0] || parent.window.ltVersion > ltVersionArr[1]){
                                        ltVersionBoolean = false;
                                    }
                                }else{
                                    if(option.data.lt_version > parent.window.ltVersion){
                                        ltVersionBoolean = false;
                                    }
                                }
                                if(ltVersionBoolean){
                                    funController.installPlugin(option.data);
                                }else{
                                    facade.error(L('插件此版本依赖laytp版本为：') + option.data.lt_version + L('。 当前laytp版本为') + parent.window.ltVersion);
                                }
                            }
                        });
                    }
                }
                , cols: [function(){
                    let colsArr = [
                        {field: "name", title: L("插件名称"), align: "center", width: 140}
                        , {field: "category", title: L("所属分类"), align: "center", width: 100, templet:function(d){
                                return d.category ? d.category.name : '-';
                            }}
                        , {field: "desc", title: L("简介"), align: "center", width: 400}
                        , {field: "alias", title: L("别名"), align: "center"}
                        , {field: "img", title: L("插件图片"), align: "center", templet:function(d){
                                return d.imgFile ? laytp.tableFormatter.images(d.imgFile.path) : '-';
                            }}
                        , {field: "author", title: L("作者"), align: "center"}
                        , {field: "price", title: L("价格"), align: "center", templet:function(d){
                                return d.price > 0 ? "￥" + d.price/100 : L("免费");
                            }}
                        , {field: "download_num", title: L("下载次数"), align: "center"}
                        , {field: "version", title: L("当前版本"), align: "center", templet:function(d){
                                return d.version ? d.version : "-";
                            }}
                        , {field: "newest_version", title: L("最新版本"), align: "center", templet:function(d){
                                if(d.lastVersion){
                                    if(d.version){
                                        if(d.lastVersion.version_num > d.version){
                                            return "<span class=\"layui-badge-dot\"></span> " + d.lastVersion.version_num;
                                        }else{
                                            return d.lastVersion.version_num;
                                        }
                                    }else{
                                        return d.lastVersion.version_num;
                                    }
                                }else{
                                    return "-";
                                }
                            }}
                        , {field: "operation", title: L("操作"), align: "center", fixed: 'right', toolbar: "#default-bar", width: 240}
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
                    //自定义按钮点击事件
                    switch(obj.event){
                        // 会员信息
                        case "user":
                            facade.popupDiv({
                                title: L("会员信息"),
                                path: "/admin/plugins/login.html"
                            });
                            break;
                    }
                }
            });

            //监听数据表格[操作列]按钮点击事件
            layui.table.on("tool("+laytpTableId+")", function (obj) {
                var defaultTableTool = layui.context.get("defaultTableTool");
                if (defaultTableTool.indexOf(obj.event) !== -1) {
                    laytp.tableTool(obj);
                } else {
                    //自定义按钮点击事件
                    switch(obj.event){
                        // 卸载
                        case "uninstall":
                            facade.popupConfirm({
                                text: L("真的卸载吗？卸载前请确保已经备份数据库，卸载插件的同时会将插件相关数据库表一并卸载删除"),
                                route: window.apiPrefix + "uninstall",
                                data: {plugin: obj.data.alias}
                            }, function(res){
                                layui.context.put("pluginConf", res.data.pluginConf);//修改插件配置信息
                                layui.table.reloadData(laytpTableId);
                                parent.parent.renderMenu();//重新渲染菜单
                            });
                            break;
                        // 安装最新版本
                        case "installNewest":
                            var btnObj = $(this);
                            if(obj.data.lastVersion.lt_version > parent.window.ltVersion){
                                facade.error(L('请更新laytp核心版本后安装插件此版本。插件此版本依赖laytp核心版本为：') + obj.data.lastVersion.lt_version + L('。 laytp当前核心版本为') + parent.window.ltVersion);
                                return false;
                            }
                            funController.installPlugin(obj.data, btnObj);
                            break;
                    }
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

        // 安装插件函数封装
        funController.installPlugin = function(data, btnObj){
            var laytpGwToken = layui.context.get("laytpGwToken");
            if(!laytpGwToken){
                facade.popupDiv({
                    title: L("会员信息"),
                    path: "/admin/plugins/login.html"
                });
                return false;
            }
            var btnAnim;
            if(btnObj){
                btnAnim = layui.button.load({elem:btnObj});
            }
            facade.success(data.alias + L('插件正在安装中...'));
            layui.facade.ajax({
                route:"/admin.plugins/install",
                data:{
                    "plugin":data.alias,
                    "laytpGwToken":layui.context.get("laytpGwToken").token,
                    "pluginVersion":data.version_num,
                    "ltVersion":parent.window.ltVersion,
                }
            }).done(function(res){
                if(res.code === 0){
                    layui.context.put("pluginConf", res.data.pluginConf);//修改插件配置信息
                    layui.table.reloadData(laytpTableId);
                    parent.parent.renderMenu();//重新渲染菜单
                }else if(res.code === 1){
                    facade.popupDiv({
                        title: L("会员信息"),
                        path: "/admin/plugins/login.html"
                    });
                }else if(res.code === 2){
                    facade.popupDiv({
                        title: L("购买插件"),
                        path: "/admin/plugins/buy.html?name="+data.name+"&alias="+data.alias+"&price="+data.price
                    });
                }else if(res.code === 3){
                    facade.error(res["msg"]);
                }
                btnAnim && btnAnim.stop();
            }).fail(function(){
                btnAnim && btnAnim.stop();
            });
        }

        // 离线安装按钮渲染上传组件
        var offLineBtnAnim = '';
        var uploadInst = layui.upload.render({
            elem: $("button[lay-event='offLineInstall']") //绑定元素
            ,accept:"file"
            ,url: facade.compatibleApiRoute('/admin.plugins/offLineInstall') //上传接口
            ,field: "laytpUploadFile"
            ,choose: function (obj) {
                offLineBtnAnim = layui.button.load({elem:$("button[lay-event='offLineInstall']")});
            }
            ,done: function(res){
                if(res.code === 0){
                    facade.success(res.msg);
                    layui.context.put("pluginConf", res.data.pluginConf);//修改插件配置信息
                    layui.table.reloadData(laytpTableId);
                    parent.parent.renderMenu();//重新渲染菜单
                }else{
                    facade.error(res.msg);
                }
                offLineBtnAnim.stop();
            }
            ,error: function(){
                //请求异常回调
                offLineBtnAnim.stop();
            }
        });

        window.funController = funController;
    });
});