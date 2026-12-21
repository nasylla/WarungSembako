<script>
    document.querySelectorAll('[data-async-cart-add]').forEach((form) => {
        const feedback = form.querySelector('[data-cart-feedback]')
            ?? form.closest('.product-card')?.querySelector('[data-cart-feedback]');

        if (!feedback) {
            console.error('Notifikasi penambahan keranjang tidak ditemukan.');
            return;
        }

        const showFeedback = (message, type) => {
            feedback.textContent = message;
            feedback.classList.toggle('is-error', type === 'error');
            feedback.setAttribute('role', type === 'error' ? 'alert' : 'status');
            feedback.hidden = false;
        };

        form.addEventListener('submit', async (event) => {
            const submitter = event.submitter ?? form.querySelector('button[name="next_step"][value="stay"]');

            if (submitter?.name !== 'next_step' || submitter.value !== 'stay') {
                return;
            }

            event.preventDefault();

            const formData = new FormData(form);
            formData.set('next_step', 'stay');
            const wasDisabled = submitter.disabled;
            submitter.disabled = true;
            form.setAttribute('aria-busy', 'true');
            feedback.hidden = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                    credentials: 'same-origin',
                });
                const responseData = await response.json();

                if (!response.ok) {
                    const errors = responseData.errors && typeof responseData.errors === 'object'
                        ? Object.values(responseData.errors).flat()
                        : [];
                    const validationMessage = errors.find((message) => typeof message === 'string');
                    const errorMessage = validationMessage
                        ?? (typeof responseData.message === 'string' ? responseData.message : null)
                        ?? 'Produk belum berhasil ditambahkan. Silakan coba kembali.';

                    showFeedback(errorMessage, 'error');

                    return;
                }

                if (typeof responseData.message !== 'string' || !Number.isInteger(responseData.cart_item_count)) {
                    throw new Error('Respons penambahan produk dari server tidak valid.');
                }

                document.querySelectorAll('.cart-count').forEach((count) => {
                    count.textContent = String(responseData.cart_item_count);
                });
                document.querySelectorAll('.cart-link').forEach((cartLink) => {
                    cartLink.setAttribute('aria-label', `Keranjang, ${responseData.cart_item_count} item`);
                });
                showFeedback(responseData.message, 'success');
            } catch (error) {
                console.error('Gagal menambahkan produk ke keranjang.', error);
                showFeedback('Produk belum berhasil ditambahkan. Periksa koneksi Anda dan coba kembali.', 'error');
            } finally {
                submitter.disabled = wasDisabled;
                form.removeAttribute('aria-busy');
            }
        });
    });
</script>
