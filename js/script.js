document.addEventListener('DOMContentLoaded', function () {

    /* HELPER: TOAST NOTIFICATIONS */
    function showToast(message) {
        var container = document.getElementById('toastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'toast-item';
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(function () {
            toast.remove();
        }, 3000);
    }

    /* 1. MOBILE MENU TOGGLES */
    var navToggle = document.getElementById('navToggle');
    var navLinks  = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function () {
            var isOpen = navLinks.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    var adminNavToggle = document.getElementById('adminNavToggle');
    var adminSidebar   = document.getElementById('adminSidebar');
    if (adminNavToggle && adminSidebar) {
        adminNavToggle.addEventListener('click', function () {
            adminSidebar.classList.toggle('open');
        });
    }

    /* 2. FORM VALIDATIONS */
    var registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            var name     = registerForm.name.value.trim();
            var email    = registerForm.email.value.trim();
            var password = registerForm.password.value;
            var confirm  = registerForm.confirm_password.value;
            var messages = [];

            if (name.length < 2) messages.push('Please enter your full name.');
            if (!isValidEmail(email)) messages.push('Please enter a valid email address.');
            if (password.length < 6) messages.push('Password must be at least 6 characters long.');
            if (password !== confirm) messages.push('Passwords do not match.');

            if (messages.length > 0) {
                event.preventDefault();
                alert(messages.join('\n'));
            }
        });
    }

    var loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            var email    = loginForm.email.value.trim();
            var password = loginForm.password.value;
            if (!isValidEmail(email) || password === '') {
                event.preventDefault();
                alert('Please enter a valid email and password.');
            }
        });
    }

    var contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function (event) {
            var name    = contactForm.name.value.trim();
            var email   = contactForm.email.value.trim();
            var message = contactForm.message.value.trim();
            if (name === '' || !isValidEmail(email) || message === '') {
                event.preventDefault();
                alert('Please fill in all fields with a valid email.');
            }
        });
    }

    var checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function (event) {
            var phone   = checkoutForm.phone.value.trim();
            var address = checkoutForm.address.value.trim();
            if (phone === '' || address === '') {
                event.preventDefault();
                alert('Please enter your phone number and delivery address.');
            }
        });
    }

    /* 3. QUANTITY STEPPERS & STOCK CLAMPING */
    function updateDetailSubtotal() {
        var qtyInput = document.getElementById('quantity');
        var unitEl   = document.getElementById('unitPrice');
        var subEl    = document.getElementById('detailSubtotal');
        if (!qtyInput || !unitEl || !subEl) return;
        var unitPrice = parseFloat(unitEl.getAttribute('data-unit-price') || '0');
        var qty       = parseInt(qtyInput.value, 10) || 1;
        subEl.textContent = '$' + (unitPrice * qty).toFixed(2);
    }

    function clampQuantityInput(input) {
        var max = parseInt(input.getAttribute('data-max-stock') || input.getAttribute('max') || '999', 10);
        var min = parseInt(input.getAttribute('min') || '1', 10);
        var val = parseInt(input.value, 10);

        if (isNaN(val) || val < min) {
            input.value = min;
        } else if (max > 0 && val > max) {
            input.value = max;
            showToast('Only ' + max + ' item(s) available in stock.');
        }
        updateDetailSubtotal();
    }

    document.querySelectorAll('input[data-max-stock]').forEach(function (input) {
        input.addEventListener('change', function () {
            clampQuantityInput(input);
        });
        input.addEventListener('input', updateDetailSubtotal);
    });

    document.querySelectorAll('.qty-step-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var stepper = btn.closest('.qty-stepper');
            if (!stepper) return;
            var input = stepper.querySelector('input[type="number"]');
            if (!input) return;
            var step = parseInt(btn.getAttribute('data-step'), 10) || 0;
            var current = parseInt(input.value, 10) || 1;
            input.value = current + step;
            clampQuantityInput(input);
        });
    });

    /* 4. PRODUCT DETAILS: VIEW MODES & TABS */
    var stage = document.getElementById('detailImageStage');
    var thumbBtns = document.querySelectorAll('.thumb-btn');
    if (stage && thumbBtns.length > 0) {
        thumbBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                thumbBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                stage.classList.remove('view-closeup', 'view-studio');
                var mode = btn.getAttribute('data-view-mode');
                if (mode === 'closeup') stage.classList.add('view-closeup');
                if (mode === 'studio') stage.classList.add('view-studio');
            });
        });
    }

    var tabBtns = document.querySelectorAll('.tab-btn');
    var tabPanels = document.querySelectorAll('.tab-panel');
    function activateTab(tabKey) {
        tabBtns.forEach(function (b) {
            var match = b.getAttribute('data-tab') === tabKey;
            b.classList.toggle('active', match);
            b.setAttribute('aria-selected', match ? 'true' : 'false');
        });
        tabPanels.forEach(function (p) {
            p.classList.toggle('active', p.id === 'tab-' + tabKey);
        });
    }
    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-tab'));
        });
    });
    document.querySelectorAll('[data-open-tab]').forEach(function (link) {
        link.addEventListener('click', function () {
            activateTab(link.getAttribute('data-open-tab'));
        });
    });

    /* 5. QUICK VIEW MODAL */
    var qvModal = document.getElementById('quickViewModal');
    var qvClose = document.getElementById('qvClose');

    function closeQuickView() {
        if (!qvModal) return;
        qvModal.classList.remove('open');
        qvModal.setAttribute('aria-hidden', 'true');
    }

    if (qvModal) {
        document.querySelectorAll('.quick-view-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var raw = btn.getAttribute('data-product');
                if (!raw) return;
                var data = JSON.parse(raw);

                document.getElementById('qvImage').src = data.image;
                document.getElementById('qvImage').alt = data.name;
                document.getElementById('qvCategory').textContent = data.category;
                document.getElementById('qvTitle').textContent = data.name;
                document.getElementById('qvSku').textContent = 'SKU: ' + data.sku;
                document.getElementById('qvStars').textContent = '★ ' + Number(data.rating).toFixed(1) + ' (' + data.reviews + ' reviews)';
                document.getElementById('qvPrice').textContent = data.price;
                document.getElementById('qvDesc').textContent = data.description;
                document.getElementById('qvProductId').value = data.id;
                document.getElementById('qvDetailsLink').href = data.url;

                var stockEl = document.getElementById('qvStock');
                var qtyEl   = document.getElementById('qvQty');
                var addBtn  = document.getElementById('qvAddBtn');

                if (data.stock > 0) {
                    stockEl.className = 'stock in-stock';
                    stockEl.textContent = 'In Stock (' + data.stock + ' available)';
                    qtyEl.value = 1;
                    qtyEl.max = data.stock;
                    qtyEl.setAttribute('data-max-stock', data.stock);
                    qtyEl.disabled = false;
                    addBtn.disabled = false;
                    addBtn.textContent = 'Add to Cart';
                } else {
                    stockEl.className = 'stock out-stock';
                    stockEl.textContent = 'Currently Out of Stock';
                    qtyEl.value = 1;
                    qtyEl.disabled = true;
                    addBtn.disabled = true;
                    addBtn.textContent = 'Out of Stock';
                }

                qvModal.classList.add('open');
                qvModal.setAttribute('aria-hidden', 'false');
            });
        });

        if (qvClose) qvClose.addEventListener('click', closeQuickView);
        qvModal.addEventListener('click', function (e) {
            if (e.target === qvModal) closeQuickView();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && qvModal.classList.contains('open')) closeQuickView();
        });
    }

    /* 6. WISHLIST (user-scoped) & SHARE LINK */
    var currentUserId = parseInt(window.SHOPEASY_USER_ID || 0, 10);
    var WISHLIST_KEY = currentUserId > 0
        ? 'shopeasy_wishlist_user_' + currentUserId
        : 'shopeasy_wishlist_guest';

    // Remove legacy shared key so old global favorites never leak across accounts
    try {
        localStorage.removeItem('shopeasy_wishlist');
    } catch (err) {}

    // For logged-in users, always sync local state with the user's DB favorites
    if (currentUserId > 0 && Array.isArray(window.SHOPEASY_WISHLIST)) {
        try {
            localStorage.setItem(WISHLIST_KEY, JSON.stringify(window.SHOPEASY_WISHLIST.map(String)));
        } catch (err) {}
    }

    // Clear wishlist state when clicking Logout
    document.querySelectorAll('a[href="logout.php"]').forEach(function (link) {
        link.addEventListener('click', function () {
            try {
                localStorage.removeItem('shopeasy_wishlist');
                localStorage.removeItem('shopeasy_wishlist_guest');
                if (currentUserId > 0) {
                    localStorage.removeItem('shopeasy_wishlist_user_' + currentUserId);
                }
            } catch (err) {}
        });
    });

    function getWishlist() {
        if (currentUserId > 0 && Array.isArray(window.SHOPEASY_WISHLIST)) {
            return window.SHOPEASY_WISHLIST.map(String);
        }
        try {
            return JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]').map(String);
        } catch (err) {
            return [];
        }
    }
    function syncWishlistUI() {
        var list = getWishlist();
        document.querySelectorAll('.wishlist-btn').forEach(function (btn) {
            var id = String(btn.getAttribute('data-wishlist-id'));
            var saved = list.indexOf(id) !== -1;
            btn.classList.toggle('saved', saved);
            var label = btn.querySelector('.wishlist-label');
            if (label) label.textContent = saved ? 'Saved' : 'Save';
        });
    }
    syncWishlistUI();

    document.querySelectorAll('.wishlist-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = String(btn.getAttribute('data-wishlist-id'));
            var list = getWishlist();
            var idx = list.indexOf(id);
            if (idx === -1) {
                list.push(id);
                showToast('Saved to your wishlist!');
                if (currentUserId > 0) {
                    fetch('recommendation-tracker.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ product_id: parseInt(id, 10), interaction_type: 'favorite' })
                    }).catch(function () {});
                }
            } else {
                list.splice(idx, 1);
                showToast('Removed from wishlist.');
                if (currentUserId > 0) {
                    fetch('recommendation-tracker.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ product_id: parseInt(id, 10), interaction_type: 'unfavorite' })
                    }).catch(function () {});
                }
            }
            if (currentUserId > 0) {
                window.SHOPEASY_WISHLIST = list;
            }
            try {
                localStorage.setItem(WISHLIST_KEY, JSON.stringify(list));
            } catch (err) {}
            syncWishlistUI();
        });
    });

    var shareBtn = document.getElementById('shareProductBtn');
    if (shareBtn) {
        shareBtn.addEventListener('click', function () {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(window.location.href).then(function () {
                    showToast('Product link copied to clipboard!');
                });
            } else {
                showToast('Share URL: ' + window.location.href);
            }
        });
    }

    /* 7. CUSTOMER REVIEWS (localStorage) */
    var reviewsLayout = document.querySelector('[data-review-product]');
    var reviewForm    = document.getElementById('productReviewForm');
    var reviewsList   = document.getElementById('reviewsList');

    if (reviewsLayout && reviewsList) {
        var prodId = reviewsLayout.getAttribute('data-review-product');
        var REV_KEY = 'shopeasy_reviews_' + prodId;

        function appendReviewCard(r) {
            var card = document.createElement('article');
            card.className = 'review-card';
            var starsText = '';
            for (var i = 1; i <= 5; i++) {
                starsText += i <= r.rating ? '★' : '☆';
            }
            var head = document.createElement('div');
            head.className = 'review-head';
            var author = document.createElement('strong');
            author.textContent = r.name;
            var badge = document.createElement('span');
            badge.className = 'verified-pill';
            badge.textContent = 'Customer Review';
            head.appendChild(author);
            head.appendChild(badge);

            var stars = document.createElement('div');
            stars.className = 'review-stars';
            stars.style.color = '#f59e0b';
            stars.textContent = starsText;

            var body = document.createElement('p');
            body.textContent = r.text;

            card.appendChild(head);
            card.appendChild(stars);
            card.appendChild(body);
            reviewsList.insertBefore(card, reviewsList.firstChild);
        }

        try {
            var savedReviews = JSON.parse(localStorage.getItem(REV_KEY) || '[]');
            savedReviews.forEach(appendReviewCard);
        } catch (err) {  }

        if (reviewForm) {
            reviewForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var name   = document.getElementById('revName').value.trim();
                var rating = parseInt(document.getElementById('revRating').value, 10) || 5;
                var text   = document.getElementById('revText').value.trim();
                if (!name || !text) return;

                var item = { name: name, rating: rating, text: text };
                var list = [];
                try {
                    list = JSON.parse(localStorage.getItem(REV_KEY) || '[]');
                } catch (err) { list = []; }
                list.push(item);
                localStorage.setItem(REV_KEY, JSON.stringify(list));

                appendReviewCard(item);
                reviewForm.reset();
                showToast('Thank you! Your review has been posted.');
                fetch('recommendation-tracker.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ product_id: parseInt(prodId, 10), interaction_type: 'review' })
                }).catch(function () {});
            });
        }
    }

    /* 8. NEWSLETTER SUBSCRIPTION */
    var newsletterForm = document.getElementById('newsletterForm');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var emailInput = document.getElementById('newsletterEmail');
            if (!emailInput || !isValidEmail(emailInput.value.trim())) {
                showToast('Please enter a valid email address.');
                return;
            }
            emailInput.value = '';
            showToast('Subscribed! Watch your inbox for store deals.');
        });
    }

});

function isValidEmail(email) {
    var pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return pattern.test(email);
}
