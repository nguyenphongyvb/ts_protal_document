<section style="position: static;" class="list_command">
    <button id="syncAllCheckedBoxToKiot" title="Đồng bộ tất cả lên Kiot">🔄Sync All</button>
    <!-- Button to open popup -->
    <button style="margin-left:auto;" id="open_edit_list_popup" title="Chỉnh sửa hàng loạt">⚙️Edit</button>
    <a title="Tải xuống Tệp Excel" href="{{ route('admin.' . $labelRoute . '.downloadExcelCustomPrice') }}"
        style="transition: color 0.2s;" onmouseover="this.style.color='blue';" onmouseout="this.style.color='';">⬇️</a>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <form style="margin-left:5px" enctype="multipart/form-data"
        id="importForm">
        @csrf
        <input type="file" name="import_file" id="import_file" accept=".xlsx,.xls" style="display:none" required>
        <button title="Tải lên Tệp Excel" type="button" id="fileUploadForSync">⬆️</button>
    </form>
    <!-- Popup Modal -->
    <div id="edit_list_popup"
        style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.3); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:#fff; padding:24px 32px; border-radius:8px; min-width:300px; position:relative;">
            <button id="close_edit_list_popup"
                style="position:absolute; top:8px; right:8px; background:none; border:none; font-size:18px;">&times;</button>
            <div style="margin-bottom:16px;">
                <label>
                    <input value="%" type="radio" name="percentListCheckBox" checked>
                    %
                </label>
                <label style="margin-left:16px;">
                    <input value="VND" type="radio" name="percentListCheckBox">
                    VNĐ
                </label>
            </div>
            <button id="apply_edit_percent_list">Áp dụng</button>
        </div>
    </div>
</section>
<script>
    $(document).ready(function() {
        const fileUploadForSync = document.getElementById('fileUploadForSync');
        const inputFile = document.getElementById('import_file');
        const uploadFileForm = document.getElementById('importForm');

        fileUploadForSync.addEventListener('click', () => {
            inputFile.click();
        });

        inputFile.addEventListener('change', () => {
            if (inputFile.files.length > 0) {
                uploadFileForm.requestSubmit();
            }
        });
        uploadFileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            preventEventLayer();
            const formData = new FormData();
            formData.append("import_file", inputFile.files[0]);

            fetch("{{ route('admin.' . $labelRoute . '.uploadexcel') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(res => {
                    if (res.error) {
                        failedChange(res.error)
                        closePreventEventLayer();

                    } else {
                        successedChange(res.message)
                        setTimeout(() => {
                            window.location.href = "{{ route('admin.' . $labelRoute . '.index') }}";
                        }, 1000);
                    }
                })
                .catch(() => {
                    closePreventEventLayer();
                    failedChange("có lỗi khi lưu")

                })
        })

        const detectNoneCheckedBox = () => {
            const checkeBoxes = document.getElementById('list_table').querySelectorAll(".select-sku-checkbox");
            const checkedBoxes = Array.from(checkeBoxes).filter(cb => cb.checked)

            if (checkedBoxes.length <= 0) {
                if (!isblinkCheckBox) {
                    checkeBoxes.forEach(checkbox => {
                        checkbox.classList.add("blinking-border");
                    });
                    isblinkCheckBox = true;
                }
            } else {
                checkeBoxes.forEach(cb => {
                    if (cb.classList.contains("blinking-border")) {
                        cb.classList.remove("blinking-border");
                    }
                });
                isblinkCheckBox = false;
            }
            return checkedBoxes
        }

        const syncAllCheckedBoxToKiot = document.getElementById('syncAllCheckedBoxToKiot')
        syncAllCheckedBoxToKiot.addEventListener('click', function(e) {
            e.preventDefault();
            preventEventLayer();
            let checkedBoxes = detectNoneCheckedBox();
            if (checkedBoxes.length <= 0) {
                closePreventEventLayer();
                return;
            }
            let flashNumOfSave = 0;
            let activeProductIds = getActiveProductIds()
            activeProductIds.forEach(id => {
                const syncBtn = document.getElementById(`sync_product_price_custom_${id}`)
                if (syncBtn) {
                    syncBtn.textContent = "⬆️";
                }
            })

            let activeProductItems = getActiveProductItems()
            let custom_products = []
            activeProductItems.forEach(item => {
                custom_products.push(buildSaveCustomPricesOneProduct(item))
            })

            fetch("{{ route('admin.producteditcustomprice.syncPriceToKiot.items') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        custom_products
                    })
                })
                .then(response => response.json())
                .then(res => {
                    if (res.success) {
                        flashNumOfSave++;
                        if (flashNumOfSave == 1) {
                            activeProductIds.forEach(id => {
                                const syncBtn = document.getElementById(`sync_product_price_custom_${id}`)
                                if (syncBtn) {
                                    syncBtn.textContent = "✅";
                                }
                            })

                        }
                    } else {
                        activeProductIds.forEach(id => {
                            const syncBtn = document.getElementById(`save_product_price_custom_${id}`)
                            if (syncBtn) {
                                syncBtn.textContent = '❌';
                                setTimeout(() => saveBtn.textContent = '💾', 2000);
                            }
                        })

                    }
                    closePreventEventLayer();
                })
                .catch(() => {
                    closePreventEventLayer();
                    alert('Có lỗi khi lưu!');
                })
        })

        const applyButton = document.getElementById('apply_edit_percent_list')
        let isblinkCheckBox = false;
        if (applyButton) {
            applyButton.addEventListener('click', function() {
                let checkedBoxes = detectNoneCheckedBox();
                let checkValueForPriceTypeCheckBox = document.querySelector('input[name="percentListCheckBox"]:checked').value
                applyPercentCheckList(checkedBoxes, checkValueForPriceTypeCheckBox);
            });
        }

        function applyPercentCheckList(checkedBoxes, checkValueForPriceTypeCheckBox) {
            checkedBoxes.forEach(element => {
                const radiobySkus = document.querySelectorAll('.price_type_' + element.dataset.productId);
                radiobySkus.forEach(elementSku => {
                    let typeUniqueCode = elementSku.getAttribute('price-book');
                    if (elementSku.value === checkValueForPriceTypeCheckBox) {
                        elementSku.checked = true;
                        elementSku.dispatchEvent(new Event('change'));
                    }
                });
            });
        }
        document.getElementById('close_edit_list_popup').onclick = function() {
            document.getElementById('edit_list_popup').style.display = 'none';
        };
        document.getElementById('edit_list_popup').onclick = function(e) {
            if (e.target === this) this.style.display = 'none';
        };
    });
</script>