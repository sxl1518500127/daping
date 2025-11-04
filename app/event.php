<?php

return [
    //事件监听，就是执行事件业务代码的地方，
    //一个事件监听允许设置多个类，他们是按顺序执行的
    //在handle方法中如果返回了false，则表示监听中止，将不再执行该事件后面的监听。
    'listen' => [
        'RecordLog' => [
            app\listener\RecordLog::class,
        ]
    ]
];