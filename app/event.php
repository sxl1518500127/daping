<?php

return [
    'bind' => [
        'RecordLog' => \app\event\RecordLog::class,
        // 更多事件绑定
    ],
    'listen' => [
        'MemberLogin' => [
            app\listener\Member\Login::class,
        ]
    ]
];