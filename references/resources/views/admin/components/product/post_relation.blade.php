<div class="container">
    <div class="row">
        <div class="col-6 bg-light">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Danh sách bài viết liên quan</th>
                    </tr>
                </thead>
                <tbody id="relationTableBody">
                    @include('admin.components.product.relation_list', ['relationPosts' => $relationPosts])
                </tbody>
            </table>
        </div>
        <div class="col-6 bg-secondary text-white">
            @include('admin.components.product.search_post')
            <table class="table">
                <thead>

                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>
<input type="hidden" id="product_id" value="{{ $item->id }}">
<script>
    $(document).ready(function() {
        $(document).on('change', '.relation-checkbox', function() {
            let checkbox = $(this);
            let id_post = checkbox.data('id_post');
            let id_product = checkbox.data('id_product');
            if (!checkbox.is(':checked')) {
                $.ajax({
                    url: "{{ route('admin.product.relation.delete') }}",
                    method: 'POST',
                    data: {
                        id_post: id_post,
                        id_product: id_product,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        let url =
                            "{{ route('admin.product.relation.list', ['id' => ':id']) }}"
                        url = url.replace(':id', id_product);
                        $.get(url, function(html) {
                            $('#relationTableBody').html(html);
                        });
                        console.log('Deleted:', res);
                    },
                    error: function(err) {
                        console.error(err);
                        alert('Có lỗi khi xóa');
                        checkbox.prop('checked', true);
                    }
                });
            }
        });
    });
</script>
