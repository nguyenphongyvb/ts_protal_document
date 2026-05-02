<button id="savebutton">Lưu</button>
<script>
    let listItems = @json($listItems);

    $(document).ready(function() {
        $("#savebutton").on("click", function(e) {
            e.preventDefault();
            preventEventLayer();

            let arrayNovalueKey = [];
            listItems.forEach(item => {
                var noKeyInfo = document.getElementById("input_fill_no_of_pricebook_" + item
                    .id_kiotviet_book);
                const priceBookStatusValue = document.getElementById("status_" + item
                    .id_kiotviet_book).checked;
                var keyNo = noKeyInfo.getAttribute("key_id_book");
                var noNo = noKeyInfo.value;
                var newObj = {};
                newObj['id_kiotviet_book'] = keyNo;
                newObj['no'] = noNo;
                newObj['status'] = priceBookStatusValue ? 1 : 0;
                arrayNovalueKey.push(newObj);
            });

            const _token = "{{ csrf_token() }}";
            const gate = "{{ route('admin.' . $labelRoute . '.save') }}";
            $.ajax({
                url: gate,
                type: "POST",
                dataType: "json",
                data: {
                    arrayNoOrder: arrayNovalueKey,
                    _token: _token
                },
                success: function(response) {
                    if (response.success) {
                        successedChange(response.message)
                    } else {
                        failedChange('Có lỗi xảy ra');
                    }
                    setTimeout(() => {
                        window.location.href = "{{ route('admin.' . $labelRoute . '.index') }}";
                    }, 100);
                },
                error: function(xhr) {
                    failedChange('Có lỗi xảy ra');
                    closePreventEventLayer();
                }
            });
        });
    });
</script>