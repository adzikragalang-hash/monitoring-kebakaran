<style>
    #fastPageNavigationLoading {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: grid;
        place-items: center;
        pointer-events: none;
        opacity: 0;
        transition: opacity 100ms ease;
    }

    #fastPageNavigationLoading.is-visible {
        opacity: 1;
    }

    #fastPageNavigationLoading span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 92px;
        height: 92px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: transparent;
    }

    .fast-loading-fire {
        width: 58px;
        height: 72px;
        overflow: visible;
        transform-origin: 50% 90%;
        animation: fast-loading-flicker 620ms ease-in-out infinite alternate,
                   fast-loading-bounce 1.08s cubic-bezier(.36, 0, .66, 1) infinite;
        filter: drop-shadow(0 7px 12px rgba(234, 88, 12, .58))
                drop-shadow(0 0 18px rgba(251, 146, 60, .72));
    }

    .fast-loading-fire-glow {
        transform-origin: 12px 19px;
        animation: fast-loading-glow 620ms ease-in-out infinite alternate,
                   fast-loading-glow-pulse 1.08s ease-in-out infinite;
    }

    @keyframes fast-loading-flicker {
        0% { transform: scaleX(.96) scaleY(.92) rotate(-5deg) skewX(-2deg); }
        38% { transform: scaleX(1.06) scaleY(1.08) rotate(4deg) skewX(2deg); }
        72% { transform: scaleX(.98) scaleY(1.14) rotate(-2deg) skewX(-1deg); }
        100% { transform: scaleX(1.04) scaleY(.96) rotate(5deg) skewX(1deg); }
    }

    @keyframes fast-loading-bounce {
        0%, 100% { translate: 0 3px; }
        50% { translate: 0 -7px; }
    }

    @keyframes fast-loading-glow {
        from { opacity: .38; transform: scale(.72); }
        to { opacity: 1; transform: scale(1.18); }
    }

    @keyframes fast-loading-glow-pulse {
        0%, 100% { filter: blur(1px); }
        50% { filter: blur(4px); }
    }

    @media (prefers-reduced-motion: reduce) {
        .fast-loading-fire,
        .fast-loading-fire-glow { animation: none; }
    }
</style>

<div id="fastPageNavigationLoading" aria-hidden="true">
    <span>
        <svg class="fast-loading-fire" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true">
            <defs>
                <radialGradient id="fastLoadingFireGlow">
                    <stop offset="0" stop-color="#fb923c" stop-opacity=".62"/>
                    <stop offset="1" stop-color="#fb923c" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="fastLoadingFireFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fef08a"/>
                    <stop offset=".42" stop-color="#fb923c"/>
                    <stop offset=".75" stop-color="#f97316"/>
                    <stop offset="1" stop-color="#dc2626"/>
                </linearGradient>
            </defs>
            <circle cx="12" cy="19" r="11" fill="url(#fastLoadingFireGlow)" class="fast-loading-fire-glow"/>
            <path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="url(#fastLoadingFireFill)" stroke="#fff7ed" stroke-width="1"/>
            <path d="M12.3 25a3.4 3.4 0 0 1-3.1-3.4c0-1.5.9-2.7 2.3-4.2.1 1.4 1 2.1 1.9 2.8.8.7 1.3 1.3 1.3 2.3a2.5 2.5 0 0 1-2.4 2.5Z" fill="#fff7c2"/>
        </svg>
    </span>
</div>

<script>
    (() => {
        const navigationCache = new Map();
        const loading = document.getElementById('fastPageNavigationLoading');
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const showLoading = () => loading?.classList.add('is-visible');
        const hideLoading = () => loading?.classList.remove('is-visible');

        const getNavigationLinks = () => Array.from(document.querySelectorAll('.nav a')).filter(link => {
            const url = new URL(link.href, window.location.href);
            return url.origin === window.location.origin
                && (url.pathname === '/' || url.pathname.endsWith('/dashboard'));
        });

        const prefetchPage = async (url) => {
            const key = url.toString();
            if (navigationCache.has(key)) return navigationCache.get(key);

            const request = fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                cache: 'default',
            }).then(async response => {
                if (!response.ok) throw new Error(`Pemuatan halaman gagal (HTTP ${response.status}).`);
                return response.text();
            }).catch(error => {
                navigationCache.delete(key);
                throw error;
            });

            navigationCache.set(key, request);
            return request;
        };

        const replaceDocument = (html, url) => {
            window.history.pushState({}, '', url);
            document.open();
            document.write(html);
            document.close();
        };

        const navigateFast = async (event, link) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
                || event.shiftKey || event.altKey) return;

            event.preventDefault();
            showLoading();

            const url = new URL(link.href, window.location.href);
            try {
                const html = await prefetchPage(url);
                if (document.startViewTransition && !prefersReducedMotion) {
                    document.startViewTransition(() => replaceDocument(html, url));
                } else {
                    replaceDocument(html, url);
                }
            } catch (error) {
                console.error(error);
                window.location.assign(url);
            } finally {
                hideLoading();
            }
        };

        getNavigationLinks().forEach(link => {
            link.addEventListener('pointerenter', () => {
                const url = new URL(link.href, window.location.href);
                void prefetchPage(url);
            }, { once: true });
            link.addEventListener('click', event => void navigateFast(event, link));
        });

        window.requestIdleCallback
            ? window.requestIdleCallback(() => {
                getNavigationLinks().forEach(link => void prefetchPage(new URL(link.href, window.location.href)));
            }, { timeout: 2500 })
            : window.setTimeout(() => {
                getNavigationLinks().forEach(link => void prefetchPage(new URL(link.href, window.location.href)));
            }, 800);

        window.addEventListener('pageshow', hideLoading);
        window.addEventListener('popstate', () => {
            window.location.assign(window.location.href);
        });
    })();
</script>
