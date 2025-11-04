<?php

return [
    //事件绑定，就是事件定义的地方
    'bind' => [
        'RecordLog' => \app\event\RecordLog::class,
        // 更多事件绑定
    ],
    //事件监听，就是执行事件业务代码的地方
    'listen' => [
        'RecordLog' => [
            app\listener\RecordLog::class,
        ]
    ]
];