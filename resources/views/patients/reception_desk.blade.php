@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <style>
        :root {
            --rd-primary: #033775;
            --rd-accent: #006ded;
            --rd-surface: #ffffff;
            --rd-muted: #5a5a72;
            --rd-border: #d9dbe7;
            --rd-shell-offset: 0px;
        }

        html:has(.reception-desk) #layout-navbar,
        html:has(.reception-desk) .layout-navbar {
            display: none !important;
        }

        html:has(.reception-desk).layout-navbar-fixed .layout-wrapper:not(.layout-horizontal) .layout-page,
        html:has(.reception-desk).layout-navbar-fixed .layout-wrapper .layout-page {
            padding-top: 0 !important;
        }

        html:has(.reception-desk),
        body:has(.reception-desk) {
            overflow: hidden !important;
            height: 100% !important;
            max-width: 100vw !important;
        }

        .layout-wrapper:has(.reception-desk),
        .layout-container:has(.reception-desk),
        .layout-page:has(.reception-desk),
        .content-wrapper:has(.reception-desk) {
            overflow: hidden !important;
            max-width: 100% !important;
        }

        .content-wrapper > .container-xxl:has(.reception-desk) {
            max-width: 100% !important;
            width: 100% !important;
            height: 100vh !important;
            max-height: 100vh !important;
            padding: 0 !important;
            margin: 0 !important;
            overflow: hidden !important;
            display: flex;
            flex-direction: column;
        }

        .reception-desk {
            width: 100%;
            max-width: 100%;
            margin: 0;
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .reception-tabs {
            display: flex;
            width: 100%;
            gap: 0;
            flex: 0 0 auto;
            flex-wrap: nowrap;
            padding: 0;
            background: var(--rd-primary);
            border: 0;
            border-bottom: 1px solid #022a55;
            border-radius: 0;
            overflow: hidden;
        }

        .reception-tabs__actions {
            display: flex;
            align-items: stretch;
            flex: 0 0 auto;
            margin-left: auto;
            border-left: 1px solid rgba(255, 255, 255, 0.18);
        }

        .reception-tab.is-end {
            margin-left: auto;
            flex: 0 1 auto;
            min-width: 10.5rem;
            padding-left: 1rem;
            padding-right: 1rem;
            border-left: 1px solid rgba(255, 255, 255, 0.22);
            border-right: 0;
        }

        .reception-tab.is-end + .reception-tabs__actions {
            margin-left: 0;
        }

        .reception-tab.is-danger,
        .reception-tab.is-danger:hover {
            background: #c62828 !important;
        }

        .reception-tab.is-danger.is-active {
            background: #b71c1c !important;
            box-shadow: inset 0 -3px 0 rgba(255, 255, 255, 0.45);
        }

        .reception-tab.is-danger.is-ready::after {
            box-shadow: 0 0 0 2px rgba(183, 28, 28, 0.45);
        }

        .reception-tabs__actions .btn {
            border: 0;
            border-radius: 0;
            color: #fff !important;
            background: transparent;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            white-space: nowrap;
        }

        .reception-tabs__actions .btn:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff !important;
        }

        .reception-tab {
            appearance: none;
            border: 0;
            border-right: 1px solid rgba(255, 255, 255, 0.18);
            background: var(--rd-primary);
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.92rem;
            line-height: 1.2;
            padding: 0.8rem 0.65rem;
            border-radius: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex: 1 1 0;
            min-width: 0;
            white-space: nowrap;
            text-shadow: 0 1px 1px rgba(0, 0, 0, 0.35);
            transition: background 0.2s ease;
            position: relative;
        }

        .reception-tab:last-of-type {
            border-right: 0;
        }

        .reception-tab i,
        .reception-tab .reception-tab__label,
        .reception-tab:hover,
        .reception-tab:hover i,
        .reception-tab:hover .reception-tab__label,
        .reception-tab:focus,
        .reception-tab:focus i,
        .reception-tab:focus .reception-tab__label,
        .reception-tab:active,
        .reception-tab:active i,
        .reception-tab:active .reception-tab__label,
        .reception-tab.is-active,
        .reception-tab.is-active i,
        .reception-tab.is-active .reception-tab__label {
            color: #ffffff !important;
        }

        .reception-tab i {
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .reception-tab .reception-tab__label {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .reception-tab:hover {
            background: #024a8f;
        }

        .reception-tab.is-active {
            background: var(--rd-accent);
            box-shadow: inset 0 -3px 0 rgba(255, 255, 255, 0.35);
        }

        .reception-tab.is-ready::after {
            content: '';
            position: absolute;
            top: 8px;
            right: 8px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #2ecc71;
            box-shadow: 0 0 0 2px rgba(3, 55, 117, 0.35);
        }

        .reception-tab.is-loading::after {
            content: '';
            position: absolute;
            top: 8px;
            right: 8px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #f1c40f;
            animation: rd-pulse 1s infinite ease-in-out;
        }

        @keyframes rd-pulse {
            0%, 100% { opacity: 0.35; transform: scale(0.85); }
            50% { opacity: 1; transform: scale(1); }
        }

        .reception-panels {
            width: 100%;
            max-width: 100%;
            border: 0;
            border-radius: 0;
            background: var(--rd-surface);
            overflow: hidden;
            position: relative;
            flex: 1 1 auto;
            min-height: 0;
        }

        .reception-panel {
            display: block;
            width: 100%;
            height: 100%;
            min-height: 0;
            position: absolute;
            inset: 0;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .reception-panel.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            z-index: 1;
        }

        .reception-panel iframe {
            width: 100%;
            height: 100%;
            border: 0;
            background: #f5f5f9;
            display: block;
            overflow: auto;
        }

        .reception-loading {
            position: absolute;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.88);
            z-index: 3;
            font-weight: 700;
            color: var(--rd-primary);
        }

        .reception-loading.is-visible {
            display: flex;
        }

        .reception-loading__spinner {
            width: 28px;
            height: 28px;
            border: 3px solid #d9dbe7;
            border-top-color: var(--rd-primary);
            border-radius: 50%;
            animation: rd-spin 0.7s linear infinite;
        }

        @keyframes rd-spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 992px) {
            .reception-tabs {
                flex-wrap: wrap;
            }

            .reception-tab {
                flex: 1 1 50%;
                border-bottom: 1px solid rgba(255, 255, 255, 0.18);
            }

            .reception-tab.is-end {
                margin-left: 0;
                flex: 1 1 50%;
                border-left: 0;
            }

            .reception-tabs__actions {
                flex: 1 1 100%;
                justify-content: flex-end;
                margin-left: 0;
                border-left: 0;
                border-top: 1px solid rgba(255, 255, 255, 0.18);
            }
        }

        @media (max-width: 576px) {
            .reception-tab {
                flex: 1 1 100%;
                justify-content: flex-start;
                padding-left: 1rem;
            }

            .reception-tab.is-end {
                flex: 1 1 100%;
            }
        }
    </style>
