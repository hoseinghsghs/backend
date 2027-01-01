<?php
return [
    'postmark'=>['key'=>env('POSTMARK_API_KEY')],
    'resend'=>['key'=>env('RESEND_API_KEY')],
    'ses'=>['key'=>env('AWS_ACCESS_KEY_ID'),'secret'=>env('AWS_SECRET_ACCESS_KEY'),'region'=>env('AWS_DEFAULT_REGION','us-east-1')],
    'slack'=>['notifications'=>['bot_user_oauth_token'=>env('SLACK_BOT_USER_OAUTH_TOKEN'),'channel'=>env('SLACK_BOT_USER_DEFAULT_CHANNEL')]],
    'mellat'=>[
        'terminal_id'=>env('MELLAT_TERMINAL_ID'),
        'username'=>env('MELLAT_USERNAME'),
        'password'=>env('MELLAT_PASSWORD'),
        'wsdl'=>env('MELLAT_WSDL_URL','https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl'),
        'startpay_url'=>env('MELLAT_STARTPAY_URL','https://bpm.shaparak.ir/pgwchannel/startpay.mellat'),
    ],
    'mellat' => [
        'terminal_id' => env('MELLAT_TERMINAL_ID'),
        'username' => env('MELLAT_USERNAME'),
        'password' => env('MELLAT_PASSWORD'),
        'wsdl' => env('MELLAT_WSDL_URL', 'https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl'),
        'startpay_url' => env('MELLAT_STARTPAY_URL', 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat'),
    ],
];
