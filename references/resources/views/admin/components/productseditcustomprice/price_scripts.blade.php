<script>
    if (typeof listItems === 'undefined') {
        var listItems
    }
    listItems = @json(array_values($listItems), 0, 10);

    if (typeof pickStatusOfProducts === 'undefined') {
        var pickStatusOfProducts
    }
    pickStatusOfProducts = listItems.reduce((acc, item) => {
        acc[item.id_kiotviet] = {
            status: false
        }
        return acc
    }, {})

    if (typeof getActiveProductIds === 'undefined') {
        var getActiveProductIds
    }
    getActiveProductIds = () => {
        return Object.keys(pickStatusOfProducts).filter(id => pickStatusOfProducts[id].status === true)
    }

    if (typeof getActiveProductItems === 'undefined') {
        var getActiveProductItems
    }
    getActiveProductItems = () => {
        return listItems.filter(item => pickStatusOfProducts[item.id_kiotviet].status === true)
    }

    if (typeof buildSaveCustomPrice === 'undefined') {
        var buildSaveCustomPrice
    }
    buildSaveCustomPrice = (kiotID, priceBookID) => {
        const priceTypeRadio = document.querySelector(
            `input[name="price_type_${priceBookID}_${kiotID}"]:checked`
        );
        const priceValueInput = document.querySelector(
            `input[name="price_value_${priceBookID}_${kiotID}"]`
        );
        const priceUnitTd = document.querySelector(
            `td[name="price_unit_${priceBookID}_${kiotID}"]`
        );
        const updatePriceInput = document.querySelector(
            `input[name="kiot_update_price_${kiotID}"]`
        );
        if (!priceTypeRadio || !priceValueInput || !priceUnitTd) {
            alert('Vui lòng nhập đầy đủ thông tin trước khi lưu!');
            return;
        }

        let priceValue = parseFloat(priceValueInput.value.replace(/\./g, ''));
        let updatePriceRedot = updatePriceInput.value.replace(/\./g, '');
        let updatePrice = parseFloat(updatePriceRedot);
        if (isNaN(updatePrice)) updatePrice = 0.0;
        let priceUnitText = priceUnitTd.textContent.trim();
        let priceUnit = parseFloat(priceUnitText.replace(/\./g, '').replace(
            /,/g, '.'));
        priceValue = isNaN(priceValue) ? 0 : priceValue;
        priceUnit = isNaN(priceUnit) ? 0 : priceUnit;
        let priceType = priceTypeRadio.value === '%' ? 1 : 0;

        return {
            id_kiotviet_book: priceBookID,
            price_type: priceType,
            price_value: priceValue,
            price_unit: priceUnit,
            kiot_update_price: updatePrice,
        }
    }

    if (typeof buildSaveCustomPrice === 'undefined') {
        var buildSaveCustomPrice
    }
    buildSaveCustomPricesOneProduct = (item) => {
        const data = item.active_edit_custom_prices.map(customPrice => {
            let typeUniqueCode = getTypeUniqueCode(customPrice);
            return buildSaveCustomPrice(item.id_kiotviet, typeUniqueCode)
        })
        return {
            id_kiotviet_product: item.id_kiotviet || '',
            custom_prices: data
        }
    }

    if (typeof getTypeUniqueCode === 'undefined') {
        var getTypeUniqueCode
    }
    getTypeUniqueCode = (customPrice) => {
        return customPrice.id_kiotviet_book;

    }

    $(document).ready(function() {
        const checkBoxes = document.getElementById('list_table').querySelectorAll(".select-sku-checkbox");
        document.getElementById('selectAllItem').addEventListener('click', function() {
            if (this.checked === true) {
                checkBoxes.forEach(cb => {
                    cb.checked = true
                    cb.dispatchEvent(new Event('change'));
                })
            } else {
                checkBoxes.forEach(cb => {
                    cb.checked = false
                    cb.dispatchEvent(new Event('change'));
                })
            }
        })

        listItems.forEach(function(item) {
            const checkboxSku = document.getElementById(`product_checkbox_${item.id_kiotviet}`);
            checkboxSku.addEventListener('change', function() {
                pickStatusOfProducts[item.id_kiotviet].status = this.checked
            });
            item.active_edit_custom_prices.forEach(function(customPrice) {
                autoSelectKiotUpdatePrice(item.id_kiotviet);
                let typeUniqueCode = getTypeUniqueCode(customPrice);
                autoSelecPriceValue(item.id_kiotviet, typeUniqueCode);
                const radios = document.querySelectorAll(
                    `input[name="price_type_${typeUniqueCode}_${item.id_kiotviet}"]`
                );
                const valueInput = document.querySelector(
                    `input[name="price_value_${typeUniqueCode}_${item.id_kiotviet}"]`
                );
                radios.forEach(function(radio) {
                    radio.addEventListener('change', function() {
                        updatePriceUnitByType(item.id_kiotviet, typeUniqueCode);
                    });
                });
                if (valueInput) {
                    valueInput.addEventListener('input', function() {
                        updatePriceUnitByType(item.id_kiotviet, typeUniqueCode);
                    });
                }
                const updatePriceInput = document.getElementById(`kiot_update_price_${item.id_kiotviet}`);
                if (updatePriceInput) {
                    updatePriceInput.addEventListener('input', function() {
                        updatePriceUnitByType(item.id_kiotviet, typeUniqueCode);
                    });
                }
            })
        })

        function autoSelectKiotUpdatePrice(itemSku) {
            $(`#kiot_update_price_${itemSku}`).click(function() {
                $(`input`).css('background-color', '');
                $(this).css('background-color', 'yellow');
                this.select();
            });
        }

        function autoSelecPriceValue(itemSku, typeUniqueCode) {
            $(`#price_value_${typeUniqueCode}_${itemSku}`).click(function() {
                $(`input`).css('background-color', '');
                $(this).css('background-color', 'yellow');
                this.select();
            });
        }

        function updatePriceUnitByType(itemSku, typeUniqueCode) {
            const valueInput = document.querySelector(`input[name="price_value_${typeUniqueCode}_${itemSku}"]`);
            const unitTd = document.querySelector(`td[name="price_unit_${typeUniqueCode}_${itemSku}"]`);
            const capitalPriceValue = document.getElementById(`kiot_capital_price_${itemSku}`);
            const updatePriceValue = document.getElementById(`kiot_update_price_${itemSku}`);
            const labelOfPriceType = document.getElementById(`price_type_label_${typeUniqueCode}_${itemSku}`);
            var inputPricevalue;
            if (updatePriceValue && updatePriceValue.value != 0) {
                inputPricevalue = updatePriceValue.value;
                let input = updatePriceValue;
                let value = input.value.replace(/\./g, '');
                value = value.replace(/\D/g, '');
                input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            } else if (capitalPriceValue) {
                inputPricevalue = capitalPriceValue.innerText;
            } else {
                inputPricevalue = 0;
            }

            if (!valueInput || !unitTd || !inputPricevalue) return;
            let priceType = document.querySelector(
                `input[name="price_type_${typeUniqueCode}_${itemSku}"]:checked`);
            let priceValue = parseFloat(valueInput.value.replace(/\./g, '')) || 0;
            let updatePriceReformat = inputPricevalue.replace(/\./g, '');
            let updatePrice = parseFloat(updatePriceReformat) || 0;
            let result = 0;

            if (priceType && priceType.value === '%') {
                labelOfPriceType.innerHTML = "%";
                var num = updatePrice + (updatePrice * priceValue / 100);
                result = Math.ceil(num / 100) * 100;
            } else if (priceType && priceType.value === 'VND') {
                labelOfPriceType.innerHTML = "vnđ";
                result = updatePrice + priceValue;
            }
            unitTd.textContent = result ?
                Math.round(result).toLocaleString('vi-VN') :
                '';
            //reformat number
            valueInput.value = valueInput.value
                .replace(/\D/g, '')
                .replace(/^0+(?=\d)/, '')
                .replace(/^0+$/, '0')
                .replace(/\B(?=(\d{3})+(?!\d))/g, ".")
        }

        //Lưu và đồng bộ sản phẩm lên kiot
        function attachSyncCustomPriceEvents() {
            listItems.forEach(function(item) {
                let syncBtn = document.getElementById(
                    `sync_product_price_custom_${item.id_kiotviet}`)
                if (syncBtn) {
                    syncBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        syncBtn.textContent = "⬆️";
                        let flashNumOfSave = 0;
                        const custom_product = buildSaveCustomPricesOneProduct(item)

                        fetch("{{ route('admin.producteditcustomprice.syncPriceToKiot') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify(custom_product)
                            })
                            .then(response => response.json())
                            .then(res => {
                                console.log(res)
                                if (res.success) {
                                    flashNumOfSave++;
                                    if (flashNumOfSave == 1) {
                                        syncBtn.textContent = "✅";
                                    }
                                } else {
                                    syncBtn.textContent = '❌';
                                    setTimeout(() => syncBtn.textContent = '⬆️', 2000);
                                }
                            })
                            .catch(() => alert('Có lỗi khi lưu!'));

                    });
                }
            })
        }
        attachSyncCustomPriceEvents();

        // Điều hướng input bằng phím Enter
        $('input[type="text"]').not('#list_filter_search_input').on('keydown', function(e) {
            if (e.key === 'Enter' && !e.ctrlKey) {
                e.preventDefault();
                const inputs = $('input[type="text"]').not('#list_filter_search_input');
                const index = inputs.index(this);
                const next = inputs.eq(index + 1);
                this.select();
                if (next.length) {
                    inputs.css('background-color', '');
                    next.focus();
                    next.select();
                    next.css('background-color', 'yellow');
                }
            }
            if (e.key === 'Enter' && e.shiftKey && !e.ctrlKey) {
                e.preventDefault();
                const inputs = $('input[type="text"]').not('#list_filter_search_input');
                const index = inputs.index(this);
                const back = inputs.eq(index - 1);
                this.select();
                if (back.length) {
                    inputs.css('background-color', '');
                    back.focus();
                    back.select();
                    back.css('background-color', 'yellow');
                }
            }
        });

        document.getElementById('open_edit_list_popup').onclick = function() {
            document.getElementById('edit_list_popup').style.display = 'flex';
        };
    });
</script>