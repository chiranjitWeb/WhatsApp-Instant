/**
 * For after place order redirect other page  use this script
 */

/*jQuery(document).ready(function ($) {
    const interval = setInterval(() => {
        const placeOrderBtn = document.querySelector(
            ".wc-block-components-checkout-place-order-button"
        );

        if (placeOrderBtn && !document.getElementById("wcwi-whatsapp-button")) {
            placeOrderBtn.style.display = "none";

            let whatsappBtn = document.createElement("button");
            whatsappBtn.id = "wcwi-whatsapp-button";
            whatsappBtn.className =
                "wc-block-components-button wp-element-button contained";
            whatsappBtn.style.backgroundColor = WCWI.button_color;
            whatsappBtn.innerHTML =
                '<span class="wc-block-components-button__text"><div aria-hidden="false" class="wc-block-components-checkout-place-order-button__text">'
                + WCWI.button_label +
                '</div></span>';

            placeOrderBtn.parentNode.insertBefore(whatsappBtn, placeOrderBtn.nextSibling);

            whatsappBtn.addEventListener("click", function () {
                whatsappBtn.disabled = true;
                whatsappBtn.textContent = WCWI.creating;
            
                $.post(WCWI.ajax_url, {
                    action: "wcwi_create_order",
                    nonce: WCWI.nonce
                })
                .done(function (response) {
                    if (response.success && response.data.wa_url) {
                        window.open(response.data.wa_url, "_blank");
            
                        // Check if cart is empty
                        $.get('/?wc-ajax=get_refreshed_fragments', function(fragments) {
                            let cartQty = 0;
                            try {
                                cartQty = parseInt($(fragments.fragments['div.widget_shopping_cart_content']).find('.quantity').text()) || 0;
                            } catch(e) {}
                            
                            if(cartQty === 0) {
                                // Redirect to product page or homepage instead of cart
                                window.location.href = '/shop'; // change to your shop URL
                            }
                        });
                    } else {
                        alert(response.data.message || "Error creating order");
                    }
                })
                .always(function () {
                    whatsappBtn.disabled = false;
                    whatsappBtn.textContent = WCWI.button_label;
                });
            });
            

            clearInterval(interval);
        }
    }, 500);
});*/
jQuery(document).ready(function ($) {

    const interval = setInterval(() => {

        const placeOrderBtn = document.querySelector('.wc-block-components-checkout-place-order-button');
        const wcwiBtnExists = document.getElementById('wcwi-whatsapp-button');

        if (!placeOrderBtn) return; // wait until the button is rendered

        // Always inject WhatsApp button if not already present
        if (!wcwiBtnExists) {
            const whatsappBtn = document.createElement('button');
            whatsappBtn.id = 'wcwi-whatsapp-button';
            whatsappBtn.className = 'wc-block-components-button wp-element-button contained';
            whatsappBtn.style.backgroundColor = WCWI.button_color;
            whatsappBtn.innerHTML =
                '<span class="wc-block-components-button__text"><div aria-hidden="false" class="wc-block-components-checkout-place-order-button__text">'
                + WCWI.button_label +
                '</div></span>';

            placeOrderBtn.parentNode.insertBefore(whatsappBtn, placeOrderBtn.nextSibling);

            whatsappBtn.addEventListener('click', function () {
                whatsappBtn.disabled = true;
                whatsappBtn.textContent = WCWI.creating;

                $.post(WCWI.ajax_url, {
                    action: 'wcwi_create_order',
                    nonce: WCWI.nonce,
                    from_wcwi: 'yes'
                })
                .done(function (response) {
                    if (response.success && response.data.wa_url) {
                        window.open(response.data.wa_url, '_blank');
                    } else {
                        if (response.data.message === 'Your cart is empty.') {
                            alert(response.data.message);
                            window.location.href = '/product'; // Change to your shop/product page
                        } else {
                            alert(response.data.message || 'Error creating order');
                        }
                    }
                })
                .always(function () {
                    whatsappBtn.disabled = false;
                    whatsappBtn.textContent = WCWI.button_label;
                });
            });
        }

        // Only hide/disable default Place Order if admin wants
        if (WCWI.hide_place_order) {
            placeOrderBtn.style.display = 'none';
            const newBtn = placeOrderBtn.cloneNode(true);
            placeOrderBtn.parentNode.replaceChild(newBtn, placeOrderBtn);

            newBtn.addEventListener('click', function (e) {
                e.preventDefault();
                alert('Please use the WhatsApp button to place your order!');
            });
        }

        // Stop the interval if WhatsApp button is present
        if (document.getElementById('wcwi-whatsapp-button')) clearInterval(interval);

    }, 300);

});














