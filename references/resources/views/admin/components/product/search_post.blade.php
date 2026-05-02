<div class="mb-3">
    <label for="exampleInput" class="form-label">Nhập tên bài viết</label>
    <div class="input-group">
        <input type="text" class="form-control" id="exampleInput" placeholder="Nhập tên...">
        <button class="btn btn-warning" id="btnSearch" type="button">Tìm</button>
    </div>
</div>

<div id="result"></div>

<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
            }
        });

        function doSearch() {
            let keyword = $("#exampleInput").val().trim();
            let productId = $("#product_id").val();

            if (keyword === "") {
                alert("Vui lòng nhập từ khóa!");
                return;
            }

            $.ajax({
                url: "{{ route('admin.product.edit.search.post') }}",
                type: "POST",
                data: {
                    q: keyword,
                    product_id: productId
                },
                success: function(response) {
                    $("#result").html(response);


                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    alert("Có lỗi xảy ra!");
                }
            });
        }

        $("#btnSearch").on("click", function() {
            doSearch();
        });

        $("#exampleInput").on("keypress", function(e) {
            if (e.which === 13) {
                doSearch();
            }
        });
    });
</script>
<script>
    $(document).on("change", ".form-check-input", function() {
        let isChecked = $(this).is(":checked");
        let postId = $(this).val();
        let productId = $("#product_id").val();

        if (isChecked) {
            $.ajax({
                url: "{{ route('admin.product.relation.add') }}",
                type: "POST",
                data: {
                    post_id: postId,
                    product_id: productId,
                    _token: $('meta[name="csrf-token"]').attr("content")
                },
                success: function(res) {
                    let url = "{{ route('admin.product.relation.list',['id' => ':id'])}}"
                    url = url.replace(':id', productId);
                    $.get(url, function(html) {
                        $('#relationTableBody').html(html); 
                    });
                    console.log(res.message);
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                }
            });
        }
    });
</script>
