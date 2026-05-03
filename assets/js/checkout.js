/* ═══════════════════════════════════════════════════════
   Pure Peptides Checkout — assets/js/checkout.js
   ═══════════════════════════════════════════════════════ */

(function ($) {
    'use strict';

    /* ── 1. Countdown Timer ──────────────────────────── */
    (function initTimer() {
        var cfg   = window.ppCheckoutInline || {};
        var TOTAL = cfg.countdownSecs || 300;
        var elTop = document.getElementById('pp-countdown-top');
        var elBot = document.getElementById('pp-countdown');
        if (!elTop && !elBot) return;

        var saved     = sessionStorage.getItem('pp_checkout_timer');
        var remaining = (saved && parseInt(saved, 10) > 0)
            ? parseInt(saved, 10)
            : TOTAL;

        function fmt(sec) {
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            return (m > 0 ? m + ':' : '') + (s < 10 ? '0' : '') + s + (m === 0 ? 's' : '');
        }

        function tick() {
            if (remaining <= 0) {
                if (elTop) elTop.textContent = '00s';
                if (elBot) elBot.textContent = '00s';
                sessionStorage.removeItem('pp_checkout_timer');
                return;
            }
            remaining--;
            sessionStorage.setItem('pp_checkout_timer', remaining);
            var t = fmt(remaining);
            if (elTop) elTop.textContent = t;
            if (elBot) elBot.textContent = t;
            setTimeout(tick, 1000);
        }
        tick();
    })();

    /* ── 2. Coupon Application ───────────────────────── */
    $(document).on('click', '#pp-apply-coupon', function () {
        var btn  = $(this);
        var code = $('#pp-coupon-code').val().trim();
        var msg  = $('#pp-coupon-msg');

        if (!code) {
            msg.text('Please enter a discount code.').removeClass('success').addClass('error').show();
            return;
        }

        btn.text('Applying…').prop('disabled', true);
        msg.hide();

        $.post(window.ppCheckoutInline.ajaxUrl, {
            action:      'pp_apply_coupon',
            nonce:       window.ppCheckoutInline.nonce,
            coupon_code: code,
        })
        .done(function (res) {
            if (res.success) {
                msg.text('✓ Coupon applied!').removeClass('error').addClass('success').show();
                // Update totals in DOM
                if (res.data.subtotal)  $('#pp-subtotal').html(res.data.subtotal);
                if (res.data.total)     $('#pp-total').html(res.data.total);
                if (res.data.discount) {
                    var row = $('#pp-discount-row');
                    if (row.length) {
                        $('#pp-discount').html('&minus;' + res.data.discount);
                    } else {
                        $('#pp-totals .pp-totals-total').before(
                            '<div class="pp-totals-row pp-discount-row" id="pp-discount-row">' +
                            '<span>Discount</span>' +
                            '<span class="pp-val pp-discount-val" id="pp-discount">&minus;' + res.data.discount + '</span>' +
                            '</div>'
                        );
                    }
                    row.show();
                }
                // Also trigger WC block refresh if available
                if (typeof wp !== 'undefined' && wp.data) {
                    try {
                        wp.data.dispatch('wc/store/cart').applyDiscount(code);
                    } catch (e) {}
                }
            } else {
                msg.text(res.data.message || 'Invalid coupon.').removeClass('success').addClass('error').show();
            }
        })
        .fail(function () {
            msg.text('Something went wrong. Please try again.').removeClass('success').addClass('error').show();
        })
        .always(function () {
            btn.text('Apply').prop('disabled', false);
        });
    });

    /* Allow Enter key in coupon field */
    $(document).on('keypress', '#pp-coupon-code', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#pp-apply-coupon').trigger('click');
        }
    });

    /* ── 3. Card Number Formatting & Brand Detection ─── */
    var CARD_PATTERNS = {
        VISA:       /^4/,
        MASTERCARD: /^5[1-5]|^2[2-7]/,
        AMEX:       /^3[47]/,
        DISCOVER:   /^6(?:011|5)/,
    };
    var CARD_ICONS = {
        VISA: '💳', MASTERCARD: '💳', AMEX: '💳', DISCOVER: '💳',
    };

    $(document).on('input', '#pp_card_number', function () {
        var raw    = $(this).val().replace(/\D/g, '').substring(0, 16);
        var groups = raw.match(/.{1,4}/g) || [];
        $(this).val(groups.join(' '));

        // Detect brand
        var brand  = 'UNKNOWN';
        for (var name in CARD_PATTERNS) {
            if (CARD_PATTERNS[name].test(raw)) { brand = name; break; }
        }
        var icon = $('#pp-card-brand-icon');
        if (brand !== 'UNKNOWN') {
            icon.text(CARD_ICONS[brand] || '💳');
        } else {
            icon.text('💳');
        }
    });

    /* ── 4. Expiry Formatting ────────────────────────── */
    $(document).on('input', '#pp_card_expiry', function () {
        var raw = $(this).val().replace(/\D/g, '').substring(0, 4);
        if (raw.length >= 3) {
            $(this).val(raw.substring(0, 2) + ' / ' + raw.substring(2));
        } else if (raw.length === 2) {
            $(this).val(raw + ' / ');
        } else {
            $(this).val(raw);
        }
    });

    /* ── 5. CVV — digits only ────────────────────────── */
    $(document).on('input', '#pp_card_cvc', function () {
        $(this).val($(this).val().replace(/\D/g, '').substring(0, 4));
    });

    /* ── 6. Name on Card — uppercase ─────────────────── */
    $(document).on('input', '#pp_card_name', function () {
        var pos = this.selectionStart;
        $(this).val($(this).val().toUpperCase());
        this.setSelectionRange(pos, pos);
    });

    /* ── 7. Show all WC Block checkout steps ─────────── */
    function showAllSteps() {
        document.querySelectorAll('.wc-block-components-checkout-step').forEach(function (el) {
            el.style.display = 'block';
        });
        document.querySelectorAll('.wc-block-components-checkout-step__content').forEach(function (el) {
            el.style.display = 'block';
        });
    }

    $(document).ready(function () {
        showAllSteps();
        setTimeout(showAllSteps, 600);
        setTimeout(showAllSteps, 1800);

        // Observe DOM changes (React re-renders)
        if (window.MutationObserver) {
            var target = document.querySelector('.pp-woo-form-wrap') || document.body;
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    if (m.addedNodes.length) showAllSteps();
                });
            }).observe(target, { childList: true, subtree: true });
        }
    });

})(jQuery);
