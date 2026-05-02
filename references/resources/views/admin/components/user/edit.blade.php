<div class="modify_remote_board">
    @include('admin.components.command_bar.edit_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                @if($item->image)
                    @if($item->source === 'website')
                    <img src="{{'/'.$imagesDir['standard'].'/'.$item->image}}" alt="{{$item->last_name}} {{$item->first_name}}" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete " id="image_present_delete">Xóa</a>
                    <input type="checkbox" name="no_photo" id="no_photo" class="hidden" />
                    @else
                    <img src="{{$item->image}}" alt="{{$item->last_name}} {{$item->first_name}}" id="image_present">
                    @endif
                @else
                    <img src="/assets/admin/images/no_photo.png" alt="no photo" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete hidden " id="image_present_delete">Xóa</a>
                @endif
            </div>
            @if($item->source === 'website')
            <input type="file" name="image" id="image" accept="image/*" />
            @endif
        </div>
        <div class = "modify_item_field_group">
            <label for="last_name">Họ (*)</label>
            <input class= "modify_item_input" type="text" name="last_name" id="last_name" placeholder="nhập họ..." value="{{$item->last_name}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="first_name">Tên (*)</label>
            <input class= "modify_item_input" type="text" name="first_name" id="first_name" placeholder="nhập tên..." value="{{$item->first_name}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="email">Email</label>
            <p><strong>{{$item->email}}</strong></p>

        </div>
        <div class = "modify_item_field_group">
            <label for="phone">Số điện thoại</label>
            <input class= "modify_item_input" type="text" name="phone" id="phone" placeholder="nhập số điện thoại..." value="{{$item->phone}}">
        </div>
        <div class = "modify_item_field_group">
            <label >Giới Tính</label>
            <div class="choices">
                <label for="female">
                    <input class= "modify_item_input" type="radio" name="gender" id="female" value="female" {{($item->gender ==='female')?'checked':null}} /> Nữ&nbsp&nbsp&nbsp
                </label>
                <label for="male">
                    <input class= "modify_item_input" type="radio" name="gender" id="male" value="male" {{($item->gender ==='male')?'checked':null}} /> Nam&nbsp&nbsp&nbsp
                </label>
            </div>
        </div>
        <div class = "modify_item_field_group">
            <label for="birthday">Ngày Sinh</label>
            <input class= "modify_item_input" type="date" name="birthday" id="birthday" value="{{$item->birthday}}"/>
        </div>
        <div class = "modify_item_field_group">
            <label for="occupation">Nghề Nghiệp</label>
            <input class= "modify_item_input" type="text" name="occupation" id="occupation" placeholder="nhập nghề nghiệp..." value="{{$item->occupation}}" />
        </div>
        <div class = "modify_item_field_group">
            <label for="company">Công Ty</label>
            <input class= "modify_item_input" type="text" name="company" id="company" placeholder="nhập công ty..." value="{{$item->company}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="actived">
            <input type="checkbox" name="actived" id="actived" {{($item->actived) ? 'checked="checked"': null }}>
            Kích hoạt</label>
        </div>
        <div class = "modify_item_field_group">
            <label for="change_password">
                Đổi Mật Khẩu
                <input class= "modify_item_input" type="checkbox" name="change_password" id="change_password" />
            </label>
        </div>
        <div class = "modify_item_field_group input_password_group hidden">
            <label for="password">Mật Khẩu</label>
            <div class="input_password">
                <input class= "modify_item_input input_password" type="password" name="password" id="password" placeholder="nhập mật khẩu..." >
                <div class="show" data_input_id="password"></div>
            </div>
        </div>
        <div class = "modify_item_field_group input_password_group hidden" >
            <label for="password_confirmation">Xác Nhận Mật Khẩu</label>
            <div class="input_password">
                <input class= "modify_item_input" type="password" name="password_confirmation" id="password_confirmation" placeholder="nhập xác nhận mật khẩu...">
                <div class="show" data_input_id="password_confirmation"></div>
            </div>
        </div>
        <div class = "modify_item_field_group">
            <label>Vai Trò Người Dùng</label>
            <div class="options">
                @if(isset($userRoles))
                    @foreach($userRoles as $userRole)
                        <label title="Tài khoản hiện tại: {{$item->last_name}} {{$item->first_name}} Mô tả quyền hạn: {{$userRole->description}}" for="roles_{{$userRole->id}}">
                            @if($item->roles)
                                @if(in_array($userRole->id,json_decode($item->roles,true)))
                                    <input type="checkbox" name="roles[]" id="roles_{{$userRole->id}}" value="{{$userRole->id}}" checked />
                                @else
                                    <input type="checkbox" name="roles[]" id="roles_{{$userRole->id}}" value="{{$userRole->id}}" />
                                @endif
                            @else
                                <input type="checkbox" name="roles[]" id="roles_{{$userRole->id}}" value="{{$userRole->id}}" />
                            @endif
                            {{$userRole->name}}
                        </label>
                    @endforeach
                @endif
            </div>
        </div>
    </form>
</div>
@include('admin.components.scripts.modify')
<script>
    //match mật khẩu
    $('#password , #password_confirmation').on('keyup',function(){
        var password = $("#password").val();
        var password_confirmation = $("#password_confirmation").val();
        if(!password && !password_confirmation){
            if($("#password").hasClass("input_confirm_not_matched"))
                $("#password").removeClass("input_confirm_not_matched");
            if($("#password_confirmation").hasClass("input_confirm_not_matched"))
                $("#password_confirmation").removeClass("input_confirm_not_matched");
                if($("#password").hasClass("input_confirm_matched"))
                $("#password").removeClass("input_confirm_matched");
            if($("#password_confirmation").hasClass("input_confirm_matched"))
                $("#password_confirmation").removeClass("input_confirm_matched");
        }
        else if(password === password_confirmation){
            if($("#password").hasClass("input_confirm_not_matched"))
                $("#password").removeClass("input_confirm_not_matched");
            if($("#password_confirmation").hasClass("input_confirm_not_matched"))
                $("#password_confirmation").removeClass("input_confirm_not_matched");
            $("#password").addClass("input_confirm_matched");
            $("#password_confirmation").addClass("input_confirm_matched");
        }
        else{
            if($("#password").hasClass("input_confirm_matched"))
                $("#password").removeClass("input_confirm_matched");
            if($("#password_confirmation").hasClass("input_confirm_matched"))
                $("#password_confirmation").removeClass("input_confirm_matched");

            $("#password").addClass("input_confirm_not_matched");
            $("#password_confirmation").addClass("input_confirm_not_matched");
        }
    });

    //show hide password
    $(".show , .hide").on('click',function(){
        var inputID = $(this).attr('data_input_id');
        if($(this).hasClass("show")){
            $(this).removeClass("show");
            $(this).addClass("hide");
            $("#"+inputID).attr('type','text');
        }
        else{
            $(this).removeClass("hide");
            $(this).addClass("show");
            $("#"+inputID).attr('type','password');
        }
    });

    //change password
    $("#change_password").on('click',function(){
        if($(this).is(':checked')){
            $(".input_password_group").removeClass('hidden');
        }
        else{
            $("#password_confirmation").val(null);
            $("#password").val(null);
            $(".input_password_group").addClass('hidden');
        }
    });
</script>
