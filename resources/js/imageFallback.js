const PLACEHOLDER_URL = '/image/icon/logo-placeholder.png';
const RETRY_DELAYS_MS = [600, 1500, 3000];
const MAX_RETRIES = RETRY_DELAYS_MS.length;

const imageStates = new WeakMap();

function isExcludedUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== 'string') return true;
    const trimmed = rawUrl.trim();
    if (!trimmed) return true;
    if (/^(data|blob):/i.test(trimmed)) return true;
    if (trimmed.includes('logo-placeholder.png')) return true;
    if (trimmed.includes('logo_1.png')) return true;
    return false;
}

function isPlaceholderSrc(img) {
    const attr = img.getAttribute('src') || '';
    return attr.includes('logo-placeholder.png');
}

function buildRetryUrl(originalUrl, attempt) {
    try {
        const parsed = new URL(originalUrl, window.location.origin);
        parsed.searchParams.set('_retry', String(attempt));
        if (/^https?:\/\//i.test(originalUrl)) {
            return parsed.toString();
        }
        return `${parsed.pathname}${parsed.search}${parsed.hash}`;
    } catch {
        const sep = originalUrl.includes('?') ? '&' : '?';
        return `${originalUrl}${sep}_retry=${attempt}`;
    }
}

function clearPendingTimer(state) {
    if (state && state.timerId != null) {
        window.clearTimeout(state.timerId);
        state.timerId = null;
    }
}

function getOrCreateState(img) {
    let state = imageStates.get(img);
    if (!state) {
        state = {
            originalSrc: null,
            activeRetrySrc: null,
            retries: 0,
            timerId: null,
            requestId: 0,
        };
        imageStates.set(img, state);
    }
    return state;
}

function markLoaded(img) {
    img.dataset.dtImgState = 'loaded';
    img.classList.remove('dt-img-fallback');
}

function applyFallback(img) {
    img.dataset.dtImgState = 'fallback';
    img.classList.add('dt-img-fallback');
    if (!isPlaceholderSrc(img)) {
        img.src = PLACEHOLDER_URL;
    }
}

function scheduleRetry(img, state) {
    if (state.retries >= MAX_RETRIES) return;
    clearPendingTimer(state);

    const attempt = state.retries + 1;
    const delay = RETRY_DELAYS_MS[state.retries] ?? RETRY_DELAYS_MS[RETRY_DELAYS_MS.length - 1];
    const requestId = ++state.requestId;
    const originalSrc = state.originalSrc;

    state.timerId = window.setTimeout(() => {
        state.timerId = null;
        if (!img.isConnected || state.requestId !== requestId || state.originalSrc !== originalSrc) {
            return;
        }

        state.retries = attempt;
        const retryUrl = buildRetryUrl(originalSrc, attempt);
        const loader = new Image();

        loader.onload = () => {
            if (!img.isConnected || state.requestId !== requestId || state.originalSrc !== originalSrc) {
                return;
            }
            state.activeRetrySrc = retryUrl;
            img.classList.remove('dt-img-fallback');
            img.dataset.dtImgState = 'loaded';
            img.src = retryUrl;
        };

        loader.onerror = () => {
            if (!img.isConnected || state.requestId !== requestId || state.originalSrc !== originalSrc) {
                return;
            }
            scheduleRetry(img, state);
        };

        loader.src = retryUrl;
    }, delay);
}

function handleImgError(img) {
    const rawAttr = img.getAttribute('src') || '';
    if (isExcludedUrl(rawAttr)) return;

    const state = getOrCreateState(img);
    if (state.activeRetrySrc && rawAttr === state.activeRetrySrc) {
        // Retry URL was already preloaded but failed when assigned to the live element.
    } else if (state.originalSrc !== rawAttr) {
        clearPendingTimer(state);
        state.originalSrc = rawAttr;
        state.activeRetrySrc = null;
        state.retries = 0;
        state.requestId += 1;
    }

    applyFallback(img);
    scheduleRetry(img, state);
}

function handleImgLoad(img) {
    if (isPlaceholderSrc(img) && img.classList.contains('dt-img-fallback')) {
        return;
    }

    const rawAttr = img.getAttribute('src') || '';
    if (isExcludedUrl(rawAttr)) {
        return;
    }

    const state = imageStates.get(img);
    if (state) {
        clearPendingTimer(state);
        state.requestId += 1;
        state.retries = 0;
        if (rawAttr !== state.activeRetrySrc) {
            state.originalSrc = rawAttr;
            state.activeRetrySrc = null;
        }
    }

    markLoaded(img);
}

function syncExistingImage(img) {
    const rawAttr = img.getAttribute('src') || '';
    if (isExcludedUrl(rawAttr)) return;

    if (img.complete) {
        if (img.naturalWidth > 0) {
            handleImgLoad(img);
        } else {
            handleImgError(img);
        }
    } else if (!img.dataset.dtImgState) {
        img.dataset.dtImgState = 'loading';
    }
}

export function initImageFallback() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.__dtImageFallbackInitialized) return;
    window.__dtImageFallbackInitialized = true;

    document.addEventListener(
        'load',
        (event) => {
            const target = event.target;
            if (target instanceof HTMLImageElement) {
                handleImgLoad(target);
            }
        },
        true,
    );

    document.addEventListener(
        'error',
        (event) => {
            const target = event.target;
            if (target instanceof HTMLImageElement) {
                handleImgError(target);
            }
        },
        true,
    );

    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === 'attributes' && mutation.target instanceof HTMLImageElement) {
                const img = mutation.target;
                const rawAttr = img.getAttribute('src') || '';
                if (isPlaceholderSrc(img) && img.classList.contains('dt-img-fallback')) {
                    continue;
                }
                const state = imageStates.get(img);
                if (state && rawAttr && rawAttr !== state.activeRetrySrc && rawAttr !== state.originalSrc) {
                    clearPendingTimer(state);
                    state.originalSrc = rawAttr;
                    state.activeRetrySrc = null;
                    state.retries = 0;
                    state.requestId += 1;
                    img.classList.remove('dt-img-fallback');
                    img.dataset.dtImgState = 'loading';
                }
                if (!img.complete) {
                    if (!isExcludedUrl(rawAttr)) {
                        img.dataset.dtImgState = 'loading';
                    }
                } else {
                    syncExistingImage(img);
                }
                continue;
            }

            if (mutation.type === 'childList') {
                for (const node of mutation.addedNodes) {
                    if (node instanceof HTMLImageElement) {
                        syncExistingImage(node);
                    } else if (node instanceof Element) {
                        node.querySelectorAll('img').forEach(syncExistingImage);
                    }
                }
            }
        }
    });

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['src'],
    });

    document.querySelectorAll('img').forEach(syncExistingImage);
}
