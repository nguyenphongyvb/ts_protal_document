<script>
    $(document).ready(function() {
        $("#image_present").on("click", function() {
            $("#image").click();

        });
        $("#image").on("change", function(e) {
            var image = document.getElementById('image_present');
            image.src = URL.createObjectURL(e.target.files[0]);
            $("#image_present_delete").removeClass("hidden");
            if ($('#no_photo'))
                $('#no_photo').prop('checked', false);
        });
        $("#image_present_delete").on("click", function() {
            var image = document.getElementById('image_present');
            image.src = "/assets/admin/images/no_photo.png";
            $("#image_present_delete").addClass("hidden");
            $("#image").val(null);
            if ($('#no_photo'))
                $('#no_photo').prop('checked', true);
        });
        changeGroupList('group_lv1');
        changeGroupList('group_lv2');

        function updateValueLength(selector) {
            $(selector).on("keyup", function() {
                let valueLength = $(this).val().length;
                let showLengthDom = $(this).parent().children(".show_textarea_value_length");
                if (showLengthDom.length == 0) {
                    $(this).parent().append(`<div class="show_textarea_value_length"></div>`);
                    showLengthDom = $(this).parent().children(".show_textarea_value_length");
                }
                showLengthDom.html("<b>" + valueLength + "</b> ký tự");
                console.log(showLengthDom);
            });
            $(selector).trigger("keyup");
        }

        updateValueLength("textarea");
        updateValueLength("#meta_title");
    });
</script>
