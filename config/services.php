<?php
return [
'postmark'=>['token'=>env('POSTMARK_TOKEN')],
'resend'=>['key'=>env('RESEND_KEY')],
'ses'=>['key'=>env('AWS_ACCESS_KEY_ID'),'secret'=>env('AWS_SECRET_ACCESS_KEY'),'region'=>env('AWS_DEFAULT_REGION','us-east-1')],
'farazsms'=>['api_key'=>env('FARAZSMS_API_KEY',''),'line_number'=>env('FARAZSMS_LINE_NUMBER',''),'otp_pattern_code'=>env('FARAZSMS_OTP_PATTERN_CODE',''),'otp_variable'=>env('FARAZSMS_OTP_VARIABLE','code')],
'mellat'=>['terminal_id'=>env('MELLAT_TERMINAL_ID',''),'username'=>env('MELLAT_USERNAME',''),'password'=>env('MELLAT_PASSWORD',''),'wsdl_url'=>env('MELLAT_WSDL_URL','https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl'),'startpay_url'=>env('MELLAT_STARTPAY_URL','https://bpm.shaparak.ir/pgwchannel/startpay.mellat')],
];
