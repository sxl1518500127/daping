<?php

return [
    //事件监听，就是执行事件业务代码的地方
    'listen' => [
        'RecordLog' => [
            app\listener\RecordLog::class,
        ]
    ]
];