@endpush

@section('content')
    <div class="reception-desk" id="reception-desk"
         data-storage-key="hospital_reception_desk_active_tab_v1">
        <div class="reception-tabs" role="tablist" aria-label="Reception Desk modules">
            @foreach ($tabs as $index => $tab)
                <button type="button"
                        class="reception-tab {{ $index === 0 ? 'is-active' : '' }}{{ !empty($tab['align']) && $tab['align'] === 'end' ? ' is-end' : '' }}{{ !empty($tab['variant']) ? ' is-' . $tab['variant'] : '' }}"
                        role="tab"
                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                        data-tab="{{ $tab['id'] }}"
                        data-src="{{ $tab['url'] }}">
                    <i class="bx {{ $tab['icon'] }}"></i>
                    <span class="reception-tab__label">{{ $tab['label'] }}</span>
                </button>
            @endforeach
            <div class="reception-tabs__actions">
                <button type="button" class="btn" id="reception-refresh-tab" title="Reload current tab only">
                    <i class="bx bx-refresh"></i> Refresh
                </button>
                <a href="{{ route('pos.appointments') }}" class="btn" title="Open Appointment (full page)">
                    <i class="bx bx-arrow-back"></i> Back
                </a>
            </div>
        </div>

        <div class="reception-panels">
            <div class="reception-loading" id="reception-loading" aria-live="polite">
                <div class="reception-loading__spinner"></div>
                <div>Loading module…</div>
            </div>

            @foreach ($tabs as $index => $tab)
                <div class="reception-panel {{ $index === 0 ? 'is-active' : '' }}"
                     data-panel="{{ $tab['id'] }}"
                     data-src="{{ $tab['url'] }}"
                     role="tabpanel">
                    <iframe
                        title="{{ $tab['label'] }}"
                        data-src="{{ $tab['url'] }}"
                        @if ($index === 0)
                            src="{{ $tab['url'] }}"
                        @else
                            loading="lazy"
                        @endif
                        referrerpolicy="same-origin"
                        allowfullscreen
                    ></iframe>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var root = document.getElementById('reception-desk');
            if (!root) return;

            function fitShellHeight() {
                try {
                    var container = root.closest('.container-xxl') || root.parentElement;
                    var top = container.getBoundingClientRect().top;
                    var available = Math.max(360, window.innerHeight - top);
                    document.documentElement.style.setProperty('--rd-shell-offset', (window.innerHeight - available) + 'px');
                    if (container) {
                        container.style.height = available + 'px';
                        container.style.maxHeight = available + 'px';
                    }
                } catch (e) {}
            }

            fitShellHeight();
            window.addEventListener('resize', fitShellHeight);

            var tabs = Array.prototype.slice.call(document.querySelectorAll('.reception-tab'));
            var panels = Array.prototype.slice.call(document.querySelectorAll('.reception-panel'));
            var loading = document.getElementById('reception-loading');
            var refreshBtn = document.getElementById('reception-refresh-tab');
            var storageKey = root.getAttribute('data-storage-key') || 'hospital_reception_desk_active_tab';

            var state = {};
            var activeTabId = null;
            var prefetchStarted = false;
            var bound = {};

            tabs.forEach(function (tab) {
                state[tab.getAttribute('data-tab')] = 'idle';
            });

            function panelById(tabId) {
                return panels.find(function (p) {
                    return p.getAttribute('data-panel') === tabId;
                });
            }

            function tabById(tabId) {
                return tabs.find(function (t) {
                    return t.getAttribute('data-tab') === tabId;
                });
            }

            function iframeById(tabId) {
                var panel = panelById(tabId);
                return panel ? panel.querySelector('iframe') : null;
            }

            function showLoading(on) {
                if (!loading) return;
                loading.classList.toggle('is-visible', !!on);
            }

            function syncTabBadge(tabId) {
                var tab = tabById(tabId);
                if (!tab) return;
                tab.classList.toggle('is-loading', state[tabId] === 'loading');
                tab.classList.toggle('is-ready', state[tabId] === 'ready');
            }

            function setState(tabId, next) {
                state[tabId] = next;
                syncTabBadge(tabId);
                if (activeTabId === tabId) {
                    showLoading(next === 'loading');
                }
            }

            function markReady(tabId) {
                setState(tabId, 'ready');
                bound[tabId] = false;
                maybeStartPrefetch();
            }

            function attachLoadHandlers(tabId, iframe) {
                if (bound[tabId]) return;
                bound[tabId] = true;

                var onDone = function () {
                    iframe.removeEventListener('load', onDone);
                    iframe.removeEventListener('error', onError);
                    markReady(tabId);
                };
                var onError = function () {
                    iframe.removeEventListener('load', onDone);
                    iframe.removeEventListener('error', onError);
                    setState(tabId, 'error');
                    bound[tabId] = false;
                };

                iframe.addEventListener('load', onDone);
                iframe.addEventListener('error', onError);

                try {
                    if (iframe.getAttribute('src') && iframe.contentWindow && iframe.contentDocument
                        && iframe.contentDocument.readyState === 'complete') {
                        setTimeout(function () {
                            if (state[tabId] === 'loading') {
                                onDone();
                            }
                        }, 50);
                    }
                } catch (e) {}
            }

            function loadIframe(tabId, forceReload) {
                var iframe = iframeById(tabId);
                if (!iframe) return;

                var src = iframe.getAttribute('data-src') || (panelById(tabId) && panelById(tabId).getAttribute('data-src'));
                if (!src) return;

                if (!forceReload && state[tabId] === 'ready' && iframe.getAttribute('src')) {
                    showLoading(false);
                    return;
                }

                if (!forceReload && state[tabId] === 'loading' && iframe.getAttribute('src')) {
                    attachLoadHandlers(tabId, iframe);
                    return;
                }

                setState(tabId, 'loading');
                bound[tabId] = false;
                attachLoadHandlers(tabId, iframe);

                if (forceReload) {
                    var sep = src.indexOf('?') >= 0 ? '&' : '?';
                    iframe.setAttribute('src', src + sep + '_rd=' + Date.now());
                    return;
                }

                if (!iframe.getAttribute('src')) {
                    iframe.setAttribute('src', src);
                }
            }

            function activateTab(tabId, opts) {
                opts = opts || {};
                if (!tabId || !panelById(tabId)) return;

                activeTabId = tabId;

                try {
                    sessionStorage.setItem(storageKey, tabId);
                } catch (e) {}

                tabs.forEach(function (tab) {
                    var active = tab.getAttribute('data-tab') === tabId;
                    tab.classList.toggle('is-active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                panels.forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.getAttribute('data-panel') === tabId);
                });

                loadIframe(tabId, !!opts.forceReload);
            }

            function idle(fn, delay) {
                delay = delay || 800;
                if (window.requestIdleCallback) {
                    window.requestIdleCallback(function () { fn(); }, { timeout: delay + 1500 });
                } else {
                    setTimeout(fn, delay);
                }
            }

            function maybeStartPrefetch() {
                if (prefetchStarted) return;

                var firstReady = Object.keys(state).some(function (id) {
                    return state[id] === 'ready';
                });
                if (!firstReady) return;

                prefetchStarted = true;
                var queue = tabs
                    .map(function (t) { return t.getAttribute('data-tab'); })
                    .filter(function (id) { return state[id] === 'idle'; });

                function next() {
                    if (!queue.length) return;
                    var id = queue.shift();
                    idle(function () {
                        if (state[id] === 'idle') {
                            loadIframe(id, false);
                        }
                        setTimeout(next, 1200);
                    }, 600);
                }

                next();
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    activateTab(tab.getAttribute('data-tab'), { forceReload: true });
                });
            });

            if (refreshBtn) {
                refreshBtn.addEventListener('click', function () {
                    if (!activeTabId) return;
                    activateTab(activeTabId, { forceReload: true });
                });
            }

            var initial = tabs[0] ? tabs[0].getAttribute('data-tab') : null;
            try {
                var saved = sessionStorage.getItem(storageKey);
                if (saved && panelById(saved)) {
                    initial = saved;
                }
            } catch (e) {}

            activateTab(initial || (tabs[0] && tabs[0].getAttribute('data-tab')));
        })();
    </script>
@endpush
