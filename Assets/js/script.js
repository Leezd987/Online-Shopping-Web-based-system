$(function () {
 
    /* ================================================================
       1. SHARED UTILITY — phone validation
       ================================================================ */
    function validatePhone(val) {
        if (!val) return null;
        if (!/^\d{3}-\d{7,8}$/.test(val))
            return 'Phone number must be in format: 01X-XXXXXXX (3 digits, hyphen, 7–8 digits).';
        return null;
    }
 
    /* ================================================================
       2. TOAST NOTIFICATION (used by AJAX add-to-cart)
       ================================================================ */
    function showToast(message, type) {
        var old = document.getElementById('cart-toast');
        if (old) old.remove();
 
        var toast = $('<div id="cart-toast"></div>')
            .text(message)
            .addClass('cart-toast cart-toast--' + (type || 'success'));
 
        $('body').append(toast);
 
        // Trigger reflow then fade in
        toast[0].getBoundingClientRect();
        toast.addClass('cart-toast--visible');
 
        setTimeout(function () {
            toast.removeClass('cart-toast--visible');
            setTimeout(function () { toast.remove(); }, 350);
        }, 3000);
    }
 
    /* ================================================================
       3. AJAX ADD-TO-CART
       Handles any form with class="add-to-cart-form".
       Expected hidden fields: product_id, optionally quantity.
       The form action must point to member/cart/add.php.
       ================================================================ */
    $(document).on('submit', '.add-to-cart-form', function (e) {
        e.preventDefault();
 
        var $form = $(this);
        var $btn  = $form.find('[type="submit"]');
        var originalText = $btn.text();
 
        $btn.prop('disabled', true).text('Adding…');
 
        $.ajax({
            url:     $form.attr('action'),
            method:  'POST',
            data:    $form.serialize(),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            dataType: 'json',
        })
        .done(function (res) {
            if (res.success) {
                showToast(res.message, 'success');
                if (res.info) showToast(res.info, 'info');
 
                // Update cart badge if one exists in the nav
                if (typeof res.cart_count !== 'undefined') {
                    $('#cart-count').text(res.cart_count);
                }
            } else {
                if (res.redirect) {
                    window.location.href = res.redirect;
                } else {
                    showToast(res.message, 'error');
                }
            }
        })
        .fail(function () {
            showToast('Could not reach the server. Please try again.', 'error');
        })
        .always(function () {
            $btn.prop('disabled', false).text(originalText);
        });
    });
 
    /* ================================================================
       4. CART PAGE  (member/cart/index.php)
       ================================================================ */
    var TAX_RATE = 0.06;
 
    function refreshTotals() {
        var subtotal = 0;
        $('.qty-input').each(function () {
            var qty    = parseInt($(this).val(), 10) || 0;
            var price  = parseFloat($(this).data('price')) || 0;
            var cartId = $(this).data('cart-id');
            var line   = qty * price;
            subtotal  += line;
            $('#sub-' + cartId).text('RM ' + line.toFixed(2));
        });
        var tax   = subtotal * TAX_RATE;
        var total = subtotal + tax;
        $('#summary-subtotal').text('RM ' + subtotal.toFixed(2));
        $('#summary-tax').text('RM ' + tax.toFixed(2));
        $('#summary-grand').text('RM ' + total.toFixed(2));
    }
 
    // Quantity change
    $(document).on('change', '.qty-input', function () {
        var $input = $(this);
        var cartId = $input.data('cart-id');
        var qty    = parseInt($input.val(), 10);
        var max    = parseInt($input.attr('max'), 10);
 
        if (isNaN(qty) || qty < 1) { $input.val(1);  qty = 1; }
        if (qty > max)             { $input.val(max); qty = max;
            alert('Only ' + max + ' units available in stock.'); }
 
        $.post('update_qty.php', { cart_id: cartId, quantity: qty }, function (res) {
            if (res.success) {
                refreshTotals();
            } else {
                alert(res.message || 'Could not update quantity.');
                location.reload();
            }
        }, 'json').fail(function () {
            alert('Request failed. Please refresh and try again.');
        });
    });
 
    // Remove item
    $(document).on('click', '.remove-btn', function () {
        if (!confirm('Remove this item from your cart?')) return;
        var cartId = $(this).data('cart-id');
        var $row   = $(this).closest('.cart-row');
 
        $.post('remove.php', { cart_id: cartId }, function (res) {
            if (res.success) {
                $row.fadeOut(300, function () {
                    $(this).remove();
                    if ($('#cart-table tbody .cart-row').length === 0) {
                        location.reload();
                    } else {
                        refreshTotals();
                    }
                });
            } else {
                alert(res.message || 'Could not remove item.');
            }
        }, 'json');
    });
 
    // Clear cart
    $(document).on('click', '#clear-cart-btn', function () {
        if (!confirm('Remove all items from your cart?')) return;
        $.post('clear.php', {}, function (res) {
            if (res.success) location.reload();
        }, 'json');
    });
 
    /* ================================================================
       5. CHECKOUT PAGE  (member/cart/checkout.php)
       ================================================================ */
    $(document).on('input blur', '#ship_phone', function () {
        var msg = validatePhone($.trim($(this).val()));
        if (msg) {
            $('#phone-error').text(msg).show();
            $(this).addClass('input-error');
        } else {
            $('#phone-error').hide();
            $(this).removeClass('input-error');
        }
    });
 
    $(document).on('submit', '#checkout-form', function (e) {
        var name    = $.trim($('#ship_name').val());
        var address = $.trim($('#ship_address').val());
        var phone   = $.trim($('#ship_phone').val());
 
        if (!name)    { alert('Full name is required.');        e.preventDefault(); return; }
        if (!address) { alert('Delivery address is required.'); e.preventDefault(); return; }
 
        var phoneMsg = validatePhone(phone);
        if (phoneMsg) {
            $('#phone-error').text(phoneMsg).show();
            $('#ship_phone').addClass('input-error');
            e.preventDefault();
        }
    });
 
    /* ================================================================
       6. EDIT PROFILE PAGE  (member/profile/edit.php)
       ================================================================ */
    var ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var MAX_FILE_SIZE = 2 * 1024 * 1024;
    var fileInput     = document.getElementById('photo-file');
 
    function applyFile(file) {
        if (!file) return;
        if (ALLOWED_TYPES.indexOf(file.type) === -1) {
            alert('Only JPG, PNG, GIF and WEBP images are allowed.');
            return;
        }
        if (file.size > MAX_FILE_SIZE) {
            alert('File size must not exceed 2MB.');
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            $('#avatar-placeholder').hide();
            $('#avatar-preview').attr('src', ev.target.result).show();
            $('#drop-hint').text('Photo ready — click Save Changes to upload');
        };
        reader.readAsDataURL(file);
    }
 
    if (fileInput) {
        $(fileInput).on('change', function () { applyFile(this.files[0]); });
 
        $('#drop-zone').on('click', function () { fileInput.click(); });
 
        $('#drop-zone').on('dragover dragenter', function (e) {
            e.preventDefault(); e.stopPropagation();
            $(this).addClass('drag-over');
        });
 
        $('#drop-zone').on('dragleave dragend', function (e) {
            e.preventDefault(); e.stopPropagation();
            $(this).removeClass('drag-over');
        });
 
        $('#drop-zone').on('drop', function (e) {
            e.preventDefault(); e.stopPropagation();
            $(this).removeClass('drag-over');
            var file = e.originalEvent.dataTransfer.files[0];
            if (!file) return;
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
            } catch (ex) { /* DataTransfer not supported */ }
            applyFile(file);
        });
    }
 
    // Phone validation on edit profile
    $(document).on('input blur', '#phone', function () {
        var msg = validatePhone($.trim($(this).val()));
        if (msg) {
            $('#phone-error').text(msg).show();
            $(this).addClass('input-error');
        } else {
            $('#phone-error').hide();
            $(this).removeClass('input-error');
        }
    });

    // Full name — allow only letters and spaces (mirrors register.php)
    $(document).on('input', '#full_name', function () {
        this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
    });

    // Phone auto-format on edit profile (mirrors register.php)
    $(document).on('input', '#phone', function () {
        var value = this.value.replace(/\D/g, '');
        if (value.length > 3) {
            value = value.slice(0, 3) + '-' + value.slice(3, 11);
        }
        this.value = value;
    });
 
    // Edit profile form submit guard
    $(document).on('submit', '#edit-form', function (e) {
        var name  = $.trim($('#full_name').val());
        var email   = $.trim($('#email').val());
        var phone   = $.trim($('#phone').val());
        var address = $.trim($('#address').val());

        if (!name) {
            alert('Full name is required.');
            e.preventDefault(); return;
        }
        if (!/^[a-zA-Z\s]+$/.test(name)) {
            alert('Full name must contain only English letters and spaces.');
            e.preventDefault(); return;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert('Please enter a valid email address.');
            e.preventDefault(); return;
        }
        if (!address) {
            alert('Address is required.');
            e.preventDefault(); return;
        }
        if (address.length < 10) {
            alert('Please enter a complete address (at least 10 characters).');
            e.preventDefault(); return;
        }
        var phoneMsg = validatePhone(phone);
        if (phoneMsg) {
            $('#phone-error').text(phoneMsg).show();
            $('#phone').addClass('input-error');
            e.preventDefault();
        }
    });
 
    /* ================================================================
       7. PASSWORD STRENGTH + MATCH  (edit.php & password.php)
       ================================================================ */
    $(document).on('input', '#new_password', function () {
        var pw = $(this).val();
        if (!pw) { $('#pw-strength').text(''); return; }
        var score = 0;
        if (pw.length >= 8)          score++;
        if (/[A-Z]/.test(pw))        score++;
        if (/[0-9]/.test(pw))        score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        var labels = ['', '⚠️ Weak', '🟡 Fair', '🟢 Good', '✅ Strong'];
        var colors = ['', '#dc3545', '#e0a000', '#28a745', '#007bff'];
        $('#pw-strength').text('Strength: ' + labels[score]).css('color', colors[score]);
        $('#confirm_password').trigger('input');
    });
 
    $(document).on('input', '#confirm_password', function () {
        var pw   = $('#new_password').val();
        var conf = $(this).val();
        if (!conf) { $('#pw-match').text(''); return; }
        if (pw === conf) {
            $('#pw-match').text('✅ Passwords match').css('color', '#28a745');
        } else {
            $('#pw-match').text('❌ Passwords do not match').css('color', '#dc3545');
        }
    });
 
    // Password form submit guard (edit.php + password.php)
    $(document).on('submit', '#pw-form', function (e) {
        var pw   = $('#new_password').val();
        var conf = $('#confirm_password').val();
        if (pw.length < 8) {
            alert('New password must be at least 8 characters.');
            e.preventDefault(); return;
        }
        if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(pw)) {
            alert('Password must contain: uppercase, lowercase, number, and special character (@$!%*?&).');
            e.preventDefault(); return;
        }
        if (pw !== conf) {
            alert('Passwords do not match.');
            e.preventDefault();
        }
    });

    /* ================================================================
       8. PAYMENT PAGE  (member/cart/payment.php)
       ================================================================ */
    if (document.getElementById('pay-form')) {
 
        var payCardInput = document.getElementById('card_number');
        var payCardName  = document.getElementById('card_name');
        var payCardExp   = document.getElementById('card_exp');
        var payCardCvc   = document.getElementById('card_cvc');
        var payBtn       = document.getElementById('pay-btn');
 
        /* ── Network detection: Visa & Mastercard only ── */
        function detectNetwork(num) {
            var n = num.replace(/\s/g, '');
            if (/^4/.test(n))      return { icon: '💳', label: 'VISA' };
            if (/^5[1-5]/.test(n)) return { icon: '🟠', label: 'MC' };
            return { icon: '💳', label: '' };
        }
 
        /* ── Live card-visual updates ── */
        payCardInput.addEventListener('input', function () {
            var val = this.value.replace(/\D/g, '').substring(0, 16);
            this.value = val.match(/.{1,4}/g)?.join(' ') || val;
 
            var display = val.padEnd(16, '•').match(/.{1,4}/g).join(' ');
            document.getElementById('cv-number').textContent = display;
 
            var net = detectNetwork(val);
            document.getElementById('cv-network').textContent = net.icon;
 
            clearPayError('number');
        });
 
        payCardName.addEventListener('input', function () {
            document.getElementById('cv-name').textContent = this.value.toUpperCase() || 'YOUR NAME';
            clearPayError('name');
        });
 
        payCardExp.addEventListener('input', function () {
            var val = this.value.replace(/\D/g, '').substring(0, 4);
            if (val.length >= 3) val = val.substring(0, 2) + ' / ' + val.substring(2);
            this.value = val;
            document.getElementById('cv-exp').textContent = val || 'MM/YY';
            clearPayError('exp');
        });
 
        payCardCvc.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').substring(0, 4);
            clearPayError('cvc');
        });
 
        /* ── Test-pill quick-fill ── */
        document.querySelectorAll('.test-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                var num = this.dataset.number;
                var formatted = num.match(/.{1,4}/g).join(' ');
                payCardInput.value = formatted;
                payCardInput.dispatchEvent(new Event('input'));
                if (this.dataset.exp) {
                    var e = this.dataset.exp.replace(/[^0-9]/g, '');
                    payCardExp.value = e.substring(0, 2) + ' / ' + e.substring(2);
                    payCardExp.dispatchEvent(new Event('input'));
                }
                if (this.dataset.cvc) {
                    payCardCvc.value = this.dataset.cvc;
                }
                if (!payCardName.value) {
                    payCardName.value = 'Test User';
                    document.getElementById('cv-name').textContent = 'TEST USER';
                }
            });
        });
 
        /* ── Validation helpers ── */
        function showPayError(field, msg) {
            var inp = document.getElementById('card_' + field);
            var err = document.getElementById('err-' + field);
            if (msg) err.textContent = msg;
            inp.classList.add('is-error');
            err.style.display = 'block';
        }
        function clearPayError(field) {
            var inp = document.getElementById('card_' + field);
            var err = document.getElementById('err-' + field);
            inp.classList.remove('is-error');
            err.style.display = 'none';
        }
 
        function validatePayForm() {
            var ok  = true;
            var num = payCardInput.value.replace(/\s/g, '');
            if (num.length !== 16)           { showPayError('number'); ok = false; }
            if (!payCardName.value.trim())   { showPayError('name');   ok = false; }
            var exp = payCardExp.value.replace(/\s/g, '').replace('/', '');
            if (exp.length !== 4)            { showPayError('exp');    ok = false; }
            if (payCardCvc.value.trim().length < 3) { showPayError('cvc'); ok = false; }
            return ok;
        }
 
        /* ── Reset form after decline ── */
        function resetPayForm() {
            document.getElementById('result-decline').style.display = 'none';
            document.getElementById('pay-form-section').style.display = 'block';
            payBtn.disabled = false;
            document.getElementById('pay-btn-text').textContent =
                'Pay RM ' + (payBtn.dataset.total || '');
        }
 
        document.getElementById('try-again-btn').addEventListener('click', resetPayForm);
 
        /* ── Form submit → AJAX ── */
        document.getElementById('pay-form').addEventListener('submit', function (e) {
            e.preventDefault();
            if (!validatePayForm()) return;
 
            var spinner = document.getElementById('pay-spinner');
            var btnText = document.getElementById('pay-btn-text');
            var total   = payBtn.dataset.total || '';
 
            payBtn.disabled         = true;
            spinner.style.display   = 'block';
            btnText.textContent     = 'Processing…';
 
            var payload = {
                card_number: payCardInput.value.replace(/\s/g, ''),
                card_name:   payCardName.value.trim(),
                card_exp:    payCardExp.value,
                card_cvc:    payCardCvc.value.trim()
            };
 
            fetch('process_payment.php', {
                method:  'POST',
                headers: {
                    'Content-Type':     'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                spinner.style.display = 'none';
                document.getElementById('pay-form-section').style.display = 'none';
 
                if (res.success) {
                    document.getElementById('result-success').style.display = 'block';
                    setTimeout(function () {
                        document.getElementById('redirect-bar').style.width = '100%';
                    }, 50);
                    setTimeout(function () {
                        window.location.href = res.redirect || '../orders/index.php';
                    }, 3200);
                } else {
                    document.getElementById('result-decline').style.display = 'block';
                    document.getElementById('decline-title').textContent = res.error_title || 'Card Declined';
                    document.getElementById('decline-msg').textContent   = res.message    || 'Your card was declined.';
                }
            })
            .catch(function () {
                payBtn.disabled       = false;
                spinner.style.display = 'none';
                btnText.textContent   = 'Pay RM ' + total;
                alert('Network error. Please try again.');
            });
        });
 
    } // end payment page guard


    /* ================================================================
       9. Slider functions  (Index.php)
       ================================================================ */
    var currentSlide = 0;
    var slideInterval;
    var $slides = $('.slide');
    var $dots   = $('.dot');

    function showSlide(index) {
        $slides.removeClass('active');
        $dots.removeClass('active');
        if (index < 0) index = $slides.length - 1;
        if (index >= $slides.length) index = 0;
        $slides.eq(index).addClass('active');
        $dots.eq(index).addClass('active');
        currentSlide = index;
    }

    function nextSlide() { showSlide(currentSlide + 1); }
    function prevSlide()  { showSlide(currentSlide - 1); }

    var $prevBtn = $('#sliderPrev');
    var $nextBtn = $('#sliderNext');
    if ($nextBtn.length) $nextBtn.on('click', nextSlide);
    if ($prevBtn.length) $prevBtn.on('click', prevSlide);

    $dots.on('click', function () { showSlide($(this).data('slide')); });

    if ($slides.length > 0) {
        slideInterval = setInterval(nextSlide, 5000);
        $('.slider-container')
            .on('mouseenter', function () { clearInterval(slideInterval); })
            .on('mouseleave', function () { slideInterval = setInterval(nextSlide, 5000); });
    }

    /* ================================================================
       10. Wishlist star icon (AJAX add/cancel wishlist)
       ================================================================ */
    $(document).off('click', '.wishlist-star').on('click', '.wishlist-star', function (e) {
        e.preventDefault();

        var $star     = $(this);
        var productId = $star.data('product-id');

        $.ajax({
            url:      BASE_URL + 'member/wishlist/ajax_add.php',
            type:     'POST',
            data:     { product_id: productId },
            dataType: 'json',
            success: function (response) {
                if (response.status === 'added') {
                    $star.html('★');
                    alert('Added to wishlist!');
                } else if (response.status === 'removed') {
                    $star.html('☆');
                    alert('Removed from wishlist!');
                } else if (response.status === 'login') {
                    alert('Please login first!');
                    window.location.href = BASE_URL + 'login.php';
                } else {
                    alert('Something went wrong.');
                }
            },
            error: function () {
                alert('AJAX error.');
            }
        });
    });

    /* ================================================================
   Confirm dialog for block/unblock/delete
   ================================================================ */
    $(document).on('click', '.confirm-btn', function(e) {
        e.preventDefault();
        var msg = $(this).data('confirm');
        if (confirm(msg)) {
            window.location.href = $(this).attr('href');
        }
    });

    /* ================================================================
   Update photo (admin side)
   ================================================================ */
    $(document).on('click', '.confirm-delete', function(e) {
        e.preventDefault();
        var msg = $(this).data('confirm') || 'Are you sure?';
        if (confirm(msg)) {
            window.location.href = $(this).attr('href');
        }
    });

});

