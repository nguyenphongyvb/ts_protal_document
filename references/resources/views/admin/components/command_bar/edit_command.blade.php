<section class="modify_command">
    @if (isset($webLinkItem))
    <a class="bg-primary" href="{{ $webLinkItem }}" target="_blank" id="create_item" data_direction="detail">Xem</a>
    @endif
    <a href="javascript:void(0)" id="edit_item" data_direction="detail">Lưu</a>
    <a href="javascript:void(0)" id="edit_item_exist" data_direction="list">Lưu Và Thoát</a>
    <a href="{{ route('admin.' . $labelRoute . '.index') }}">Thoát</a>
</section>
<script>
    $(document).ready(function() {
        var description = document.getElementById("description");
        if (description) {
            const formatRule = description.dataset.formatRule
            if (description && formatRule !== "false") {
                if (description.value.length < 350) {
                    failedChange("Có lỗi xảy ra, vui lòng xem lại!");
                    $("<div class='form_alert'> Trường mô tả ít nhất 350 ký tự</div>")
                        .insertAfter("#description");
                };
            }
        }


        $("#edit_item").on("click", function() {
            const selectedValue = document.querySelector('input[name="warranty-radio"]:checked');
            var newWarranty = null;
            if (selectedValue) {
                newWarranty = getModifiedWarrantyProduct(selectedValue.value);
            }

            var no_item = document.getElementById("no");
            if (no_item) {
                if (!no_item.value) {
                    alert("Vui lòng nhập số thứ tự");
                }
            }

            preventEventLayer();

            $(".form_alert").remove();

            var direction = $(this).attr("data_direction");
            var _token = "{{ csrf_token() }}";
            var gate = "{{ route('admin.' . $labelRoute . '.modify', ['id' => $item->id]) }}";

            var formData = new FormData($("#modify_item_form")[0]);
            formData.append("_token", _token);
            formData.append("modifiedWarranty", newWarranty);
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    var dataObj = JSON.parse(data);
                    console.log(dataObj);
                    if (dataObj.errors) {
                        failedChange("Có lỗi xảy ra, vui lòng xem lại!");
                        $.each(dataObj.errors, function(key, value) {
                            $("<div class='form_alert'>" + value + "</div>")
                                .insertAfter("#" + key);
                        });
                    } else {
                        successedChange("Đã lưu thành công!");
                        if (direction == 'list') {
                            window.location.href = dataObj.link.list;
                        }
                    }
                    closePreventEventLayer();
                }
            });
        });

        $("#edit_item_exist").on("click", function() {
            var no_item = document.getElementById("no");
            if (no_item) {
                if (!no_item.value) {
                    alert("Vui lòng nhập số thứ tự");
                    return;
                } else if (confirm("⚠️Có chắc chắn muốn thoát không?")) {
                    const selectedValue = document.querySelector('input[name="warranty-radio"]:checked');
                    var newWarranty = null;
                    if (selectedValue) {
                        newWarranty = getModifiedWarrantyProduct(selectedValue.value);
                    }
                }

                preventEventLayer();

                $(".form_alert").remove();

                var direction = $(this).attr("data_direction");
                var _token = "{{ csrf_token() }}";
                var gate = "{{ route('admin.' . $labelRoute . '.modify', ['id' => $item->id]) }}";

                var formData = new FormData($("#modify_item_form")[0]);
                formData.append("_token", _token);
                formData.append("modifiedWarranty", newWarranty);
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        var dataObj = JSON.parse(data);

                        function messError(errors) {
                            if (errors) {
                                $.each(errors, function(key, value) {
                                    $("<div class='form_alert'>" + value + "</div>")
                                        .insertAfter("#" + key);
                                });
                            }
                        }
                        try {
                            messError(dataObj.errors);
                            successedChange("Đã lưu thành công!");
                            if (direction == 'list') {
                                window.location.href = dataObj.link.list;
                            }
                        } catch (error) {
                            window.location.href =
                                "{{ route('admin.' . $labelRoute . '.index') }}";
                        }
                        closePreventEventLayer();
                    }
                });
            } else {
                preventEventLayer();
                $(".form_alert").remove();
                var direction = $(this).attr("data_direction");
                var _token = "{{ csrf_token() }}";
                var gate = "{{ route('admin.' . $labelRoute . '.modify', ['id' => $item->id]) }}";
                var formData = new FormData($("#modify_item_form")[0]);
                formData.append("_token", _token);
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        var dataObj = JSON.parse(data);

                        function messError(errors) {
                            if (errors) {
                                $.each(errors, function(key, value) {
                                    $("<div class='form_alert'>" + value + "</div>")
                                        .insertAfter("#" + key);
                                });
                            }
                        }
                        try {
                            messError(dataObj.errors);
                            successedChange("Đã lưu thành công!");
                            if (direction == 'list') {
                                window.location.href = dataObj.link.list;
                            }
                        } catch (error) {
                            window.location.href =
                                "{{ route('admin.' . $labelRoute . '.index') }}";
                        }
                        closePreventEventLayer();
                    }
                });
                return false;
            }
        });
    });

    function getModifiedWarrantyProduct($warrantyValue) {
        switch ($warrantyValue) {
            case "Yes":
                const day = document.getElementById('day-warranty').value;
                const month = document.getElementById('month-warranty').value;
                const year = document.getElementById('year-warranty').value;
                const warrantyString = "D" + day + "M" + month + "Y" + year + "E";
                return warrantyString;
                break;

            case "No":
                return "NOWA";
                break;

            case "Default":
                return null;
                break;
        }
    }
</script>