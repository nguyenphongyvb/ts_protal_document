<div class="list_remote_board">
    @include('admin.components.product_lv3_sync_tiktok.list_command')
    @include('admin.components.product_lv3_sync_tiktok.list_filter')
</div>
@include('admin.components.command_bar.list_title_page')
<div class="list_data_board" id="list_data_board">
    @include('admin.components.product_lv3_sync_tiktok.list_content_table')
    @include('admin.components.command_bar.list_paging')
</div>

