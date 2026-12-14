<script>
    /**
     * Frontend Cart Storage Adapter (localStorage).
     * Isolated into a single file so every method can later be swapped to fetch('/api/cart...') calls.
     */
    window.FarmBridgeCartStorage = (function () {
        const STORAGE_KEY = @js('farmbridge_buyer_cart_' . ($currentUser?->id ?? 'guest'));

        function safeParse(raw) {
            try {
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        }

        function loadCart() {
            try {
                return safeParse(window.localStorage.getItem(STORAGE_KEY));
            } catch (e) {
                return [];
            }
        }

        function saveCart(items) {
            try {
                window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
            } catch (e) {
                // Ignore storage quota or private-mode errors
            }
            return items;
        }

        function normalizeItem(product, qty, existingChecked) {
            const maxStock = Math.max(0, Number(product.available_quantity || 0));
            const clampedQty = Math.min(Math.max(1, Number(qty || 1)), Math.max(1, maxStock));
            return {
                id: Number(product.id),
                title: String(product.title || 'Product'),
                price: Number(product.price_per_unit || 0),
                unit: String(product.unit || 'kg'),
                grade: product.grade ? String(product.grade) : '',
                stock: maxStock,
                image_url: product.image_url ? String(product.image_url) : '',
                commodity_name: product.commodity_name ? String(product.commodity_name) : '',
                seller_id: Number(product.seller_id || 0),
                seller_name: String(product.seller_name || 'Partner Farmer'),
                seller_city: product.seller_city ? String(product.seller_city) : '',
                qty: clampedQty,
                checked: typeof existingChecked === 'boolean' ? existingChecked : true
            };
        }

        function syncWithCatalog(productsMap) {
            const items = loadCart();
            let changed = false;
            const synced = items.map((item) => {
                const live = productsMap && productsMap[item.id];
                if (!live) return item;
                const liveStock = Math.max(0, Number(live.available_quantity || 0));
                const nextQty = liveStock > 0 ? Math.min(Math.max(1, Number(item.qty || 1)), liveStock) : Number(item.qty || 1);
                if (
                    item.stock !== liveStock ||
                    item.price !== Number(live.price_per_unit || 0) ||
                    item.qty !== nextQty ||
                    item.title !== live.title
                ) {
                    changed = true;
                }
                return normalizeItem(live, nextQty, Boolean(item.checked));
            });
            if (changed) saveCart(synced);
            return synced;
        }

        function addItem(product, addQty) {
            const items = loadCart();
            const maxStock = Math.max(0, Number(product.available_quantity || 0));
            if (maxStock <= 0) {
                return { items, status: 'out_of_stock', added: 0 };
            }

            const idx = items.findIndex((it) => Number(it.id) === Number(product.id));
            const inc = Math.max(1, Number(addQty || 1));

            if (idx >= 0) {
                const currentQty = Number(items[idx].qty || 1);
                const nextQty = Math.min(maxStock, currentQty + inc);
                const capped = currentQty >= maxStock;
                items[idx] = normalizeItem(product, nextQty, true);
                saveCart(items);
                return { items, status: capped ? 'max_reached' : 'updated', qty: nextQty };
            }

            const item = normalizeItem(product, Math.min(maxStock, inc), true);
            items.push(item);
            saveCart(items);
            return { items, status: 'added', qty: item.qty };
        }

        function updateQuantity(productId, nextQty, fallbackMaxStock) {
            const items = loadCart();
            const idx = items.findIndex((it) => Number(it.id) === Number(productId));
            if (idx < 0) return items;

            const maxStock = Math.max(1, Number(fallbackMaxStock ?? items[idx].stock ?? 1));
            const parsed = Math.floor(Number(nextQty || 1));
            items[idx].qty = Math.min(maxStock, Math.max(1, Number.isFinite(parsed) ? parsed : 1));
            items[idx].stock = Math.max(0, Number(fallbackMaxStock ?? items[idx].stock ?? 0));
            return saveCart(items);
        }

        function removeItem(productId) {
            const items = loadCart().filter((it) => Number(it.id) !== Number(productId));
            return saveCart(items);
        }

        function removeItems(productIds) {
            const ids = new Set((productIds || []).map((id) => Number(id)));
            if (ids.size === 0) return loadCart();
            const items = loadCart().filter((it) => !ids.has(Number(it.id)));
            return saveCart(items);
        }

        function toggleItem(productId, checked) {
            const items = loadCart().map((it) =>
                Number(it.id) === Number(productId) ? { ...it, checked: Boolean(checked) } : it
            );
            return saveCart(items);
        }

        function toggleSeller(sellerId, checked) {
            const items = loadCart().map((it) =>
                Number(it.seller_id) === Number(sellerId) ? { ...it, checked: Boolean(checked) } : it
            );
            return saveCart(items);
        }

        function toggleAll(checked) {
            const items = loadCart().map((it) => ({ ...it, checked: Boolean(checked) }));
            return saveCart(items);
        }

        return {
            loadCart,
            saveCart,
            syncWithCatalog,
            addItem,
            updateQuantity,
            removeItem,
            removeItems,
            toggleItem,
            toggleSeller,
            toggleAll
        };
    })();
</script>
