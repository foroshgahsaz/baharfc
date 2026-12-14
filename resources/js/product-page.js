const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

const COMPARE_KEY = 'baharfc_compare_ids';
const COMPARE_MAX = 4;

const optionAliases = {
    color: ['color', 'رنگ'],
    storage: ['storage', 'حافظه', 'حافظه داخلی'],
    size: ['size', 'سایز'],
    volume: ['volume', 'حجم'],
};

const readCompare = () => {
    try {
        const raw = localStorage.getItem(COMPARE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? parsed.map(String) : [];
    } catch {
        return [];
    }
};

const writeCompare = (ids) => {
    localStorage.setItem(COMPARE_KEY, JSON.stringify(ids.slice(0, COMPARE_MAX)));
};

const parseVariants = (root) => {
    const raw = root.getAttribute('data-product-variants');
    if (! raw) {
        return [];
    }

    try {
        const parsed = JSON.parse(raw);

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};

const normalizeOptionValue = (value) => String(value ?? '').trim();

const optionMatches = (options, key, value) => {
    const keys = optionAliases[key] || [key];
    const target = normalizeOptionValue(value);

    return keys.some(
        (candidate) => normalizeOptionValue(options?.[candidate] ?? '') === target,
    );
};

const selectionEntries = (selected) =>
    Object.entries(selected).filter(([, value]) => value !== undefined && value !== null && value !== '');

const createVariantMatcher = (requiredKeys) => (variant, selected) => {
    if (requiredKeys.length === 0) {
        return false;
    }

    if (! requiredKeys.every((key) => selected[key] != null && selected[key] !== '')) {
        return false;
    }

    return requiredKeys.every((key) => optionMatches(variant.options, key, selected[key]));
};

const findVariant = (variants, selected, variantMatchesSelection) =>
    variants.find((variant) => variantMatchesSelection(variant, selected)) ?? null;

const matchVariantId = (variants, selected, variantMatchesSelection) => {
    const match = findVariant(variants, selected, variantMatchesSelection);

    return match?.id ?? null;
};

const variantMatchesPartial = (variant, partialSelected) => {
    const entries = selectionEntries(partialSelected);

    if (entries.length === 0) {
        return false;
    }

    return entries.every(([entryKey, entryValue]) => optionMatches(variant.options, entryKey, entryValue));
};

const isSecondaryValueAvailable = (variants, selected, key, value, primaryKeys) => {
    const trial = { [key]: value };

    primaryKeys.forEach((primaryKey) => {
        if (selected[primaryKey] != null && selected[primaryKey] !== '') {
            trial[primaryKey] = selected[primaryKey];
        }
    });

    return variants.some((variant) => variantMatchesPartial(variant, trial));
};

const readOptionFromVariant = (variant, key) => {
    const aliases = optionAliases[key] || [key];
    for (const alias of aliases) {
        if (variant.options?.[alias] != null && variant.options[alias] !== '') {
            return String(variant.options[alias]);
        }
    }

    return null;
};

const rememberDefaultGalleryImage = (root) => {
    const mainImg = $('[data-product-main-img]', root);
    if (! mainImg?.src || root.dataset.defaultGalleryMain) {
        return;
    }

    root.dataset.defaultGalleryMain = mainImg.src;
};

const applyVariantGalleryImage = (variants, variantId, root) => {
    rememberDefaultGalleryImage(root);
    const mainImg = $('[data-product-main-img]', root);
    if (! mainImg) {
        return;
    }

    if (variantId == null) {
        if (root.dataset.defaultGalleryMain) {
            mainImg.src = root.dataset.defaultGalleryMain;
        }

        return;
    }

    const variant = variants.find((item) => Number(item.id) === Number(variantId));
    const url = variant?.image_url;
    mainImg.src = url || root.dataset.defaultGalleryMain || mainImg.src;
};

const dispatchVariant = (variantId, root, variants = []) => {
    if (root) {
        if (variantId != null) {
            root.dataset.selectedVariantId = String(variantId);
            root.removeAttribute('data-variant-unavailable');
            applyVariantGalleryImage(variants, variantId, root);
        } else {
            delete root.dataset.selectedVariantId;
            root.setAttribute('data-variant-unavailable', '1');
            applyVariantGalleryImage(variants, null, root);
        }
    }

    if (typeof Livewire === 'undefined') {
        return;
    }

    Livewire.dispatch('product-variant-selected', { variantId: variantId ?? null });
};

const syncSelectedVariantFromPage = (root) => {
    if (root?.hasAttribute('data-variant-unavailable')) {
        if (typeof Livewire !== 'undefined') {
            Livewire.dispatch('product-variant-selected', { variantId: null });
        }

        return;
    }

    const id = root?.dataset.selectedVariantId;
    if (! id || typeof Livewire === 'undefined') {
        return;
    }

    Livewire.dispatch('product-variant-selected', { variantId: Number(id) });
};

const syncProductStickyTop = () => {
    const header = document.querySelector('.lebasino-page .site-header');
    const top = header ? Math.ceil(header.getBoundingClientRect().height) : 0;
    document.documentElement.style.setProperty('--fs-product-sticky-top', `${top}px`);
};

const collectGalleryUrls = (root) => {
    const fromThumbs = $$('[data-product-thumb]', root)
        .map((thumb) => thumb.getAttribute('data-product-thumb'))
        .filter((url) => typeof url === 'string' && url !== '');

    if (fromThumbs.length > 0) {
        return [...new Set(fromThumbs)];
    }

    const mainSrc = $('[data-product-main-img]', root)?.src;

    return mainSrc ? [mainSrc] : [];
};

const syncGalleryThumbByUrl = (root, url) => {
    const mainImg = $('[data-product-main-img]', root);
    if (mainImg && url) {
        mainImg.src = url;
    }

    $$('[data-product-thumb]', root).forEach((thumb) => {
        const thumbUrl = thumb.getAttribute('data-product-thumb');
        const isActive = thumbUrl === url;
        thumb.toggleAttribute('data-active', isActive);
        thumb.setAttribute('aria-current', isActive ? 'true' : 'false');
    });
};

const initGallery = (root) => {
    const mainImg = $('[data-product-main-img]', root);
    const zoomBtn = $('[data-product-zoom]', root);

    $$('[data-product-thumb]', root).forEach((thumb) => {
        thumb.addEventListener('click', () => {
            const url = thumb.getAttribute('data-product-thumb');
            if (! url || ! mainImg) {
                return;
            }

            syncGalleryThumbByUrl(root, url);
        });
    });

    const openZoom = () => {
        const galleryUrls = collectGalleryUrls(root);
        const startUrl = mainImg?.src;

        if (! startUrl || galleryUrls.length === 0) {
            return;
        }

        let index = galleryUrls.indexOf(startUrl);
        if (index < 0) {
            index = 0;
        }

        const overlay = document.createElement('div');
        overlay.className = 'fs-product-zoom-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'گالری بزرگنمایی محصول');

        const hasMany = galleryUrls.length > 1;

        overlay.innerHTML = `
            <button type="button" class="fs-product-zoom-close" aria-label="بستن">×</button>
            ${hasMany ? '<button type="button" class="fs-product-zoom-nav fs-product-zoom-prev" aria-label="تصویر قبلی">‹</button>' : ''}
            <div class="fs-product-zoom-stage">
                <img src="" alt="${mainImg?.alt || ''}" data-product-zoom-img />
            </div>
            ${hasMany ? '<button type="button" class="fs-product-zoom-nav fs-product-zoom-next" aria-label="تصویر بعدی">›</button>' : ''}
            ${hasMany ? '<p class="fs-product-zoom-counter" data-product-zoom-counter></p>' : ''}
        `;

        const zoomImg = $('[data-product-zoom-img]', overlay);
        const counter = $('[data-product-zoom-counter]', overlay);
        const prevBtn = $('.fs-product-zoom-prev', overlay);
        const nextBtn = $('.fs-product-zoom-next', overlay);

        const showAt = (nextIndex) => {
            index = (nextIndex + galleryUrls.length) % galleryUrls.length;
            const url = galleryUrls[index];

            if (zoomImg) {
                zoomImg.src = url;
            }

            if (counter) {
                counter.textContent = `${index + 1} / ${galleryUrls.length}`;
            }

            syncGalleryThumbByUrl(root, url);
        };

        const close = () => {
            document.removeEventListener('keydown', onKeydown);
            overlay.remove();
        };

        const onKeydown = (event) => {
            if (event.key === 'Escape') {
                close();

                return;
            }

            if (! hasMany) {
                return;
            }

            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                event.preventDefault();
                showAt(index + 1);
            }

            if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                event.preventDefault();
                showAt(index - 1);
            }
        };

        prevBtn?.addEventListener('click', (event) => {
            event.stopPropagation();
            showAt(index - 1);
        });

        nextBtn?.addEventListener('click', (event) => {
            event.stopPropagation();
            showAt(index + 1);
        });

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay || event.target.closest('.fs-product-zoom-close')) {
                close();
            }
        });

        document.addEventListener('keydown', onKeydown);
        document.body.appendChild(overlay);
        showAt(index);
        overlay.querySelector('.fs-product-zoom-close')?.focus();
    };

    zoomBtn?.addEventListener('click', openZoom);
    mainImg?.addEventListener('click', openZoom);
};

