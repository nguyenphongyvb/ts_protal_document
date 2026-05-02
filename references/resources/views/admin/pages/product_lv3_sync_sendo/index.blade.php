@extends('admin.skeleton')
@section('content')
   @include('admin.components.product_lv3_sync_sendo.list')
@endsection
@section('script')
<script>
   var sendoC2Json = JSON.parse(`{!!$sendoC2Json!!}`);
   var sendoC3Json = JSON.parse(`{!!$sendoC3Json!!}`);
   var sendoC4Json = JSON.parse(`{!!$sendoC4Json!!}`);
   var sendoSyncWithGroupLv3s = JSON.parse(`{!!$sendoSyncWithGroupLv3s!!}`);
</script>
@endsection