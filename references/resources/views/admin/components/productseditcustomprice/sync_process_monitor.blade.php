<div>
    <H1>Giá Đang Được Đồng Bộ Lên KIOTVIET</H1>
    <p>Số hàng:
        <span id="totalDoneSyncPriceProccess">
            {{$syncFileConfigValue->doneProcesses}}
        </span>
        /
        <span id="totalSyncPriceProccess">
            {{$syncFileConfigValue->totalProcesses}}
        </span>
    </p>
    <p>
        Phần trăm:
        <span id="percentDoneSyncPriceProccess">
            @if($syncFileConfigValue->totalProcesses > 0)
            {{number_format(($syncFileConfigValue->doneProcesses/$syncFileConfigValue->totalProcesses) *100,"2",",",".")}}
            @else
            0.00
            @endif
        </span>
        %
    </p>
</div>
<script>
    $(document).ready(function() {
        const totalDoneSyncPriceProccess = document.getElementById('totalDoneSyncPriceProccess')
        const totalSyncPriceProccess = document.getElementById('totalSyncPriceProccess')
        const percentDoneSyncPriceProccess = document.getElementById('percentDoneSyncPriceProccess')

        let checkSyncProcessInterval = setInterval(() => {
            fetch("{{ route('admin.producteditcustomprice.sync.monitor') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(res => {
                    if (!res || !res.status || ['failed', 'done'].includes(res.status)) {
                        window.location.href = "{{ route('admin.' . $labelRoute . '.index') }}";
                    } else {
                        let done = parseFloat(res.doneProcesses) || 0;
                        let total = parseFloat(res.totalProcesses) || 0;
                        let percent = res.totalProcesses > 0 ? ((done / total) * 100).toFixed(2) : '0.00'
                        totalDoneSyncPriceProccess.innerText = res.doneProcesses
                        totalSyncPriceProccess.innerText = res.totalProcesses
                        percentDoneSyncPriceProccess.innerText = percent
                    }
                })
        }, 5000);
    })
</script>