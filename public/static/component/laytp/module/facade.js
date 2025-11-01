/**
 * 常用函数库
 * @version: 2.0
 * @Author:  JunStar
 * @Date:    2020-7-22 20:16:03
 * @Last Modified by:   JunStar
 * @Last Modified time: 2020-08-28 18:15:28
 */
layui.define([
    "context",
    "notice",
    "popup",
],function (exports) {
    const MOD_NAME = "facade";
    let $ = layui.$;

    let facade = {
        arrayToUrlParams: function (paramsArray) {
            var urlParams = [];
            for (let key in paramsArray) {
                urlParams.push(encodeURIComponent(key) + '=' + encodeURIComponent(paramsArray[key]));
            }
            return urlParams.join('&');
        },
        /**
         * 当前是否为与移动端
         * */
        isMobile: function () {
            if ($(window).width() <= 768) {
                return true;
            }
            return false;
        },

        //获取是否为静态界面独立域名部署模式
        isAdminDomainModel: function () {
            return (localStorage.getItem('adminDomainModel') === 'true');
        },

        /**
         * 兼容Html页面path
         *  兼容单域名和多域名部署
         * @param htmlPath
         * @returns {string}
         */
        compatibleHtmlPath: function (htmlPath) {
            if (facade.isAdminDomainModel()) {
                if (htmlPath.substring(0, 7) === '/admin/') {
                    htmlPath = '/' + htmlPath.substring(7);
                }
            } else {
                if (htmlPath.substring(0, 7) !== '/admin/') {
                    htmlPath = '/admin/' + facade.ltrim(htmlPath, '/');
                }
            }
            return htmlPath;
        },

        /**
         * 兼容Api地址
         *  兼容单域名和多域名部署
         * @param apiPath
         * @returns {string}
         */
        compatibleApiRoute: function (apiRoute) {
            if (facade.getAdminApiDomain()) {
                if (apiRoute.substring(0, 7) === '/admin.' && apiRoute.substring(0, 8) !== '/plugin/') {
                    apiRoute = '/' + apiRoute.substring(7);
                }
            } else {
                if (apiRoute.substring(0, 7) !== '/admin.' && apiRoute.substring(0, 8) !== '/plugin/') {
                    apiRoute = '/admin.' + facade.ltrim(apiRoute, '/');
                }
            }
            return apiRoute;
        },

        /**
         * 根据路由获取Api请求地址
         *  兼容单域名和多域名部署
         * @param apiRoute
         * @returns {string}
         */
        getApiUrlByRoute: function (apiRoute) {
            return facade.getAdminApiDomain() + facade.compatibleApiRoute(apiRoute);
        },

        //获取静态资源访问域名
        getStaticDomain: function () {
            return localStorage.getItem('staticDomain');
        },

        //获取后台接口访问域名
        getAdminApiDomain: function () {
            return localStorage.getItem('adminApiDomain');
        },

        //获取文件后缀名
        getFileExt: function (filename) {
            return filename.substring(filename.lastIndexOf('.') + 1);
        },

        //判断是否为数组
        isArray: function (obj) {
            return obj instanceof Array;
        },

        //下划线转驼峰
        underlineToCamel: function (str, firstUpper) {
            let ret = str.toLowerCase();
            ret = ret.replace(/_([\w+])/g, function (all, letter) {
                return letter.toUpperCase();
            });
            if (firstUpper) {
                ret = ret.replace(/\b(\w)(\w*)/g, function ($0, $1, $2) {
                    return $1.toUpperCase() + $2;
                });
            }
            return ret;
        },

        //驼峰转下划线
        camelToUnderline: function (str, upper) {
            const ret = str.replace(/([A-Z])/g, "_$1");
            if (upper) {
                return ret.toUpperCase();
            } else {
                return ret.toLowerCase();
            }
        },

        //首字母大写
        ucFirst: function (str) {
            let ret = str.toLowerCase();
            ret = ret.replace(/\b(\w)(\w*)/g, function ($0, $1, $2) {
                return $1.toUpperCase() + $2;
            });
            return ret;
        },

        //获取表单中编辑器的内容设置到表单元素中
        setEditorField: function (data) {
            let obj = $(".editor");
            if (obj.length > 0) {
                layui.each(obj, function (key, item) {
                    let id = $(item).data('id');
                    let type = $(item).data('type');
                    let pluginConf = layui.context.get("pluginConf");
                    if (facade.inArray("ueditor", pluginConf.installedEditor)) {
                        try {
                            data.field[id] = $(item)[0].contentWindow.getEditorContent();//这一句不能省略，否则第一次提交表单时会获取不到值
                        } catch (e) {
                            throw new Error(type + L('编辑器未初始化完成，请勿提交表单'));
                        }
                    }

                    // meditor编辑器有两个内容，
                    // 一个是Markdown语法的内容，一个是html标记的内容，
                    // html标记的内容会存入字段，如果需要存储Markdown语法的内容，自行在控制器中加入代码存储
                    if (facade.inArray("meditor", pluginConf.installedEditor)) {
                        if (type === "meditor") {
                            try {
                                data.field[id + "_html"] = $(item)[0].contentWindow.getHtmlContent();//这一句不能省略，否则第一次提交表单时会获取不到值
                            } catch (e) {
                                throw new Error(type + L('编辑器未初始化完成，请勿提交表单'));
                            }
                        }
                    }
                });
            }
            return data;
        },

        /**
         * 设置cookie
         * @param name
         * @param value
         * @param Days 有效天数
         *  - 为0时，有效期与会话Session一致
         *  - 大于0，有效期为天数
         *  - 小于0，删除cookie
         */
        setCookie: function (name, value, Days) {
            let exp = new Date();
            let expires = 0;
            if (Days === undefined) {
                Days = 0;
            }
            if (Days > 0) {
                exp.setTime(exp.getTime() + Days * 24 * 60 * 60 * 1000);
                expires = exp.toGMTString();
            } else if (Days == 0) {
                expires = 0;
            } else {
                exp.setTime(exp.getTime() - 1);
                expires = exp.toGMTString();
            }
            document.cookie = name + "=" + escape(value) + ";expires=" + expires + ";path=/";
        },

        //获取cookie
        getCookie: function (name) {
            let arr = document.cookie.match(new RegExp("(^| )" + name + "=([^;]*)(;|$)"));
            if (arr != null) {
                return (arr[2]);
            } else {
                return "";
            }
        },

        //删除cookie
        delCookie: function (name) {
            let cookieVal = facade.getCookie(name);
            if (cookieVal != null) {
                facade.setCookie(name, "", -1);
            }
        },

        // 清空所有缓存数据
        // 不清空与主题样式有关的数据缓存
        clearCache: function () {
            var themeStorageKeys = ['theme-color', 'theme-menu', 'theme-color-context', 'langVersion', 'langType', 'langCode'];
            var reserveStorage = {};
            themeStorageKeys.forEach(function (item) {
                reserveStorage[item] = localStorage.getItem(item);
            });
            localStorage.clear();
            themeStorageKeys.forEach(function (item) {
                if(reserveStorage[item] != null && reserveStorage[item] !== undefined && reserveStorage[item] !== "null" && reserveStorage[item] !== "undefined"){
                    localStorage.setItem(item, reserveStorage[item]);
                }
            });
            sessionStorage.clear();
            var tokenKey = layui.context.get("tokenCookieKey") ? layui.context.get("tokenCookieKey") : "laytpAdminToken";
            facade.delCookie(tokenKey);
        },

        //layer提示操作成功
        success: function (text) {
            top.layui.notice.success(text);
        },

        /**
         * layer操作失败提示
         * @param text  提示内容
         * @param title 弹窗标题
         * @param callback  点击确定后的匿名回调函数
         */
        error: function (text, title, callback) {
            top.layui.notice.error(text);
            // if (title === undefined) {
            //     title = "错误提示信息"
            // }
            // let options = {
            //     closeBtn: 0
            //     , btnAlign: "r"
            //     , skin: "laytp"
            //     , title: title
            //     , yes: function () {
            //         if (typeof callback === "function") {
            //             callback();
            //         }
            //         layui.layer.close(alertLayer);
            //     }
            // };
            // let alertLayer = layui.layer.alert(text, options);
        },

        //layer提示框
        /**
         * layer提示框
         * @param options 提示框参数
         *  - text  提示内容
         *  - title 弹窗标题
         *  - btnTitle 按钮标题
         * @param callback 匿名回调函数
         */
        alert: function (options, callback) {
            layui.layer.alert(options.text ? options.text : "", {
                closeBtn: 0
                , title: options.title ? options.title : L("提示信息")
                , btn: options.btnTitle ? [options.btnTitle] : [L("确定")]
            }, callback);
        },

        //layer加载层
        loading: function (type) {
            if (type == null) {
                type = 0;
            }
            return layui.layer.load(type, {shade: 0.1});
        },

        //关闭layer加载层
        closeLoading: function (loading) {
            return layui.layer.close(loading);
        },

        /**
         * 根据Api请求的路由和需要传递的参数组合成url
         *  兼容单域名部署和多域名部署
         * @param route string
         * @param params object
         * @returns {string}
         */
        url: function (route, params) {
            let count = 0;
            let k;
            for (k in params) {
                if (params.hasOwnProperty(k)) {
                    count++;
                }
            }
            if (typeof params !== "undefined" && count > 0) {
                params = $.param(params);
            } else {
                params = "";
            }
            route = "/" + route.replace(/(^\/)|(\/$)/, "");
            route = facade.getApiUrlByRoute(route);
            return params ? route + "?" + params : route;
        },

        //组装成插件url
        pluginUrl: function (plugin, path, params) {
            let count = 0;
            let k;
            for (k in params) {
                if (params.hasOwnProperty(k)) {
                    count++;
                }
            }
            if (typeof params !== "undefined" && count > 0) {
                let urlParams = {}, key;
                for (key in params) {
                    if (params[key]) urlParams[key] = params[key];
                }
                params = $.param(urlParams);
                let reg = new RegExp("=", "g");
                params = params.replace(reg, "/");
                let reg_1 = new RegExp("&", "g");
                params = params.replace(reg_1, "/");
                params = "/" + params;
            } else {
                params = "";
            }
            path = "/" + path.replace(/(^\/)|(\/$)/, "");
            return "/plugin/" + plugin + path + params;
        },

        //跳转页面，传入path，兼容单域名部署模式和多域名部署模式
        redirect: function (path) {
            top.location.href = facade.compatibleHtmlPath(path);
        },

        //跳转指定url页面
        redirectUrl: function (url) {
            top.location.href = url;
        },

        //设置请求头
        setAjaxHeaders: function (key, value) {
            var ajaxHeaders = layui.context.get("ajaxHeaders");
            ajaxHeaders[key] = value;
            layui.context.put("ajaxHeaders", ajaxHeaders);
        },

        getStaticVersion: function () {
            return $.ajax({
                timeout: 30000,
                headers: layui.context.get("ajaxHeaders"),
                xhrFields: { withCredentials: false },
                url: facade.url("/admin.common/getStaticVersion"),
                async: true,
                type: "GET",
                contentType: "application/json",
                dataType: "json"
            }).done(function(ajaxReturn){
                if(ajaxReturn.code === 0) {
                    //async: true是冗余设置的，定义ajax使用异步请求
                    //单个ajax的同步请求也会造成页面卡顿
                    //循环请求更加需要设置成异步请求
                    let localVersion = localStorage.getItem("adminStaticVersion");
                    if (localVersion !== ajaxReturn.data.version) {
                        top.facade.alert({
                            text : L('系统更新，请点击确定，刷新页面进行更新'),
                            title : L('系统更新'),
                            btnTitle : L('确定'),
                        }, function () {
                            top.location.reload();
                        });
                    }
                }
            });
        },

        /**
         * ajax封装
         * @param options
         *  options.route          route和url二选一，优先使用route，请求接口的路由，函数内部会自行兼容单域名和多域名部署模式
         *  options.url            route和url二选一，请求接口的完整url地址，如果仅设置了url参数，那么url的值是什么，ajax请求的地址就是什么
         *  options.data           请求参数,调用时允许设置成对象，封装函数会判断为对象时，自动转换成json字符串，支持FormData对象，封装函数会判断为FormData对象时，自动进行文件上传
         *  options.type           请求方式,默认为POST
         *  options.async          是否异步请求，默认为true，是异步请求
         *  options.contentType    参数传递的格式，默认application/json
         *  options.dataType       解析数据返回的格式，默认json
         *  options.successAlert   请求成功是否弹窗提示，默认true
         *  options.errorAlert     请求失败是否弹窗提示，默认true
         *  options.exceptionAlert 请求异常是否弹窗提示，默认true
         *  options.showLoading    是否显示加载层，默认false，不显示加载层
         *  options.headers        ajax请求时，需要传递的headers，默认值使用ajaxHeaders全局变量进行定义
         *  options.btnAnim        ajax请求是点击一个按钮触发的。在调用ajax方法之前初始化按钮的动画效果，然后在调用ajax的时候将此动画效果传入，ajax方法后续会自动处理这个动画效果的还原
         *  options.onProgress     function (percent) {} 更新行进度，仅文件上传时有效
         * @returns {PromiseLike<T | never> | Promise<T | never> | *}
         */
        ajax: function (options) {
            if (!options.url && !options.route) {
                return facade.error("facade.ajax()未定义options.url和options.route");
            }
            if (options.route) {
                options.url = facade.getAdminApiDomain() + facade.compatibleApiRoute(options.route);
            }
            if (options.showLoading == null) options.showLoading = false;
            let loading;
            if (options.showLoading) {
                loading = facade.loading();
            }
            if (options.successAlert == null) options.successAlert = true;
            if (options.errorAlert == null) options.errorAlert = true;
            if (options.exceptionAlert == null) options.exceptionAlert = true;
            if (options.async == null) options.async = true;
            if (options.type == null) options.type = "POST";
            if (options.dataType == null) options.dataType = "json";
            if (options.data == null) options.data = {};
            if (options.headers == null) options.headers = layui.context.get("ajaxHeaders");

            // ========= 新增：识别 FormData，自动配置上传所需参数 =========
            const isFormData = (typeof FormData !== 'undefined') && (options.data instanceof FormData);
            if (options.contentType == null) {
                // 默认还是 x-www-form-urlencoded，但若是 FormData 就自动 false
                options.contentType = isFormData ? false : "application/x-www-form-urlencoded";
            }
            if (options.processData == null) {
                // 非 FormData 场景保持 jQuery 默认（true）；FormData 必须 false
                options.processData = !isFormData;
            }

            // 仅当是“对象 + application/json”时才 stringify，避免误处理 FormData
            if (!isFormData && typeof options.data === "object" && options.contentType === "application/json") {
                options.data = JSON.stringify(options.data);
            }
            // ========= 新增结束 =========

            return $.ajax({
                timeout: 30000,
                headers: options.headers,
                complete: function () {
                    if (options.showLoading) {
                        facade.closeLoading(loading);
                    }
                },
                xhrFields: { withCredentials: false },
                url: options.url,
                async: options.async,
                data: options.data,

                // 透传两项关键参数（新增）
                contentType: options.contentType,
                processData: options.processData,

                type: options.type,
                dataType: options.dataType,
                success: function (res, statusText, xhr) {
                    if (xhr.status === 204) {
                        facade.error(L("后端接口没有返回结果"), L("异常提示"));
                    }
                    if (res.code === 10401) {
                        layui.popup.failure(res["msg"], function () {
                            facade.redirect("/admin/login.html");
                        });
                    }
                    if (options.errorAlert && res.code === 1) {
                        facade.error(res["msg"]);
                    }
                    if (options.successAlert && res["code"] === 0) {
                        facade.success(res["msg"]);
                    }
                    if (options.errorAlert && res.code > 10000) {
                        facade.error(res["msg"]);
                    }
                    if(options.btnAnim){
                        options.btnAnim.stop();
                    }
                },
                error: function (xhr) {
                    if (options.exceptionAlert) {
                        if (xhr.status === 0) {
                            facade.error(L('Ajax请求') + '【' + options.url + '】' + L('时出现网络错误'));
                        } else {
                            if (xhr["responseJSON"] === undefined) {
                                facade.error(xhr["responseText"]);
                            } else {
                                facade.error("[Message:]" + xhr["responseJSON"]["message"] + "<br /><br />[File:]" + xhr["responseJSON"]["traces"][0]["file"] + "<br /><br />[Line:]" + xhr["responseJSON"]["traces"][0]["line"], L("异常提示"));
                            }
                        }
                    }
                    if(options.btnAnim){
                        options.btnAnim.stop();
                    }
                },
                xhr: function () {
                    const xhr = $.ajaxSettings.xhr();
                    if (xhr.upload && typeof options.onProgress === 'function') {
                        xhr.upload.onprogress = function (e) {
                            if (e.lengthComputable) {
                                options.onProgress(Math.round(e.loaded / e.total * 100), e);
                            }
                        };
                    }
                    return xhr;
                },
            });
        },

        // fetch原生方式，文件下载，支持流式下载
        fetchDownload: async function ({ url, route, method='POST', data=null, fileName, onProgress, timeout=600000, btnAnimElem =  null}) {
            if(btnAnimElem){
                var btnAnim = layui.button.load({elem: btnAnimElem});
            }

            const finalUrl = route ? (facade.getAdminApiDomain() + facade.compatibleApiRoute(route)) : url;

            // body
            let body;
            let hdrs = Object.assign({}, layui.context.get('ajaxHeaders'));
            if (data instanceof FormData) {
                body = data;
            } else if (typeof data === 'object' && data !== null) {
                hdrs['Content-Type'] = hdrs['Content-Type'] || 'application/x-www-form-urlencoded;charset=UTF-8';
                const sp = new URLSearchParams();
                Object.keys(data).forEach(k => {
                    const v = data[k];
                    if (Array.isArray(v)) v.forEach(x => sp.append(k, x));
                    else if (v != null) sp.append(k, v);
                });
                body = sp;
            } else if (typeof data === 'string') {
                body = data; // 外部自定 content-type
            }

            const controller = new AbortController();
            const t = setTimeout(() => controller.abort(), timeout);

            try {
                const res = await fetch(finalUrl, {
                    method: method.toUpperCase(),
                    headers: hdrs,
                    body: method.toUpperCase()==='GET'?undefined:body,
                    credentials: 'omit',
                    signal: controller.signal
                });

                const ct = (res.headers.get('Content-Type') || '').toLowerCase();
                const total = Number(res.headers.get('Content-Length') || 0);

                // 进度（可选）
                if (onProgress && res.body && total > 0 && 'getReader' in res.body) {
                    const reader = res.body.getReader();
                    let loaded = 0, chunks = [];
                    while (true) {
                        const { done, value } = await reader.read();
                        if (done) break;
                        chunks.push(value);
                        loaded += value.byteLength;
                        try { onProgress(loaded, total); } catch(_) {}
                    }
                    await save(new Blob(chunks));
                } else {
                    await save(await res.blob());
                }

                async function save(blob) {
                    // 若后端返回 JSON/文本，先提示错误
                    if (/application\/json|text\/plain|text\/html/.test(ct)) {
                        const text = await blob.text();
                        try {
                            const obj = JSON.parse(text);
                            return alert(obj.msg || obj.message || text || '下载失败');
                        } catch { return alert(text || '下载失败'); }
                    }
                    // 文件名
                    let name = fileName || 'download_' + Date.now();
                    const cd = res.headers.get('Content-Disposition') || '';
                    let m = /filename\*\s*=\s*(?:UTF-8'')?([^;]+)/i.exec(cd);
                    if (m) name = decodeURIComponent(m[1].replace(/["']/g, ''));
                    else { m = /filename\s*=\s*([^;]+)/i.exec(cd); if (m) name = decodeURIComponent(m[1].replace(/["']/g, '')); }
                    if (!/\.[a-z0-9]{2,8}$/i.test(name)) {
                        if (ct.includes('spreadsheetml') || ct.includes('excel')) name += '.xlsx';
                        else if (ct.includes('csv')) name += '.csv';
                        else if (ct.includes('ods')) name += '.ods';
                    }
                    const blobUrl = (window.URL||window.webkitURL).createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = blobUrl; a.download = name;
                    document.body.appendChild(a); a.click(); a.remove();
                    (window.URL||window.webkitURL).revokeObjectURL(blobUrl);
                }
            } finally {
                clearTimeout(t);
                if(btnAnimElem && btnAnim){
                    btnAnim.stop();
                }
            }
        },

        /**
         * 去掉字符串左右两端指定字符
         * @param str 需要处理的字符串
         * @param char 字符，为空时表示去除空格
         */
        trim: function (str, char) {
            if (char) {
                return str.replace(new RegExp("^\\" + char + "+|\\" + char + "+$", "g"), "");
            } else {
                return str.replace(/^\s+|\s+$/g, "");
            }
        },

        /**
         * 去除字符串左侧指定字符
         * @param str 需要处理的字符串
         * @param char 字符，为空时表示去除空格
         */
        ltrim: function (str, char) {
            if (char) {
                return str.replace(new RegExp("^\\" + char + "+", "g"), "");
            } else {
                return str.replace(/^\s+|\s+$/g, "");
            }
        },

        /**
         * 去除字符串右侧指定字符
         * @param str 需要处理的字符串
         * @param char 字符，为空时表示去除空格
         */
        rtrim: function (str, char) {
            if (char) {
                return str.replace(new RegExp("\\" + char + "+$", "g"), "");
            } else {
                return str.replace(/^\s+|\s+$/g, "");
            }
        },

        /**
         * 判断元素value是否存在于array数组中
         * @param value
         * @param array
         * @returns {boolean}
         */
        inArray: function (value, array) {
            let key;
            for (key in array) {
                if (array[key] == value) {
                    return true;
                }
            }
            return false;
            // let index = $.inArray(value, array);
            // return index >= 0;
        },

        /**
         * 从当前url中获取参数
         * @param name 参数名称
         * @returns {string}
         */
        getUrlParam: function (name) {
            let sear = window.location.search.substr(1);
            let reg = new RegExp("(^|&)" + name + "=([^&]*)(&|$)");
            let r = sear.match(reg);
            return r ? sear.match(reg)[2] : "";
        },

        /**
         * 转义html
         * @param s
         * @returns {string}
         */
        encodeHtml: function (s) {
            return (typeof s != "string") ? s :
                s.replace(/"|&|'|<|>|[\x00-\x20]|[\x7F-\xFF]|[\u0100-\u2700]/g,
                    function ($0) {
                        var c = $0.charCodeAt(0), r = ["&#"];
                        c = (c == 0x20) ? 0xA0 : c;
                        r.push(c);
                        r.push(";");
                        return r.join("");
                    });
        },

        //修改浏览器地址栏地址和标题栏标题
        editHistory: function (url) {
            let stateObject = {};
            let title = L("LayTp极速后台开发框架");
            history.replaceState(stateObject, title, url);
        },

        /**
         * 封装弹出层
         * @param options
         * //{
         *  title  必设，弹出层标题
         *  type   非必设，弹出层类型，1=页面层，2=iframe层，默认2
         *  path   当type=2时有效，url和path二选一，优先使用path，请求的静态文件path，例:plugin/core/auth.menu/add.html，函数内部会自动兼容单域名和多域名部署模式
         *  url    当type=2时有效，url和path二选一，优先使用path，弹窗内容的完整url，例:http://www.baidu.com/index.html
         *  content 当type=1时有效，传弹窗中需要展示的html文本内容
         *  anim 动画效果，默认空，slideLeft
         *  offset 弹窗位置，默认auto，上下左右居中
         *  shade  非必设，阴影，默认0.0001
         *  width  非必设，宽度，单位支持px和%，默认，手机模式下100%，PC模式下90%
         *  height 高度，单位支持px和%，默认，手机模式下100%，PC模式下90%
         *  closeBtn layer提供了两种风格的关闭按钮，可通过配置1和2来展示，如果不显示，则closeBtn: 1
         *  success 弹窗成功后的回调函数
         *  yes 确定按钮回调
         *  cancel 右上角关闭按钮触发的回调
         *  end 层销毁后触发的回调
         * }
         */
        popupDiv: function (options) {
            let loading = facade.loading();
            if (!options.title) {
                facade.error("facade.popupDiv()没有设置title");
                facade.closeLoading(loading);
                return false;
            }
            if (options.type == null) {
                options.type = 2;
            }
            if (options.type === 2) {
                if (!options.url && !options.path) {
                    facade.error("title为" + options.title + "的facade.popupDiv()的url和path参数都没有设置");
                    facade.closeLoading(loading);
                    return false;
                }
            } else {
                if (!options.content) {
                    facade.error("title为" + options.title + "的facade.popupDiv()的content参数没有设置");
                    facade.closeLoading(loading);
                    return false;
                }
            }
            if (!options.width) {
                options.width = facade.isMobile() ? '100%' : '90%';
            }
            if (!options.height) {
                options.height = facade.isMobile() ? '100%' : '90%';
            }
            if (options.shade === undefined) options.shade = 0.03;
            if (options.path) {
                if (options.path.indexOf("?") !== -1) {
                    options.url = facade.compatibleHtmlPath(options.path) + "&f=" + Math.random();
                } else {
                    options.url = facade.compatibleHtmlPath(options.path) + "?f=" + Math.random();
                }
            }
            if (options.closeBtn == null) {
                options.closeBtn = 1;
            }
            if (options.anim == null) {
                // options.anim = 'slideLeft';
            }
            if (options.offset == null) {
                options.offset = 'auto';
            }
            if (options.success == null) {
                options.success = function () {
                    if (options.type === 1) {
                        layui.form.render();
                        layui.laytpForm.render();
                    }
                    facade.closeLoading(loading);
                }
            }
            let layerDivConfig = {
                type: options.type
                , title: options.title
                , anim: options.anim
                , shade: options.shade
                , shadeClose: true
                , content: (options.type === 2) ? options.url : options.content
                , area: [options.width, options.height]
                , maxmin: true
                , skin: "laytp"
                , offset: options.offset
                , closeBtn: options.closeBtn
                , success: options.success
                , yes: options.yes
                , cancel: options.cancel
                , end: options.end
            };
            return layui.layer.open(layerDivConfig);
        },

        /**
         * 点击按钮打开新的tab menu
         * @param options
         * {
         *     id : "菜单ID，用于菜单自动选中，允许不传",
         *     title : "tab菜单的名称",
         *     url : "必填,弹窗展示的静态文件url",
         * }
         */
        openTabMenu: function (options) {
            if (parent.config.tab.multiTab) {
                parent.bodyTab.addTabOnly({
                    id: options.id,
                    title: options.title,
                    url: options.url,
                    icon: "",
                    close: true
                }, 300);
            } else {
                parent.bodyFrame.changePage(options.url, "", true);
            }
        },

        /**
         * 封装弹出确认框
         * @param options
         * {
         *  text: 弹窗确认框的文本
         *  route route和url二选一，优先使用route，请求接口的路由，函数内部会自行兼容单域名和多域名部署模式
         *  url   route和url二选一，请求接口的完整url地址，如果仅设置了url参数，那么url的值是什么，ajax请求的地址就是什么
         *  data: 路由参数
         * }
         * @param callback
         * @returns {boolean}
         */
        popupConfirm: function (options, callback) {
            if (!options.url && !options.route) {
                facade.error(L("facade.popupConfirm()没有设置options.url和options.route"));
                return false;
            }
            if (options.params === undefined) {
                options.params = {};
            }
            let layerConfirm = layui.layer.confirm(options.text, {
                title: L("确认继续"),
                skin: "laytp",
                btn: [L('确定'), L('取消')]
            }, function () {
                facade.ajax({
                    route: options.route,
                    url: options.url,
                    data: options.data,
                    showLoading: true
                }).done(function (res) {
                    if (res.code === 0) {
                        if (typeof callback === "function") {
                            callback(res);
                        } else {
                            if (typeof funController !== "undefined" && typeof funController.tableRender === "function") {
                                funController.tableRender();
                            }
                            if (typeof funRecycleController !== "undefined" && typeof funRecycleController.tableRender === "function") {
                                funRecycleController.tableRender();
                            }
                        }
                    }
                });
                layui.layer.close(layerConfirm);
            });
        },

        //获取树插件选中的项
        getTreeCheckedIds: function (jsonObj) {
            let id = "";
            $.each(jsonObj, function (index, item) {
                if (id != "") {
                    id = id + "," + item.id;
                } else {
                    id = item.id;
                }
                let i = facade.getTreeCheckedIds(item.children);
                if (i != "") {
                    id = id + "," + i;
                }
            });
            return id;
        },

        /**
         * 判断当前后台管理员，是否拥有某个节点的权限
         * @param path 完整的路由地址，例：apiPrefix + "add"
         *             这里一开始设计的是，只需要传递action，
         *             但是为了能自定义开发，能在页面上展示一个跨应用的按钮且进行权限控制，这里需要传递完整的路由地址
         * @returns {boolean}
         */
        hasAuth: function (path) {
            var authList = layui.context.get('authList');
            var ruleList = [], key;
            for (key in authList) {
                if (authList[key]['rule']) {
                    ruleList.push(authList[key]['rule']);
                }
            }
            if (facade.isAdminDomainModel()) {
                if (path.substring(0, 7) === '/admin.') {
                    path = '/' + path.substring(7);
                }
            }
            if (facade.inArray(path, ruleList)) {
                return true;
            } else {
                return false;
            }
        },

        /**
         * 格式化数据表格的数据
         * @param res
         * @param isPage
         * @returns {boolean | {code: *, msg: *, count: PaymentItem | number | p.fileLength, data: *}}
         */
        parseTableData: function (res, isPage) {
            if (!res) {
                top.facade.error(L('接口返回结果为空'));
                return false;
            }
            if (res.code === 10401) {
                layui.popup.failure(res["msg"], function () {
                    top.facade.redirect("/admin/login.html");
                });
            }
            if (isPage !== false) {
                return {
                    "code": res.code, //解析接口状态
                    "msg": res.msg, //解析提示文本
                    "count": res.data.total, //解析数据长度
                    "data": res.data.data //解析数据列表
                };
            } else {
                return {
                    "code": res.code, //解析接口状态
                    "msg": res.msg, //解析提示文本
                    "count": res.data.length, //解析数据长度
                    "data": res.data //解析数据列表
                };
            }
        },

        /**
         * 删掉所有iframe区域的加载层
         */
        removeAllIframeLoading: function () {
            top.$("#content").find("[id^='laytp-tab-loading']").remove();
        },

        /**
         * 删除数组指定元素
         * @param arr
         * @param delVal
         */
        arrayRemoveItem: function (arr, delVal) {
            if (arr instanceof Array) {
                var index = arr.indexOf(delVal);
                if (index > -1) {
                    arr.splice(index, 1);
                }
            }
        },

        // 获取对象属性，如果对象不存在此属性，就返回空字符串
        getObjAttr: function (object, attr) {
            if (object.hasOwnProperty(attr)) {
                return object[attr];
            } else {
                return '';
            }
        },

        getLimit: function (key) {
            var allLimit = layui.context.get('allLimit');
            if (!allLimit) {
                allLimit = {};
            }
            if (!allLimit[key]) {
                return 20;
            }
            return allLimit[key];
        },

        setLimit: function (key, limit) {
            var allLimit = layui.context.get('allLimit');
            if (!allLimit) {
                allLimit = {};
            }
            allLimit[key] = limit;
            layui.context.put('allLimit', allLimit);
            return true;
        },

        downloadImg: function (imgUrl, imgTitle) {
            var img = new Image();
            img.src = imgUrl;
            // 必须设置，否则canvas中的内容无法转换为blob
            img.setAttribute('crossOrigin', 'Anonymous');
            img.onload = function () {
                var canvas = document.createElement('canvas');
                canvas.width = img.width;
                canvas.height = img.height;
                // 将img中的内容画到画布上
                canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                // 将画布内容转换为Blob
                canvas.toBlob(blob => {
                    // blob转为同源url
                    var blobUrl = window.URL.createObjectURL(blob);
                    // 创建a链接
                    var a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = imgTitle || L('下载图片'); // 设置图片名称
                    // 触发a链接点击事件，浏览器开始下载文件
                    a.click();
                });
            };
        },

        downloadFile: function (url, fileName) {
            fetch(url)
                .then(response => response.blob())
                .then(blob => {
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = fileName;
                    link.target = "_blank";// 可选，如果希望在新窗口中下载文件，请取消注释此行
                    link.click();
                });
        },

        // 封装一个方法，用于在控制台打印带有颜色的信息，目前用于打印版本信息
        capsule: function (t, e) {
            console.log(`%c ${t} %c ${e} %c`, "background:#35495E; padding: 1px; border-radius: 3px 0 0 3px; color: #fff;", `background:#2d8cf0; padding: 1px; border-radius: 0 3px 3px 0;  color: #fff;`, "background:transparent")
        },

        // 批量生成语言包脚手架函数
        batchGenerateLang: function () {
            return layui.laytpLang.batchGenerateLang();
        },

        isString: function(param){
            return Object.prototype.toString.call(param) === '[object String]';
        },
    };

    //输出模块
    exports(MOD_NAME, facade);

    //注入layui组件中，供全局调用
    layui.facade = facade;

    //注入window全局对象中，供全局调用
    window.facade = facade;
});
