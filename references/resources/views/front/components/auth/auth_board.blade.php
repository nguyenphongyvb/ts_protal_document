@if(!auth()->check())
@else
@if(!auth()->user()->actived)
<div class="modal fade" id="activedAccountFormPopup" aria-hidden="true" aria-labelledby="forgetPasswordFormPopupLabel" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-body">
                @include('front.components.auth.activedaccount')
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        let activedAccountModel = new bootstrap.Modal(document.getElementById('activedAccountFormPopup'), {
        keyboard: false
        })
        activedAccountModel.show();
    });
</script>
@endif
@endif
