@foreach ($bunchOfProductsData['attributeSuperKeys'] as $attributeSuperKey)
    <p class="product_detail_info_attr_header">
        <span class="product_detail_info_attr_label">
            {{ mb_convert_case($attributeSuperKey['name'], MB_CASE_TITLE, 'UTF-8') }}:
        </span>
        <span class="product_detail_info_attr_value attr" id="attr_{{ $attributeSuperKey['code'] }}"
            data_code="{{ $attributeSuperKey['code'] }}">
            @foreach ($attributeSuperKey['values'] as $value)
                @if ($value == $bunchOfProductsData['activedProduct']['attributes'][$attributeSuperKey['code']])
                    <span class="actived" data_value="{{ $value }}">
                        {!! nl2br(e(wordwrap($value, 50, "\n", true))) !!}
                    </span>
                @else
                    <span data_value="{{ $value }}">{{ $value }}</span>
                @endif
            @endforeach
        </span>
    </p>
@endforeach
<p class="product_detail_info_attr_header">
    <span class="product_detail_info_attr_label">
        Đơn Vị:
    </span>
    <span class="product_detail_info_attr_value" id="product_detail_unit_values">
        @foreach ($bunchOfProductsData['unitData'][$product->id_kiotviet] as $k => $unit)
            @if ($k != $product->id_kiotviet)
                <span data_value="{{ $unit }}">{{ $unit }}</span>
            @else
                <span data_value="{{ $unit }}" class="actived">{{ $unit }}</span>
            @endif
        @endforeach
    </span>
</p>

