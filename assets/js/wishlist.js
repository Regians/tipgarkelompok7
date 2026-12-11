// Toggle wishlist. Tombol: <button data-wishlist data-vehicle-id="1" data-api="../api/wishlist.php" data-login="../auth/login.php">
function wishlistRender(btn, on) {
    const icon = btn.querySelector('.material-symbols-outlined');
    btn.dataset.active = on ? '1' : '0';
    if (icon) icon.style.fontVariationSettings = on ? "'FILL' 1" : "'FILL' 0";
    btn.classList.toggle('text-error', on);
    btn.classList.toggle('text-on-surface-variant', !on);
    const label = btn.querySelector('.wishlist-label');
    if (label) label.textContent = on ? 'Tersimpan di Garasi' : 'Simpan ke Garasi';
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
}

function wishlistToast(msg, isError) {
    let t = document.getElementById('wishlist-toast');
    if (!t) {
        t = document.createElement('div');
        t.id = 'wishlist-toast';
        t.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[100] px-5 py-3 rounded-xl text-white text-sm font-semibold shadow-xl transition-opacity duration-300';
        document.body.appendChild(t);
    }
    t.style.background = isError ? '#ba1a1a' : '#0b1c30';
    t.textContent = msg;
    t.style.opacity = '1';
    clearTimeout(t._h);
    t._h = setTimeout(() => { t.style.opacity = '0'; }, 2200);
}

async function toggleWishlist(btn, ev) {
    if (ev) { ev.preventDefault(); ev.stopPropagation(); }
    if (btn.dataset.loading === '1') return;
    btn.dataset.loading = '1';
    try {
        const body = new URLSearchParams({ vehicle_id: btn.dataset.vehicleId });
        const res = await fetch(btn.dataset.api, { method: 'POST', body });
        if (res.status === 401) { window.location.href = btn.dataset.login; return; }
        const json = await res.json();
        if (json.status === 'success') {
            wishlistRender(btn, json.wishlisted);
            wishlistToast(json.message, false);
            // Di halaman Garasi Saya: hapus kartu saat dihapus dari wishlist
            const card = btn.closest('[data-wishlist-card]');
            if (card && !json.wishlisted) {
                card.remove();
                const left = document.querySelectorAll('[data-wishlist-card]').length;
                const cnt = document.getElementById('wishlist-count');
                if (cnt) cnt.textContent = left + ' Unit';
                if (left === 0) location.reload();
            }
        } else {
            wishlistToast(json.message || 'Terjadi kesalahan.', true);
        }
    } catch (e) {
        wishlistToast('Gagal terhubung ke server.', true);
    } finally {
        btn.dataset.loading = '0';
    }
}