/* ================================================================
   GLOBAL: Product slider navigation
   Called via onclick="slideProducts(...)" in PHP templates.
   Must remain outside $(function(){}) to be globally accessible.
   ================================================================ */
function slideProducts(direction, btn) {
    var wrapper   = btn.closest('.slider-wrapper');
    var container = wrapper.querySelector('.product-slider-container');
    container.scrollBy({ left: direction * 300, behavior: 'smooth' });
}

/* ================================================================
   PAYMENT PAGE - Toggle payment method
   ================================================================ */
$(document).ready(function() {
    const bankSection = document.getElementById('bank-section');
    const paypalSection = document.getElementById('paypal-section');
    const radioBank = document.querySelector('input[value="bank"]');
    const radioPaypal = document.querySelector('input[value="paypal"]');

    function togglePaymentMethod() {
        if (radioPaypal && radioPaypal.checked) {
            if (bankSection) bankSection.style.display = 'none';
            if (paypalSection) paypalSection.style.display = 'block';
        } else {
            if (bankSection) bankSection.style.display = 'block';
            if (paypalSection) paypalSection.style.display = 'none';
        }
    }

    if (radioBank) radioBank.addEventListener('change', togglePaymentMethod);
    if (radioPaypal) radioPaypal.addEventListener('change', togglePaymentMethod);
    togglePaymentMethod();
});

