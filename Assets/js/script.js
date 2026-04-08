$(function () {
 
    /* ================================================================
       1. SHARED UTILITY — phone validation
       ================================================================ */
    function validatePhone(val) {
        if (!val) return null;
        if (val.indexOf('-') === -1)
            return 'Phone number must include a hyphen (e.g. 012-3456789).';
        var afterHyphen = val.split('-')[1].replace(/\D/g, '');
        if (afterHyphen.length < 7 || afterHyphen.length > 8)
            return 'Phone must have 7 or 8 digits after the hyphen.';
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
 
    // Edit profile form submit guard
    $(document).on('submit', '#edit-form', function (e) {
        var name  = $.trim($('#full_name').val());
        var email = $.trim($('#email').val());
        var phone = $.trim($('#phone').val());
 
        if (!name) {
            alert('Full name is required.');
            e.preventDefault(); return;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert('Please enter a valid email address.');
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
        if (pw.length >= 6)          score++;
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
        if (pw.length < 6) {
            alert('New password must be at least 6 characters.');
            e.preventDefault(); return;
        }
        if (pw !== conf) {
            alert('Passwords do not match.');
            e.preventDefault();
        }
    });
 
});
    /* ================================================================
       8. Slider functions  (Index.php)
       ================================================================ */
// Slider functionality for homepage // 
$(document).ready(function() {
    let currentSlide = 0;
    let slideInterval;
    const slides = $('.slide');
    const dots = $('.dot');
    const prevBtn = $('#sliderPrev');
    const nextBtn = $('#sliderNext');

    function showSlide(index) {
        slides.removeClass('active');
        dots.removeClass('active');
        
        if (index < 0) index = slides.length - 1;
        if (index >= slides.length) index = 0;
        
        slides.eq(index).addClass('active');
        dots.eq(index).addClass('active');
        currentSlide = index;
    }

    function nextSlide() { showSlide(currentSlide + 1); }
    function prevSlide() { showSlide(currentSlide - 1); }

    if (nextBtn.length) nextBtn.on('click', nextSlide);
    if (prevBtn.length) prevBtn.on('click', prevSlide);
    
    dots.on('click', function() {
        showSlide($(this).data('slide'));
    });

    // Auto-advance slides every 5 seconds
    if (slides.length > 0) {
        slideInterval = setInterval(nextSlide, 5000);
        
        // Pause on hover
        $('.slider-container').on('mouseenter', function() {
            clearInterval(slideInterval);
        }).on('mouseleave', function() {
            slideInterval = setInterval(nextSlide, 5000);
        });
    }
});
// Product slider navigation
function slideProducts(direction, btn) {
    const wrapper = btn.closest('.slider-wrapper');
    const container = wrapper.querySelector('.product-slider-container');
    const scrollAmount = 300;
    
    if (direction === -1) {
        container.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
    } else {
        container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
    }
}