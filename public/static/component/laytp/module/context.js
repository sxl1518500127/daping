layui.define(['jquery', 'element'], function(exports) {
	"use strict";

	var MOD_NAME = 'context',
		$ = layui.jquery,
		element = layui.element;

	var context = new function() {
		
		this.put = function(key,value){
			if(typeof value === "object"){
				value = JSON.stringify(value);
			}
			localStorage.setItem(key,value);
		};

		this.get = function(key){
			var str = localStorage.getItem(key);
			if (typeof str === "string") {
				try {
					var obj = JSON.parse(str);
					if (typeof obj == 'object' && obj) {
                        return obj;
					} else {
						return str;
					}
				} catch (e) {
					return str;
				}
			}
		};

		this.del = function(key){
            localStorage.removeItem(key);
		};

		/**
		 * 获取数据结构是自然数组的缓存数据，数组的元素都是字符串
		 * @param key 缓存的key
		 */
		this.getArr = function(key){
			return this.get(key);
		};

		/**
		 * 缓存是一个json字符串，解析出来是一个自然数组，数组的元素都是字符串，往这个自然数组里面增加一个字符串元素
		 * @param key 缓存的key
		 * @param itemValue 自然数组里面需要增加的元素
		 */
		this.addArrItem = function(key, itemValue){
			let arrObj = layui.context.get(key);
			if (!arrObj) {
				arrObj = [];
			}
			if (!arrObj.includes(itemValue)) {
				arrObj.push(itemValue);
				layui.context.put(key, arrObj);
			}
			return arrObj;
		};

		/**
		 * 缓存是一个json字符串，解析出来是一个自然数组，数组的元素都是字符串，删除这个数组里面指定的某个字符串元素
		 * @param key 缓存的key
		 * @param itemValue 自然数组里面需要增加的元素
		 */
		this.delArrItem = function(key, itemValue){
			let arrObj = layui.context.get(key);
			if (!arrObj) {
				arrObj = [];
			}
			facade.arrayRemoveItem(arrObj, itemValue);
			layui.context.put(key, arrObj);
			return true;
		};
	};
	exports(MOD_NAME, context);
});
