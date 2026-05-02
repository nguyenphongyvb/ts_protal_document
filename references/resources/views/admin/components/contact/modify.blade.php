<script>
    $(document).ready(function(){
        $("#sub_logo_present").on("click",function(){
            $("#sub_logo").click();

        });
        $("#sub_logo").on("change",function(e){
            let image = document.getElementById('sub_logo_present');
            image.src = URL.createObjectURL(e.target.files[0]);
            $("#sub_logo_present_delete").removeClass("hidden");
            if($('#no_sub_logo'))
                $('#no_sub_logo').prop('checked', false);
        });
        $("#sub_logo_present_delete").on("click",function(){
            let image = document.getElementById('sub_logo_present');
            image.src = "/assets/admin/images/no_photo.png";
            $("#sub_logo_present_delete").addClass("hidden");
            $("#sub_logo").val(null);
            if($('#no_sub_logo'))
                $('#no_sub_logo').prop('checked', true);
        });

        $("#logo_present").on("click",function(){
            $("#logo").click();

        });
        $("#logo").on("change",function(e){
            let image = document.getElementById('logo_present');
            image.src = URL.createObjectURL(e.target.files[0]);
            $("#logo_present_delete").removeClass("hidden");
            if($('#no_logo'))
                $('#no_logo').prop('checked', false);
        });
        $("#logo_present_delete").on("click",function(){
            let image = document.getElementById('logo_present');
            image.src = "/assets/admin/images/no_photo.png";
            $("#logo_present_delete").addClass("hidden");
            $("#logo").val(null);
            if($('#no_logo'))
                $('#no_logo').prop('checked', true);
        });
    });
</script>
