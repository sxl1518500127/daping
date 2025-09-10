/**
 * 语言包前端封装
 * @version: 1.0
 * @Author:  JunStar
 * @Date:    2025-8-4 20:23:19
 * @Last Modified by:   JunStar
 * @Last Modified time: 2025-8-4 20:23:19
 */
layui.define([
    "facade",           // 助手函数
    "context",
],function (exports) {
    let langKeyCodeArr = []; // 定义一个数组，用于存储当前页面调用过L函数的语言包key，最终一次性请求后端生成语言包接口
    // 语言包对象
    let laytpLang = {
        //清空多语言缓存
        clearCache: function(){
            layui.$(document).off('click', '.clearLangCache').on('click', '.clearLangCache', function (e) {
                facade.popupConfirm({
                    text: L('本次操作将会重新生成服务器的多语言包缓存，并更新服务器的多语言包版本。确定继续吗？'),
                    route: "lang.code/clearCache",
                },function(res){
                    if (res && res.code === 0) {
                        top.location.reload();
                    }
                });
            });
        },
        //获取当前页面调用过L函数的语言包key
        getLangKeyCodeArr: function(){
            return langKeyCodeArr;
        },
        // 获取语言包版本
        getLangVersion: function(){
            return layui.context.get("langVersion") ?? "";
        },
        // 获取语言包类型
        getLangType: function(){
            var langType = layui.context.get("langType");
            if(langType === null || langType === "null" || langType === "undefined" || langType === undefined){
                langType = "zh-CN";
            }
            layui.context.put("langType", langType);
            return langType;
        },
        // 设置语言包类型
        setLangType: function(langType){
            if(langType === null || langType === "null"){
                langType = "zh-CN";
            }
            layui.context.put("langType", langType);
        },
        // 获取语言包列表
        getLangCode: function(){
            return layui.context.get("langCode") ?? {};
        },
        // 语言包初始化
        init: function(){
            var dfd = $.Deferred();
            // ajax请求语言包版本，对比本地版本，不一致则更新
            layui.facade.ajax({
                route: "lang.code/version",
                successAlert: false,
            }).done(function (resVersion) {
                if (resVersion.data.version !== laytpLang.getLangVersion()) {
                    layui.context.put("langVersion", resVersion.data.version);
                    layui.facade.ajax({
                        route: "lang.code/getLangCode",
                        data: {
                            lang: laytpLang.getLangType()
                        },
                        successAlert: false,
                    }).done(function (resLangCode) {
                        layui.context.put("langCode", resLangCode.data);
                        dfd.resolve(resVersion); // 成功
                    });
                }else{
                    dfd.resolve(resVersion);
                }
            });
            return dfd.promise();
        },
        // 编辑语言包
        editLang: function(){
            // ajax请求语言包版本，对比本地版本，不一致则更新
            layui.facade.ajax({
                route: "lang.code/version",
                successAlert:false,
            }).done(function(resVersion){
                if(resVersion.data.version !== laytpLang.getLangVersion()){
                    layui.context.put("langVersion", resVersion.data.version);
                    layui.facade.ajax({
                        route: "lang.code/getLangCode",
                        data: {
                            lang: laytpLang.getLangType()
                        },
                        successAlert:false,
                    }).done(function(resLangCode){
                        layui.context.put("langCode", resLangCode.data);
                        parent.layui.layer.close(parent.layui.layer.getFrameIndex(window.name));//关闭当前页
                        parent.layui.table.reloadData("laytp-table");
                    });
                }
            });
        },
        // 切换语言包
        switchLang: function(langType){
            layui.context.del('langCode');
            layui.context.del('langVersion');
            layui.facade.setAjaxHeaders('Accept-Language', langType);
            layui.facade.ajax({
                route: "lang.code/version",
                successAlert:false,
            }).done(function(resVersion){
                if(resVersion.data.version !== laytpLang.getLangVersion()){
                    layui.facade.ajax({
                        route: "lang.code/getLangCode",
                        data: {
                            lang: langType
                        },
                        successAlert:false,
                    }).done(function(resLangCode){
                        laytpLang.setLangType(langType);
                        layui.context.put("langCode", resLangCode.data);
                        layui.context.put("langVersion", resVersion.data.version);
                        // TODO 为了不刷新整个页面，这里可能要做修改，重新刷新菜单和当前活动的Tab窗口
                        location.reload();
                    });
                }
            });
        },
        // 批量生成语言包
        batchGenerateLang: function (keys) {
            const autoCreateApiLanguagePack = layui.context.get('autoCreateApiLanguagePack');
            if(autoCreateApiLanguagePack === 1){
                if(langKeyCodeArr.length > 0){
                    layui.facade.ajax({
                        route: "lang.code/batchGenerateLang",
                        data: { langKeyCodeArr: langKeyCodeArr },
                        successAlert: false,
                        errorAlert: false
                    }).done(function (res) {
                        if (res && res.code === 0) {
                            // 清旧缓存（让版本和词典都按新值来）
                            layui.context.del('langCode');
                            layui.context.del('langVersion');

                            // 5) 取最新版本号
                            layui.facade.ajax({
                                route: "lang.code/version",
                                successAlert: false
                            }).done(function (resVersion) {
                                var newVer = resVersion && resVersion.data && resVersion.data.version;
                                var curVer = laytpLang.getLangVersion && laytpLang.getLangVersion();

                                // 6) 只有当版本变化时才拉取全量语言包，减少一次 IO
                                if (newVer && newVer !== curVer) {
                                    layui.facade.ajax({
                                        route: "lang.code/getLangCode",
                                        data: { lang: laytpLang.getLangType() },
                                        successAlert: false
                                    }).done(function (resLangCode) {
                                        if (resLangCode && resLangCode.data) {
                                            layui.context.put("langVersion", newVer);
                                            layui.context.put("langCode", resLangCode.data);
                                        }
                                    });
                                }
                            });
                        }
                    });
                }
            }
        }
    }

    laytpLang.clearCache();
    exports("laytpLang", laytpLang);

    // 扩充语言包函数，提供给模板和JS调用语言包
    window.L = function(langKeyCode){
        const autoCreateApiLanguagePack = layui.context.get('autoCreateApiLanguagePack');
        const langCodeObj = layui.laytpLang.getLangCode();
        const langType = layui.laytpLang.getLangType();
        if(langCodeObj.hasOwnProperty(langType)){
            if(langCodeObj[langType].hasOwnProperty(langKeyCode)){
                return langCodeObj[langType][langKeyCode];
            }else{
                if(langKeyCodeArr.indexOf(langKeyCode) === -1 && autoCreateApiLanguagePack === 1){
                    langKeyCodeArr.push(langKeyCode);
                }
                return langKeyCode;
            }
        }else{
            if(langKeyCodeArr.indexOf(langKeyCode) === -1 && autoCreateApiLanguagePack === 1){
                langKeyCodeArr.push(langKeyCode);
            }
            return langKeyCode;
        }
    }
});