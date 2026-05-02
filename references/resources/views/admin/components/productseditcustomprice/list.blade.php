@if(!$syncFileConfigValue || in_array($syncFileConfigValue->status, ['failed', 'done']))
<div class="list_remote_board">
    @include('admin.components.productseditcustomprice.list_command')
    @include('admin.components.productseditcustomprice.list_filter')
</div>
@include('admin.components.command_bar.list_title_page')
<div class="list_data_board" id="list_data_board">
    @include('admin.components.productseditcustomprice.list_content_table')
    @include('admin.components.command_bar.list_paging')
</div>
@else
@include('admin.components.productseditcustomprice.sync_process_monitor')
@endif
<script>
    setInterval(() => {
        fetch('/keep-alive');
        console.log("session was reset.")
    }, 1000 * 60 * 60);
</script>