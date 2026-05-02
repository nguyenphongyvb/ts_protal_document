<div style="font-family: sans-serif; position:relative;display:block;width:100%;max-width:600px;margin:0 auto;box-sizing: border-box;">
    <div style="display:block;background-color:#E7E8EA;padding:50px 30px;box-sizing: border-box;">
        <p style="font-size:22px;font-weight:700;display:block;margin-top:10px;margin-left:auto;margin-right:auto;width:150px;text-align:center;">{{config('app.name')}}</p>

        <p style="font-size:12px;margin: 30px 0 0;">
        {{__('myauth.ACTIVE_ACCOUNT_EMAIL_GREET')}} 
            <b>{{__('myauth.ACTIVE_ACCOUNT_EMAIL_NAME',['first_name' => mb_convert_case($user['first_name'],MB_CASE_TITLE,'UTF-8'), 'last_name' => mb_convert_case($user['last_name'],MB_CASE_TITLE,'UTF-8')])}}</b>
    
        </p>
        <p style="font-size:12px;margin: 5px 0 0;">
            {{__('myauth.ACTIVE_ACCOUNT_EMAIL_CONTENT', ['email' => $user['email']])}}&nbsp;
            <a href="{{config('app.url')}}">{{config('app.name')}}</a>
        </p>
        <p>&nbsp;</p>
        <p>&nbsp;</p>
        <p>&nbsp;</p>
        <p style="font-size:12px;margin: 5px 0 0;"> {{__('myauth.DELETE_AND_BLOCK_ACCOUNT')}}</p>
        <div style="width:100%;margin: 10px 0 50px 0;text-align:left;display:flex;">
            <a style="margin:auto;padding: 5px;text-decoration: none;border-radius: 5px;background-color: #e24141;color: #ffffff;font-size: 11px;font-weight: 700;" 
            href="{{route('auth.activeaccount.delete',['email' => $user->email , 'code' => $code])}}">
                {{__('myauth.DELETE_AND_BLOCK_ACCOUNT_EMAIL_LINK')}}
            </a>
        </div>

    </div>
    <div style="display:block; padding:20px 0;text-align:center">
        <p style="font-weight:700;">{{__('myauth.NEED_HELP')}}
            <a style="color:#15c;font-size:12px;text-decoration:none;" href="mailto:ngthvuong@gmail.com" target="_blank">
                ngthvuong@gmail.com
            </a>
        </p>
    </div>
</div>
