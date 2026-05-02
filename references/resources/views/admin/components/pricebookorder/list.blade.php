<div class="list_remote_board">
    @include('admin.components.pricebookorder.list_command')
</div>
@include('admin.components.pricebookorder.list_title_page')
<div class="list_data_board" id="list_data_board">
    @include('admin.components.pricebookorder.list_content_table')
    @include('admin.components.command_bar.list_paging')
</div>