<script>
    let bunchOfProductsData = JSON.parse(`{!! json_encode($bunchOfProductsData) !!}`);
    document.addEventListener('DOMContentLoaded', function() {
        $(".product_detail_info_attr_value.attr").on("click", "span:not(.actived)", async function() {
            let valueListDom = $(this).closest(".product_detail_info_attr_value");
            let attrCode = valueListDom.attr("data_code");
            let activedValue = $(this).attr("data_value");

            valueListDom.find('span.actived').removeClass("actived");
            $(this).addClass("actived");

            await resetActivedProductId();
            await resetActivedMasterunitProductId();
            await resetActivedProductUnit();
            await resetActivedProductAttrs(attrCode, activedValue);
            await setActivedProductValue();
            await setActivedMasterUnitProductId();
            await setDefaultActivedProductId();
            await setDefaultActivedProductUnit();

            let levelOfChangedAttr = await getLevelOfChangedAttr(attrCode);
            await setAttributeSuperKeyValues(levelOfChangedAttr);
            await setUnitSuperKeyValues();

            await updateAttrDom(levelOfChangedAttr);
            await setIndexDataItemActivedProduct();
            await updateDom();

        });

        $("#product_detail_unit_values").on("click", "span:not(.actived)", async function() {
            let valueUnitListDom = $(this).closest(".product_detail_info_attr_value");
            let activedValue = $(this).attr("data_value");

            valueUnitListDom.find('span.actived').removeClass("actived");
            $(this).addClass("actived");

            await resetActivedProductId();
            await resetActivedProductUnit();
            await setActivedProductId(activedValue);
            await setActivedProductUnit();
            await setIndexDataItemActivedProduct();
            isChangeUnit = true;
            await updateDom(isChangeUnit);

        });

        async function resetActivedProductId() {
            bunchOfProductsData.activedProduct.id = null;
        }
        async function resetActivedMasterunitProductId() {
            bunchOfProductsData.activedProduct.masterUnitId = null;
        }
        async function resetActivedProductUnit() {
            bunchOfProductsData.activedProduct.unit = null;
        }
        async function resetActivedProductAttrs(attrCode, activedValue) {
            let resetLowerAttrOfActived = false;
            for (const [code, value] of Object.entries(bunchOfProductsData.activedProduct.attributes)) {
                if (attrCode != code && !resetLowerAttrOfActived) {
                    continue;
                } else if (attrCode == code) {
                    bunchOfProductsData.activedProduct.attributes[code] = activedValue;
                    resetLowerAttrOfActived = true;
                    continue;
                } else {
                    bunchOfProductsData.activedProduct.attributes[code] = null;
                }
            }
        }

        async function existNullAttrActivedProduct() {
            highestIndexNullAttr = 0;
            isNullAttr = false;

            for (const [code, value] of Object.entries(bunchOfProductsData.activedProduct.attributes)) {
                if (bunchOfProductsData.activedProduct.attributes[code] != null) {
                    highestIndexNullAttr++;
                    continue;
                } else {
                    isNullAttr = true;
                }
                break;
            }
            if (!isNullAttr) {
                return -1;
            } else {
                return highestIndexNullAttr;
            }
        }
        async function setActivedProductValue() {

            let highestIndexNullAttr = await existNullAttrActivedProduct();
            if (highestIndexNullAttr == -1) {
                return;
            }

            let iswholeLoop = true;
            for (const [id, attrs] of Object.entries(bunchOfProductsData.attributeData)) {
                element = 0;
                let isLoop = true;
                for (const [code, value] of Object.entries(attrs)) {
                    if (
                        element < highestIndexNullAttr &&
                        bunchOfProductsData.activedProduct.attributes[code] != value
                    ) {
                        isLoop = false;
                    } else if (
                        element < highestIndexNullAttr &&
                        bunchOfProductsData.activedProduct.attributes[code] == value
                    ) {
                        element++;
                        continue;
                    } else {
                        bunchOfProductsData.activedProduct.attributes[code] = value;
                        isLoop = false;
                        iswholeLoop = false;
                    }
                    if (!isLoop) {
                        break;
                    }
                }
                if (!iswholeLoop) {
                    break;
                }
            }
            if (!iswholeLoop) {
                setActivedProductValue();
            }
        }
        async function setActivedMasterUnitProductId() {
            for (const [id, attrs] of Object.entries(bunchOfProductsData.attributeData)) {
                isActiveProduct = true;
                for (const [code, value] of Object.entries(attrs)) {
                    if (bunchOfProductsData.activedProduct.attributes[code] != value) {
                        isActiveProduct = false;
                        break;
                    }
                }
                if (isActiveProduct) {
                    bunchOfProductsData.activedProduct.masterUnitId = id;
                    break;
                }
            }
        }
        async function setDefaultActivedProductId() {
            let masterUnitProductId = bunchOfProductsData.activedProduct.masterUnitId;
            for (const [id, value] of Object.entries(bunchOfProductsData.unitData[masterUnitProductId])) {
                bunchOfProductsData.activedProduct.id = id;
                break;
            }
        }
        async function setDefaultActivedProductUnit() {
            let activedMasterunitProductId = bunchOfProductsData.activedProduct.masterUnitId;
            let activedProductId = bunchOfProductsData.activedProduct.id;
            bunchOfProductsData.activedProduct.unit =
                bunchOfProductsData.unitData[activedMasterunitProductId][activedProductId];
        }

        async function getLevelOfChangedAttr(attrCode) {
            let index = bunchOfProductsData.attributeSuperKeys.findIndex(function(value) {
                return value.code == attrCode;
            });

            return index;
        }
        async function resetSuperKeyValues(levelOfChangedAttr) {
            for (const [id, attrs] of Object.entries(bunchOfProductsData.attributeSuperKeys)) {
                if (id <= levelOfChangedAttr) {
                    continue;
                }
                bunchOfProductsData.attributeSuperKeys[id]['values'] = [];
            }
        }
        async function setAttributeSuperKeyValues(levelOfChangedAttr) {
            await resetSuperKeyValues(levelOfChangedAttr)
            let indexOfsupperKey;
            for (const [id, attrs] of Object.entries(bunchOfProductsData.attributeData)) {
                let indexLevelElement = 0;
                let preAttrActivedProduct = [];
                let preAttrObjectData = [];
                for (const [code, value] of Object.entries(attrs)) {
                    if (indexLevelElement > levelOfChangedAttr) {
                        let indexOfsupperKey = bunchOfProductsData.attributeSuperKeys.map(e => e.code)
                            .indexOf(code);
                        let targetSupperKeyCode = bunchOfProductsData.attributeSuperKeys[indexOfsupperKey][
                            "code"
                        ];
                        let targetSupperKeyValues = bunchOfProductsData.attributeSuperKeys[indexOfsupperKey]
                            ["values"];
                        if (
                            targetSupperKeyCode == code &&
                            !targetSupperKeyValues.includes(value) &&
                            JSON.stringify(preAttrActivedProduct) == JSON.stringify(preAttrObjectData)
                        ) {
                            bunchOfProductsData.attributeSuperKeys[indexOfsupperKey]["values"].push(value);
                        }
                    }

                    preAttrActivedProduct.push(bunchOfProductsData.activedProduct.attributes[code]);
                    preAttrObjectData.push(value);
                    indexLevelElement++;
                }
            }
        }
        async function setUnitSuperKeyValues() {
            bunchOfProductsData.unitSuperKeyValues = [];
            let masterUnitProductId = bunchOfProductsData.activedProduct.masterUnitId;
            for (const [id, value] of Object.entries(bunchOfProductsData.unitData[masterUnitProductId])) {
                if (!bunchOfProductsData.unitSuperKeyValues.includes(value)) {
                    bunchOfProductsData.unitSuperKeyValues.push(value);
                }
            }
        }

        async function updateAttrDom(levelOfChangedAttr) {
            for (const [index, attr] of Object.entries(bunchOfProductsData.attributeSuperKeys)) {
                if (index > levelOfChangedAttr) {
                    let attrDom = $("#attr_" + attr.code);
                    attrDom.html("")
                    let tagHtml;
                    attr.values.forEach(function(attrName) {
                        if (attrName == bunchOfProductsData.activedProduct.attributes[attr.code]) {
                            tagHtml = `<span class="actived" data_value="` + attrName + `">` +
                                attrName + `</span>`;
                        } else {
                            tagHtml = `<span data_value="` + attrName + `">` + attrName + `</span>`;
                        }
                        attrDom.append(tagHtml)
                    });
                }
            }

            let unitDom = $("#product_detail_unit_values");
            unitDom.html("");
            bunchOfProductsData.unitSuperKeyValues.forEach(function(unitName) {
                if (unitName == bunchOfProductsData.activedProduct.unit) {
                    tagHtml = `<span class="actived" data_value="` + unitName + `" >` + unitName +
                        `</span>`;
                } else {
                    tagHtml = `<span data_value="` + unitName + `" >` + unitName + `</span>`;
                }
                unitDom.append(tagHtml)
            });
        }

        async function setActivedProductId(activedValue) {
            activedMasterUnitProductId = bunchOfProductsData.activedProduct.masterUnitId;
            for (const [id, value] of Object.entries(bunchOfProductsData.unitData[
                    activedMasterUnitProductId])) {
                if (value == activedValue) {
                    bunchOfProductsData.activedProduct.id = id;
                }
            }
        }
        async function setActivedProductUnit(activedMasterUnitProductId, activedValue) {
            activedMasterUnitProductId = bunchOfProductsData.activedProduct.masterUnitId;
            activedProductId = bunchOfProductsData.activedProduct.id;
            bunchOfProductsData.activedProduct.unit =
                bunchOfProductsData.unitData[activedMasterUnitProductId][activedProductId];
        }

        async function setIndexDataItemActivedProduct() {
            bunchOfProductsData.activedProduct.indexDataItem =
                await bunchOfProductsData.productData.map(e => parseInt(e.id_kiotviet)).indexOf(parseInt(
                    bunchOfProductsData.activedProduct.id));
        }
        async function updateDom(isChangeUnit = false) {
            let activedProductData = bunchOfProductsData.productData[bunchOfProductsData.activedProduct
                .indexDataItem];

            let titleHTML = activedProductData.title;
            if (
                bunchOfProductsData.activedProduct.attributes &&
                Object.keys(bunchOfProductsData.activedProduct.attributes).length
            ) {
                titleHTML += ` ( `;
                for (const [key, value] of Object.entries(bunchOfProductsData.activedProduct.attributes)) {
                    titleHTML += (value + ` - `);
                }
                titleHTML = titleHTML.substr(0, titleHTML.length - 3);
                titleHTML += ` )`;
            }

            $("#product_detail_title").html(titleHTML);

            $("#product_detail_info_invetory").html("");
            activedProductData.activeInvetories.forEach(function(invetory) {
                let invetoryDOM;
                if (invetory.on_hand > 0) {
                    invetoryDOM = `

                            <span class="product_detail_info_attr_label">` + invetory.branch_name + `</span>
                            <span class="product_detail_info_attr_value">
                                ` + Math.floor(invetory.on_hand) + ` ` + activedProductData.unit + `
                            </span><br><br>
                    `;
                } else {
                    invetoryDOM = `

                            <span class="product_detail_info_attr_label">` + invetory.branch_name + `&nbsp:&nbsp</span>
                            <span class="product_detail_info_attr_value">
                                Liên hệ
                            </span><br>
                    `;
                }
                $("#product_detail_info_invetory").append(invetoryDOM);
            });

            $("#product_detail_info_price").html("");
            let priceDOM;
            if (activedProductData.price) {
                priceDOM = `
                    <span class="product_detail_info_price_real">
                        Giá :
                    </span><span class="product_detail_info_price_real">` + numberFormat(activedProductData.price, 0,
                    ",", ".") + ` VND<span>
                `;
            } else {
                priceDOM = `
                    <span class="product_detail_info_price_real">
                        Giá Liên Hệ
                    </span>
                `;
            }
            $("#product_detail_info_price").append(priceDOM);
            $("#product_detail_info_qty").find("input.order_qty").eq(0).prop("id", "product_detail_" +
                activedProductData.id);

            $("#product_detail_order_submit").find("button.order_submit").eq(0)?.attr("data_id",
                activedProductData.id);

            if (!isChangeUnit) {
                if (!activedProductData.images.length) {
                    $("#product_detail_gallery_container").html("");
                } else {
                    let heightScreen = $("#product_detail_gallery_screen").height();

                    let galerryHTML = `
                    <div class="product_detail_gallery">
                        <div class="product_detail_gallery_screen" id="product_detail_gallery_screen">
                            <div class="product_detail_gallery_screen_board splide__track">
                                <div class="product_detail_gallery_screen_items splide__list">
                    `;

                    activedProductData.images.forEach(function(value, index) {
                        galerryHTML += `
                        <div class="product_detail_gallery_screen_item splide__slide"
                            data_src ="` + value.image + `" data_origin_src ="` + value.image.replace(
                            "/upload/kiotviet", "/upload/kiotviet/origin") + `"
                        >
                        `;
                        if (index) {
                            galerryHTML += `
                            <img
                                src="` + value.image + `"
                                alt="` + activedProductData.title + ` ` + (index + 1) + `"/>
                            `;
                        } else {
                            galerryHTML += `
                            <img
                                src="` + value.image + `"
                                alt="` + activedProductData.title + ` ` + (index + 1) + `"/>
                            `;
                        }
                        galerryHTML += `
                        </div>
                        `;
                    });

                    galerryHTML += `
                            </div>
                        </div>
                    </div>
                    `;
                    galerryHTML += `
                    <div class="product_detail_gallery_remote" id="product_detail_gallery_remote">
                        <div class="product_detail_gallery_remote_move splide__arrows">
                            <img
                                src="/assets/images/svg/chevron_left_black.svg"
                                class="product_detail_gallery_remote_left splide__arrow splide__arrow--prev"
                                alt="gallery left arrow"
                            />
                            <img
                                src="/assets/images/svg/chevron_right_black.svg"
                                class="product_detail_gallery_remote_right splide__arrow splide__arrow--next"
                                alt="gallery right arrow"
                            />
                        </div>
                    `;
                    galerryHTML += `
                    <div class="product_detail_gallery_remote_board splide__track">
                        <div class="product_detail_gallery_remote_items splide__list">
                    `;
                    activedProductData.images.forEach(function(value, index) {
                        galerryHTML += `
                        <div class="product_detail_gallery_remote_item splide__slide" data_src ="` + value.thumb + `">
                            <img
                                src="` + value.thumb + `"
                                alt="list ` + activedProductData.title + ` ` + (index + 1) + `" />
                        </div>
                        `;
                    });
                    galerryHTML += `
                                </div>
                            </div>
                        </div>
                    </div>
                    `;
                    $("#product_detail_gallery_container").html("").append(galerryHTML);

                    let remote;
                    if (window.innerWidth < 1200) {
                        remote = new Splide('#product_detail_gallery_remote', {
                            type: 'loop',
                            rewind: true,
                            perPage: 5,
                            perMove: 1,
                            isNavigation: true,
                            pagination: false,
                            arrows: true,
                        });
                    } else {
                        remote = new Splide('#product_detail_gallery_remote', {
                            rewind: true,
                            direction: 'ttb',
                            autoHeight: true,
                            heightRatio: '5.0',
                            perMove: 1,
                            isNavigation: true,
                            pagination: false,
                            arrows: true,
                        });
                    }
                    let screen = new Splide('#product_detail_gallery_screen', {
                        type: 'fade',
                        heightRatio: '1.0',
                        pagination: false,
                        arrows: false,
                        swipeDistanceThreshold: '2rem',
                    });
                    screen.sync(remote);
                    screen.mount();
                    $("#product_detail_gallery_container").append(function() {
                        $("#product_detail_gallery_screen-list").find("img").eq(0).on("load",
                            function() {
                                remote.mount();
                                showGallerry('product_detail_gallery_screen',
                                    'product_detail_gallery_remote');
                            });
                    });

                }
            }
        }
        $('img[alt*="display"]').each(function() {
            let currentAlt = $(this).attr('alt');
            let newAlt = currentAlt.replace('display', '').trim();
            $(this).attr('alt', newAlt);
        });
    });
</script>