/* ================================================================
   PAYPAL PAYMENT PAGE - PayPal Buttons
   ================================================================ */
function initPayPalButtons(total) {
    if (typeof paypal === 'undefined') {
        console.error('PayPal SDK failed to load');
        var container = document.getElementById('paypal-button-container');
        if (container) {
            container.innerHTML = '<div class="alert alert-error">PayPal payment is temporarily unavailable. Please try again later or use credit card.</div>';
        }
        return;
    }
    
    paypal.Buttons({
        createOrder: function(data, actions) {
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: total,
                        currency_code: 'MYR'
                    }
                }]
            });
        },
        onApprove: function(data, actions) {
            return fetch('paypal_capture.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    orderID: data.orderID
                })
            }).then(function(response) {
                return response.json();
            }).then(function(orderData) {
                if (orderData.success) {
                    window.location.href = '../../member/cart/order_confirmation.php';
                } else {
                    alert('Payment failed: ' + (orderData.error || 'Unknown error'));
                }
            });
        },
        onError: function(err) {
            console.error('PayPal Error:', err);
            alert('An error occurred. Please try again or use credit card.');
        }
    }).render('#paypal-button-container');
}
/* ================================================================
   TOGGLE PASSWORD VISIBILITY  (login.php, register.php)
   Called via onclick="togglePassword(fieldId)" in HTML templates.
   Must remain outside $(function(){}) to be globally accessible.
   ================================================================ */
function togglePassword(fieldId) {
    var field = document.getElementById(fieldId);
    var icon  = field.nextElementSibling;
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