const initVariantOptions = (root) => {
    if (! root.hasAttribute('data-variant-options')) {
        return;
    }

    const variants = parseVariants(root);
    const selected = {};

    const optionKeysOnPage = [
        ...new Set(
            [
                ...$$('[data-swatch][data-option-key]', root).map((el) => el.getAttribute('data-option-key')),
                ...$$('.fs-product-option[data-option-key]', root).map((el) => el.getAttribute('data-option-key')),
            ].filter(Boolean),
        ),
    ];

    const variantMatchesSelection = createVariantMatcher(optionKeysOnPage);

    const primaryOptionKeys = [
        ...new Set(
            $$('[data-swatch][data-option-key]', root)
                .map((element) => element.getAttribute('data-option-key'))
                .filter(Boolean),
        ),
    ];

    const syncActiveUi = () => {
        $$('[data-swatch][data-option-key]', root).forEach((element) => {
            const key = element.getAttribute('data-option-key');
            const value = element.getAttribute('data-option-value');
            const active = key && value != null && selected[key] === value;
            element.toggleAttribute('data-active', active);
            if (active) {
                const label = $('[data-color-label]', root);
                if (label) {
                    label.textContent = element.getAttribute('data-name') || value;
                }
            }
        });

        $$('[data-options]', root).forEach((container) => {
            $$('.fs-product-option', container).forEach((element) => {
                const key = element.getAttribute('data-option-key');
                const value = element.getAttribute('data-option-value');
                element.toggleAttribute('data-active', Boolean(key && value != null && selected[key] === value));
            });
        });
    };

    const updateAvailability = () => {
        $$('[data-swatch][data-option-key]', root).forEach((element) => {
            element.removeAttribute('data-unavailable');
            element.setAttribute('aria-disabled', 'false');
        });

        $$('.fs-product-option[data-option-key]', root).forEach((element) => {
            const key = element.getAttribute('data-option-key');
            const value = element.getAttribute('data-option-value');
            if (! key || value == null) {
                return;
            }

            const available = isSecondaryValueAvailable(variants, selected, key, value, primaryOptionKeys);
            const isActive = element.hasAttribute('data-active');
            element.toggleAttribute('data-unavailable', ! available && ! isActive);
            element.disabled = ! available && ! isActive;
        });
    };

    const reconcileAfterChange = (changedKey) => {
        updateAvailability();
        const otherKeys = optionKeysOnPage.filter((key) => key && key !== changedKey);

        otherKeys.forEach((key) => {
            const current = selected[key];
            if (current && ! isSecondaryValueAvailable(variants, selected, key, current, primaryOptionKeys)) {
                const fallback = $$(`.fs-product-option[data-option-key="${key}"]`, root).find((element) => {
                    const optionValue = element.getAttribute('data-option-value');

                    return (
                        optionValue != null
                        && isSecondaryValueAvailable(variants, selected, key, optionValue, primaryOptionKeys)
                    );
                });
                if (fallback) {
                    selected[key] = fallback.getAttribute('data-option-value');
                } else {
                    delete selected[key];
                }
            }
        });

        syncActiveUi();
        updateAvailability();
    };

    const apply = () => {
        dispatchVariant(matchVariantId(variants, selected, variantMatchesSelection), root, variants);
    };

    const register = (element) => {
        element.addEventListener('click', () => {
            const isColorSwatch = element.hasAttribute('data-swatch');
            if (! isColorSwatch && (element.hasAttribute('data-unavailable') || element.disabled)) {
                return;
            }

            const key = element.getAttribute('data-option-key');
            const value = element.getAttribute('data-option-value');
            if (! key || value == null) {
                return;
            }

            selected[key] = value;
            syncActiveUi();
            updateAvailability();
            reconcileAfterChange(key);
            apply();
        });
    };

    $$('[data-swatch][data-option-key]', root).forEach(register);
    $$('.fs-product-option[data-option-key]', root).forEach(register);

    const bootstrap =
        variants.find((variant) =>
            optionKeysOnPage.every((key) => readOptionFromVariant(variant, key) !== null),
        ) ?? null;

    if (bootstrap) {
        optionKeysOnPage.forEach((key) => {
            const value = readOptionFromVariant(bootstrap, key);
            if (value !== null) {
                selected[key] = value;
            }
        });
    } else {
        $$('[data-swatch][data-active][data-option-key]', root).forEach((element) => {
            const key = element.getAttribute('data-option-key');
            const value = element.getAttribute('data-option-value');
            if (key && value != null) {
                selected[key] = value;
            }
        });
        $$('.fs-product-option[data-active][data-option-key]', root).forEach((element) => {
            const key = element.getAttribute('data-option-key');
            const value = element.getAttribute('data-option-value');
            if (key && value != null) {
                selected[key] = value;
            }
        });
    }

    syncActiveUi();
    updateAvailability();
    apply();
};

