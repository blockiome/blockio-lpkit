/**
 * BlockIO LPKit – Sticky Cart (Landing Page)
 * Comportamento idêntico ao WCX sticky: simples = add direto; variável = modal com opções.
 */
(function() {
    'use strict';
    var lpConfig = window.blockioLPKitStickyCart || {};
    var wcxConfig = window.blockioWCXSidecart || {};
    var ajaxUrl = lpConfig.ajax_url || wcxConfig.ajax_url || '/wp-admin/admin-ajax.php';
    var nonce = lpConfig.add_to_cart_nonce || '';

    function getSticky() { return document.querySelector('.blockio-lp-sticky-cart'); }

    function openModal(sticky) {
        var modal = document.getElementById('blockio-lp-sticky-variation-modal');
        if (!modal) return;
        var varsEl = document.getElementById('blockio-lp-sticky-modal-variations');
        if (!varsEl) return;
        varsEl.innerHTML = '<p class="uk-text-center" style="padding:20px;">Carregando opções...</p>';

        var postId = sticky.dataset.postId;
        var switcher = document.querySelector('.blockio-woo-product-lp-switcher[data-post-id="' + postId + '"]') ||
                       document.querySelector('.blockio-woo-product-lp[data-post-id="' + postId + '"] .blockio-variations-selector');
        var parentWithMap = document.querySelector('.blockio-woo-product-lp-switcher[data-post-id="' + postId + '"]') ||
                           document.querySelector('.blockio-woo-product-lp[data-post-id="' + postId + '"]');

        if (!parentWithMap || !parentWithMap.dataset.productMap) {
            varsEl.innerHTML = '<p class="uk-text-muted">Selecione as opções na área do produto acima.</p>';
        } else {
            var clone = (switcher || parentWithMap.querySelector('.blockio-variations-selector') || parentWithMap).cloneNode(true);
            clone.querySelectorAll('.blockio-message-box, .uk-alert').forEach(function(el) { el.remove(); });
            varsEl.innerHTML = '';
            varsEl.appendChild(clone);
            bindModalSwitcher(varsEl, parentWithMap.dataset.productMap, parentWithMap.dataset.primaryAttribute || '', sticky);
        }

        if (typeof UIkit !== 'undefined' && UIkit.modal) UIkit.modal(modal).show();
    }

    function bindModalSwitcher(container, productMapJson, primaryAttr, sticky) {
        var productMap = {};
        try { productMap = JSON.parse(productMapJson || '{}'); } catch (e) {}
        var selectedPrimary = '';
        var selectedVars = {};
        var addBtn = container.closest('.blockio-lp-sticky-modal') && container.closest('.blockio-lp-sticky-modal').querySelector('.blockio-lp-sticky-modal__add-to-cart');
        var imgEl = document.getElementById('blockio-lp-sticky-modal-image');
        var priceEl = document.getElementById('blockio-lp-sticky-modal-price');

        function findMatching() {
            var baseId = null, varId = null, varAttrs = {}, match = null;
            for (var k in productMap) {
                var p = productMap[k];
                if (String(p.attribute_value) === String(selectedPrimary) && !p.variation_id) { baseId = p.id; break; }
            }
            if (baseId) {
                var keys = Object.keys(selectedVars).filter(function(k) { return selectedVars[k]; });
                if (keys.length) {
                    for (var k in productMap) {
                        var p = productMap[k];
                        if (p.attribute_value !== selectedPrimary || !p.variation_id) continue;
                        var all = true;
                        keys.forEach(function(attr) {
                            var v = (p.variation_attributes_normalized || {})[attr] || (p.variation_attributes || {})['attribute_' + attr] || (p.variation_attributes || {})['attribute_pa_' + attr];
                            if (v !== selectedVars[attr]) all = false;
                        });
                        if (all) { match = p; break; }
                    }
                }
                if (!match) {
                    for (var k in productMap) {
                        var p = productMap[k];
                        if (p.attribute_value === selectedPrimary && !p.variation_id) { match = p; break; }
                    }
                }
            }
            return match;
        }

        function updateModalUI(match) {
            if (addBtn) {
                if (match) {
                    addBtn.disabled = false;
                    addBtn.dataset.productId = match.id;
                    addBtn.dataset.variationId = match.variation_id || '';
                    addBtn.dataset.variationAttrs = JSON.stringify(match.variation_attributes || {});
                } else {
                    addBtn.disabled = true;
                    delete addBtn.dataset.productId;
                    delete addBtn.dataset.variationId;
                    delete addBtn.dataset.variationAttrs;
                }
            }
            if (match) {
                if (imgEl && match.images && match.images[0] && match.images[0].url) imgEl.src = match.images[0].url;
                if (priceEl && match.price) priceEl.innerHTML = '<span class="woocommerce-Price-amount">R$ ' + parseFloat(match.price).toFixed(2).replace('.', ',') + '</span>';
            }
        }

        container.querySelectorAll('.color-option').forEach(function(opt) {
            opt.addEventListener('click', function() {
                container.querySelectorAll('.color-option').forEach(function(o) { o.classList.remove('active'); });
                this.classList.add('active');
                selectedPrimary = this.dataset.value || '';
                selectedVars = {};
                setAvailability();
                container.querySelectorAll('.blockio-variation-attribute').forEach(function(attrEl) {
                    var first = attrEl.querySelector('.size-option:not(.disabled)');
                    if (first) {
                        attrEl.querySelectorAll('.size-option').forEach(function(o) { o.classList.remove('active'); });
                        first.classList.add('active');
                        selectedVars[attrEl.dataset.attribute] = first.dataset.value;
                    }
                });
                updateModalUI(findMatching());
            });
        });

        container.querySelectorAll('.size-option').forEach(function(opt) {
            opt.addEventListener('click', function() {
                if (this.classList.contains('disabled')) return;
                var attr = this.dataset.attribute;
                container.querySelectorAll('.size-option[data-attribute="' + attr + '"]').forEach(function(o) { o.classList.remove('active'); });
                this.classList.add('active');
                selectedVars[attr] = this.dataset.value;
                updateModalUI(findMatching());
            });
        });

        function setAvailability() {
            var avail = {};
            var primaryNorm = (primaryAttr || '').replace(/^pa_/, '');
            for (var k in productMap) {
                var p = productMap[k];
                if (String(p.attribute_value) !== String(selectedPrimary) || !p.variation_id) continue;
                if (p.in_stock === false || p.stock_status === 'outofstock') continue;
                var norm = p.variation_attributes_normalized || {};
                for (var an in norm) {
                    var ov = norm[an];
                    if (!ov) continue;
                    var anr = (an || '').replace(/^pa_/, '');
                    if (anr === primaryNorm) continue;
                    var pa = an.indexOf('pa_') === 0 ? an : 'pa_' + an;
                    if (!avail[an]) avail[an] = {};
                    avail[an][ov] = true;
                    if (!avail[pa]) avail[pa] = {};
                    avail[pa][ov] = true;
                }
            }
            container.querySelectorAll('.blockio-variation-attribute').forEach(function(attrEl) {
                var attrName = attrEl.dataset.attribute;
                var attrAvail = avail[attrName] || avail['pa_' + attrName] || avail[(attrName || '').replace(/^pa_/, '')] || {};
                attrEl.querySelectorAll('.size-option').forEach(function(opt) {
                    opt.classList.toggle('disabled', !attrAvail[opt.dataset.value]);
                });
            });
        }

        var firstColor = container.querySelector('.color-option.active') || container.querySelector('.color-option');
        if (firstColor) {
            selectedPrimary = firstColor.dataset.value || '';
            setAvailability();
            container.querySelectorAll('.blockio-variation-attribute').forEach(function(attrEl) {
                var act = attrEl.querySelector('.size-option.active:not(.disabled)') || attrEl.querySelector('.size-option:not(.disabled)');
                if (act) {
                    attrEl.querySelectorAll('.size-option').forEach(function(o) { o.classList.remove('active'); });
                    act.classList.add('active');
                    selectedVars[attrEl.dataset.attribute] = act.dataset.value;
                }
            });
        }
        updateModalUI(findMatching());
    }

    function addToCart(sticky, productId, variationId, variationAttrs, closeModal) {
        var data = { action: 'blockio_lpkit_add_to_cart', product_id: productId, nonce: nonce };
        if (variationId) data.variation_id = variationId;
        if (variationAttrs) Object.keys(variationAttrs).forEach(function(k) { data[k] = variationAttrs[k]; });
        fetch(ajaxUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams(data) })
        .then(function(r) { return r.text().then(function(t) { try { return JSON.parse(t); } catch (e) { throw new Error('Invalid'); } }); })
        .then(function(res) {
            if (res && res.success && res.data) {
                if (res.data.fragments) {
                    Object.keys(res.data.fragments).forEach(function(key) {
                        var el = document.querySelector(key);
                        if (el) el.outerHTML = res.data.fragments[key];
                    });
                }
                if (typeof jQuery !== 'undefined') jQuery(document.body).trigger('added_to_cart', [res.data.fragments, res.data.cart_hash, null]);
                try { document.dispatchEvent(new CustomEvent('blockio_wcx_added_to_cart', { detail: { fragments: res.data.fragments } })); } catch (e) {}
                if (closeModal) {
                    try {
                        var m = document.getElementById('blockio-lp-sticky-variation-modal');
                        if (m && typeof UIkit !== 'undefined' && UIkit.modal) {
                            var i = UIkit.modal(m);
                            if (i && typeof i.hide === 'function') i.hide();
                        }
                    } catch (e) { /* evita que erro ao fechar modal dispare alerta */ }
                }
            } else {
                alert(res.data && res.data.message ? res.data.message : 'Erro ao adicionar ao carrinho.');
            }
        })
        .catch(function() { alert('Erro ao adicionar ao carrinho.'); });
    }

    function init() {
        document.addEventListener('click', function(e) {
            var sticky = getSticky();
            if (!sticky) return;
            var isVar = sticky.dataset.isVariable === '1';

            var addBtn = e.target.closest('.blockio-lp-sticky-cart__btn--add-to-cart');
            if (addBtn && sticky.contains(addBtn)) {
                e.preventDefault();
                e.stopPropagation();
                if (isVar) openModal(sticky);
                else addToCart(sticky, parseInt(sticky.dataset.productId), null, null, false);
                return;
            }

            var modalAdd = e.target.closest('.blockio-lp-sticky-modal__add-to-cart');
            if (modalAdd) {
                e.preventDefault();
                e.stopPropagation();
                var pid = parseInt(modalAdd.dataset.productId);
                var vid = modalAdd.dataset.variationId ? parseInt(modalAdd.dataset.variationId) : null;
                var attrs = {};
                try { attrs = JSON.parse(modalAdd.dataset.variationAttrs || '{}'); } catch (e) {}
                if (pid) addToCart(sticky, pid, vid, Object.keys(attrs).length ? attrs : null, true);
                return;
            }
        }, true);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
