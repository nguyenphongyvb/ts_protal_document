@extends('admin.skeleton')
@section('content')
   @include('admin.components.product_lv3_sync_tiktok.list')
@endsection
@section('script')
<script>
   var tiktokC1Json = JSON.parse(`{!!$tiktokC1Json!!}`);
   var tiktokC2Json = JSON.parse(`{!!$tiktokC2Json!!}`);
   var tiktokC3Json = JSON.parse(`{!!$tiktokC3Json!!}`);
   var tiktokSyncWithGroupLv3s = JSON.parse(`{!!$tiktokSyncWithGroupLv3s!!}`);
</script>
@endsection