const initCompare = (root) => {
    const button = $('[data-product-compare]', root);
    if (! button) {
        return;
    }

    const id = String(button.getAttribute('data-product-compare') || '');
    const sync = () => {
        const active = readCompare().includes(id);
        button.toggleAttribute('data-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    };

    sync();

    button.addEventListener('click', () => {
        let ids = readCompare();
        if (ids.includes(id)) {
            ids = ids.filter((item) => item !== id);
        } else {
            ids = [...ids, id];
            if (ids.length > COMPARE_MAX) {
                ids = ids.slice(-COMPARE_MAX);
            }
        }
        writeCompare(ids);
        sync();
    });
};

const initTabNav = (root) => {
    const nav = $('[data-product-tabnav]', root);
    if (! nav) {
        return;
    }

    const tabs = $$('.fs-product-tab', nav);
    const sections = tabs
        .map((tab) => {
            const href = tab.getAttribute('href');
            if (! href?.startsWith('#')) {
                return null;
            }

            return $(href, document);
        })
        .filter(Boolean);

    const setActive = (id) => {
        tabs.forEach((tab) => {
            const match = tab.getAttribute('href') === `#${id}`;
            tab.toggleAttribute('data-active', match);
        });
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', (event) => {
            event.preventDefault();
            const href = tab.getAttribute('href');
            const target = href ? $(href, document) : null;
            const offset = nav.offsetHeight + 72;
            if (! target) {
                return;
            }

            const top = target.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
        });
    });

    if (sections.length === 0) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];

            if (visible?.target?.id) {
                setActive(visible.target.id);
            }
        },
        { rootMargin: '-120px 0px -55% 0px', threshold: [0, 0.12, 0.35] },
    );

    sections.forEach((section) => observer.observe(section));
};

const initMobileBar = (root) => {
    const buyAnchor = $('.fs-product-buybox-actions button[type="button"]', root);

    $('[href="#product-intro"].fs-product-mobile-buy', root)?.addEventListener('click', (event) => {
        event.preventDefault();
        $('.fs-product-buyaside', root)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        window.setTimeout(() => buyAnchor?.focus(), 400);
    });
};

const initProductPage = () => {
    const page = $('.lebasino-page .fs-product-page');
    if (! page || page._productPageInit) {
        return;
    }

    page._productPageInit = true;
    syncProductStickyTop();
    initGallery(page);
    initVariantOptions(page);
    syncSelectedVariantFromPage(page);
    initCompare(page);
    initTabNav(page);
    initMobileBar(page);
};

document.addEventListener('DOMContentLoaded', initProductPage);
document.addEventListener('livewire:navigated', initProductPage);
document.addEventListener('livewire:init', () => {
    const page = $('.lebasino-page .fs-product-page');
    if (page) {
        syncSelectedVariantFromPage(page);
    }
});
window.addEventListener('resize', syncProductStickyTop, { passive: true });