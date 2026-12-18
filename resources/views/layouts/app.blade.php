<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SPP Al Ulum Terpadu Yayasan Amanah Karamah</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

        <script>
            (function () {
                try {
                    if (localStorage.getItem('spp-sidebar-collapsed') === '1') {
                        document.documentElement.classList.add('sidebar-collapsed');
                    }
                } catch (e) {}
            })();
        </script>

        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">


        <!-- Style -->
        <link rel="stylesheet" href="{{asset('css/style.css')}}">

        @stack('addon-styles')

        @vite(['resources/js/app.js'])
    </head>
    <body>
        <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

        <div class="app-shell">
            @include('includes.sidebar')

            <div class="app-main">
                @include('includes.nav')

                {{ $slot }}
            </div>
        </div>


        @include('sweetalert::alert')



        <script src="{{ asset('js/jquery-3.5.1.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>

        @stack('addon-scripts')

        <script>
            (function () {
                const SIDEBAR_STORAGE_KEY = 'spp-sidebar-collapsed';
                const html = document.documentElement;
                const body = document.body;
                const sidebar = document.getElementById('app-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                const desktopToggle = document.getElementById('sidebar-toggle');
                const openButton = document.getElementById('sidebar-open');
                const closeButton = document.getElementById('sidebar-close');
                if (!sidebar) {
                    return;
                }

                const desktopQuery = window.matchMedia('(min-width: 1200px)');

                function syncDesktopToggle() {
                    if (!desktopToggle) {
                        return;
                    }
                    const collapsed = html.classList.contains('sidebar-collapsed');
                    const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
                    desktopToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                    desktopToggle.setAttribute('aria-label', label);
                    desktopToggle.setAttribute('title', label);
                }

                syncDesktopToggle();

                const sidebarScroll = sidebar.querySelector('.sidebar-scroll');
                const sidebarItems = sidebar.querySelectorAll('.sidebar-item');
                const SIDEBAR_TOOLTIP_SUPPRESSED = 'sidebar-tooltip-suppressed';

                function positionSidebarTooltip(item) {
                    if (!html.classList.contains('sidebar-collapsed') || !desktopQuery.matches) {
                        return;
                    }
                    const label = item.querySelector(':scope > span');
                    if (!label) {
                        return;
                    }
                    const rect = item.getBoundingClientRect();
                    label.style.top = (rect.top + rect.height / 2) + 'px';
                    label.style.left = (rect.right + 12) + 'px';
                    const scrollRect = sidebarScroll
                        ? sidebarScroll.getBoundingClientRect()
                        : { top: 0, bottom: window.innerHeight };
                    const viewportTop = Math.max(0, scrollRect.top);
                    const viewportBottom = Math.min(window.innerHeight, scrollRect.bottom);
                    item.classList.toggle(
                        SIDEBAR_TOOLTIP_SUPPRESSED,
                        rect.bottom <= viewportTop || rect.top >= viewportBottom
                    );
                }

                function repositionSidebarTooltips() {
                    if (!html.classList.contains('sidebar-collapsed') || !desktopQuery.matches) {
                        sidebarItems.forEach(function (item) {
                            item.classList.remove(SIDEBAR_TOOLTIP_SUPPRESSED);
                        });
                        return;
                    }
                    sidebarItems.forEach(function (item) {
                        if (item.matches(':hover') || item.matches(':focus-visible')) {
                            positionSidebarTooltip(item);
                        } else {
                            item.classList.remove(SIDEBAR_TOOLTIP_SUPPRESSED);
                        }
                    });
                }

                sidebarItems.forEach(function (item) {
                    item.addEventListener('pointerenter', function (event) {
                        if (event.pointerType === 'touch') {
                            return;
                        }
                        positionSidebarTooltip(item);
                    });
                    item.addEventListener('focusin', function () {
                        positionSidebarTooltip(item);
                    });
                });

                if (sidebarScroll) {
                    sidebarScroll.addEventListener('scroll', repositionSidebarTooltips, { passive: true });
                }
                window.addEventListener('scroll', repositionSidebarTooltips, { passive: true });
                window.addEventListener('resize', repositionSidebarTooltips);

                if (desktopToggle) {
                    desktopToggle.addEventListener('click', function () {
                        const collapsed = html.classList.toggle('sidebar-collapsed');
                        try {
                            localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
                        } catch (e) {}
                        syncDesktopToggle();
                        repositionSidebarTooltips();
                    });
                }

                let lastFocused = null;

                function openDrawer() {
                    if (desktopQuery.matches) {
                        return;
                    }
                    lastFocused = document.activeElement;
                    body.classList.add('sidebar-drawer-open');
                    if (openButton) {
                        openButton.setAttribute('aria-expanded', 'true');
                    }
                    if (closeButton) {
                        closeButton.focus();
                    }
                }

                function closeDrawer(returnFocus) {
                    if (!body.classList.contains('sidebar-drawer-open')) {
                        return;
                    }
                    body.classList.remove('sidebar-drawer-open');
                    if (openButton) {
                        openButton.setAttribute('aria-expanded', 'false');
                    }
                    if (returnFocus !== false && lastFocused && typeof lastFocused.focus === 'function') {
                        lastFocused.focus();
                    }
                }

                if (openButton) {
                    openButton.addEventListener('click', openDrawer);
                }
                if (closeButton) {
                    closeButton.addEventListener('click', function () {
                        closeDrawer();
                    });
                }
                if (backdrop) {
                    backdrop.addEventListener('click', function () {
                        closeDrawer();
                    });
                }
                sidebar.addEventListener('click', function (event) {
                    if (event.target.closest('a[href]')) {
                        closeDrawer(false);
                    }
                });

                document.querySelectorAll('.sidebar-group-toggle').forEach(function (toggle) {
                    toggle.addEventListener('click', function () {
                        const group = toggle.closest('.sidebar-group');
                        if (!group) {
                            return;
                        }
                        const isOpen = group.classList.toggle('is-open');
                        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        closeDrawer();
                    }
                    if (event.key !== 'Tab' || !body.classList.contains('sidebar-drawer-open')) {
                        return;
                    }
                    const focusable = Array.from(sidebar.querySelectorAll(
                        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                    )).filter(function (element) {
                        return element.getClientRects().length > 0 && window.getComputedStyle(element).visibility !== 'hidden';
                    });
                    if (!focusable.length) {
                        return;
                    }
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                });

                desktopQuery.addEventListener('change', function (event) {
                    if (event.matches) {
                        closeDrawer(false);
                    }
                    repositionSidebarTooltips();
                });
            })();
        </script>
    </body>
</html>
