(function($) {
    'use strict';

    let productIndex = 0;

    $(document).ready(function() {
        productIndex = $('#blockio-products-list .blockio-product-item').length;
        $('.blockio-product-select').each(function() {
            initProductSelect($(this));
        });
        $('#blockio-add-product').on('click', function() {
            addProductRow();
        });
        $(document).on('click', '.blockio-remove-product', function() {
            const $item = $(this).closest('.blockio-product-item');
            const productId = $item.find('.blockio-set-primary').data('product-id');
            if ($('#blockio_primary_product').val() == productId) {
                $('#blockio_primary_product').val('');
            }
            $item.remove();
        });
        $(document).on('click', '.blockio-set-primary', function() {
            const productId = $(this).data('product-id');
            $('#blockio_primary_product').val(productId);
            $('.blockio-set-primary').removeClass('is-primary').text(blockioLpkitPostMeta.strings.set_primary);
            $(this).addClass('is-primary').text(blockioLpkitPostMeta.strings.primary);
        });
    });

    function addProductRow() {
        const html = `
            <div class="blockio-product-item" data-index="${productIndex}">
                <div class="blockio-product-select-wrapper">
                    <select name="blockio_products[${productIndex}][product_id]" class="blockio-product-select" style="width: 100%;">
                    </select>
                </div>
                <div class="blockio-product-attribute-value">
                    <input type="text"
                           name="blockio_products[${productIndex}][attribute_value]"
                           value=""
                           placeholder="Valor do atributo (ex: Preto, Branco)"
                           class="regular-text" />
                </div>
                <div class="blockio-product-color">
                    <input type="text"
                           name="blockio_products[${productIndex}][color_hex]"
                           value="#000000"
                           placeholder="#000000"
                           class="blockio-color-input regular-text"
                           pattern="#[0-9A-Fa-f]{6}" />
                    <input type="color"
                           class="blockio-color-picker"
                           value="#000000" />
                </div>
                <div class="blockio-product-actions">
                    <button type="button" class="button blockio-set-primary" data-product-id="">
                        ${blockioLpkitPostMeta.strings.set_primary}
                    </button>
                    <button type="button" class="button blockio-remove-product">
                        ${blockioLpkitPostMeta.strings.remove}
                    </button>
                </div>
            </div>
        `;
        $('#blockio-products-list').append(html);
        initProductSelect($('#blockio-products-list .blockio-product-select').last());
        initColorPicker($('#blockio-products-list .blockio-color-picker').last());
        productIndex++;
    }

    function initColorPicker($picker) {
        const $input = $picker.siblings('.blockio-color-input');
        $picker.on('change', function() {
            $input.val($(this).val());
        });
        $input.on('input', function() {
            const val = $(this).val();
            if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                $picker.val(val);
            }
        });
    }

    $('.blockio-color-picker').each(function() {
        initColorPicker($(this));
    });

    function initProductSelect($select) {
        if ($.fn.select2) {
            $select.select2({
                ajax: {
                    url: blockioLpkitPostMeta.ajax_url,
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            action: 'blockio_lpkit_search_products',
                            term: params.term,
                            nonce: blockioLpkitPostMeta.nonce
                        };
                    },
                    processResults: function(data) {
                        if (data.success) {
                            return {
                                results: (data.data || []).map(function(item) {
                                    return { id: item.id, text: item.text };
                                })
                            };
                        }
                        return { results: [] };
                    },
                    cache: true
                },
                minimumInputLength: 2,
                placeholder: blockioLpkitPostMeta.strings.select_products,
                allowClear: true
            });
            $select.on('select2:select', function(e) {
                const data = e.params.data;
                const $item = $(this).closest('.blockio-product-item');
                $item.find('.blockio-set-primary').data('product-id', data.id);
            });
        }
    }
})(jQuery);
