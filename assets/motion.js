/* ==========================================================================
   TOKO EMAS SINGGALANG JAYA - SILKY INTERACTIVE MOTION CONTROLLER
   ========================================================================== */

(function () {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // 1. Soft Tactile Ripple Effect on Interactive Buttons
    document.addEventListener('pointerdown', function (e) {
        if (prefersReducedMotion.matches) return;
        const btn = e.target.closest('.btn-gold, .btn-motion');
        if (!btn || btn.disabled) return;

        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const wave = document.createElement('span');
        wave.className = 'btn-ripple-wave';
        wave.style.width = size + 'px';
        wave.style.height = size + 'px';
        wave.style.left = (e.clientX - rect.left - size / 2) + 'px';
        wave.style.top = (e.clientY - rect.top - size / 2) + 'px';

        btn.appendChild(wave);
        wave.addEventListener('animationend', function () {
            wave.remove();
        });
    });

    // 2. Top Gold Progress Bar + Directional Page Entrance
    let progressBar = null;

    function initPageProgressAndDirection() {
        progressBar = document.createElement('div');
        progressBar.className = 'page-progress-bar';
        document.body.appendChild(progressBar);

        const mainEl = document.querySelector('main.page-enter');
        try {
            const dir = sessionStorage.getItem('sj_nav_dir');
            if (mainEl && dir === 'up') {
                mainEl.classList.add('enter-from-top');
            }
            sessionStorage.removeItem('sj_nav_dir');
        } catch (_) {}

        // Subtle completion sweep when the new page arrives
        if (!prefersReducedMotion.matches) {
            progressBar.style.opacity = '1';
            progressBar.style.transform = 'scaleX(0.35)';
            requestAnimationFrame(function () {
                progressBar.classList.add('is-done');
            });
        }
    }

    // Reset state cleanly if restored from browser Back/Forward cache
    window.addEventListener('pageshow', function () {
        const mainEl = document.querySelector('main');
        if (mainEl) {
            mainEl.classList.remove('page-leaving', 'leave-down');
        }
        if (progressBar) {
            progressBar.classList.remove('is-loading');
        }
    });

    // 3. Gliding Sidebar Active/Hover Pill + Smooth Directional Page Navigation
    let moveSidebarPill = null;

    function initSidebarGlide() {
        const nav = document.querySelector('.sidebar-shell nav');
        if (!nav) return;

        const items = Array.from(nav.querySelectorAll('a.nav-item'));
        const activeItem = nav.querySelector('a.nav-item.nav-active');
        if (!items.length || !activeItem) return;

        const pill = document.createElement('div');
        pill.className = 'sidebar-nav-pill';
        nav.prepend(pill);

        moveSidebarPill = function (targetEl, immediate) {
            if (!targetEl) return;
            if (immediate) {
                pill.style.transition = 'none';
            }
            pill.style.height = targetEl.offsetHeight + 'px';
            pill.style.transform = 'translateY(' + targetEl.offsetTop + 'px)';
            pill.style.opacity = '1';
            if (immediate) {
                void pill.offsetHeight;
                pill.style.transition = '';
            }
        };

        // Snap silently to the active item on initial load
        requestAnimationFrame(function () {
            moveSidebarPill(activeItem, true);
            nav.classList.add('pill-ready');
        });

        let clickedTarget = null;

        items.forEach(function (item) {
            item.addEventListener('mouseenter', function () {
                if (!clickedTarget) {
                    moveSidebarPill(item, false);
                }
            });
            item.addEventListener('focus', function () {
                if (!clickedTarget) {
                    moveSidebarPill(item, false);
                }
            });
        });

        nav.addEventListener('mouseleave', function () {
            if (!clickedTarget) {
                moveSidebarPill(activeItem, false);
            }
        });

        nav.addEventListener('click', function (e) {
            const link = e.target.closest('a.nav-item');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) {
                return;
            }
            if (link.classList.contains('nav-active')) {
                e.preventDefault();
                return;
            }
            if (!prefersReducedMotion.matches) {
                e.preventDefault();
                clickedTarget = link;

                const fromIndex = items.indexOf(activeItem);
                const toIndex = items.indexOf(link);
                const movingUp = toIndex >= 0 && fromIndex >= 0 && toIndex < fromIndex;
                try {
                    sessionStorage.setItem('sj_nav_dir', movingUp ? 'up' : 'down');
                } catch (_) {}

                // Glide pill smoothly to the destination button
                items.forEach(function (el) { el.classList.remove('nav-active'); });
                link.classList.add('nav-active');
                moveSidebarPill(link, false);

                if (progressBar) {
                    progressBar.classList.remove('is-done');
                    progressBar.classList.add('is-loading');
                }

                const mainEl = document.querySelector('main');
                if (mainEl) {
                    mainEl.classList.add('page-leaving');
                    if (movingUp) {
                        mainEl.classList.add('leave-down');
                    }
                }
                setTimeout(function () {
                    window.location.href = href;
                }, 230);
            }
        });

        window.addEventListener('resize', function () {
            const current = nav.querySelector('a.nav-item.nav-active') || activeItem;
            if (current) moveSidebarPill(current, true);
        });
    }

    // 3. Silky Modal Open/Close Helpers (Global)
    window.openAnimatedModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        void modal.offsetWidth;
        modal.classList.add('modal-open');
    };

    window.closeAnimatedModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('modal-open');
        setTimeout(function () {
            if (!modal.classList.contains('modal-open')) {
                modal.classList.add('hidden');
            }
        }, 280);
    };

    document.addEventListener('click', function (e) {
        if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
            window.closeAnimatedModal(e.target.id);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.modal-open').forEach(function (modal) {
                window.closeAnimatedModal(modal.id);
            });
        }
    });

    // 4. Silky Sliding Tab Indicator Helper
    window.updateTabSlider = function (activeBtn, immediate) {
        if (!activeBtn) return;
        const track = activeBtn.closest('.tab-track');
        if (!track) return;
        const slider = track.querySelector('.tab-slider');
        if (!slider) return;

        if (immediate) {
            slider.style.transition = 'none';
        }
        slider.style.width = activeBtn.offsetWidth + 'px';
        slider.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
        if (immediate) {
            void slider.offsetWidth;
            slider.style.transition = '';
        }
    };

    // Initialize everything on DOM ready
    document.addEventListener('DOMContentLoaded', function () {
        initPageProgressAndDirection();
        initSidebarGlide();

        document.querySelectorAll('.stagger-group').forEach(function (group) {
            group.querySelectorAll('.stagger-item').forEach(function (item, idx) {
                item.style.setProperty('--stagger-index', Math.min(idx, 10));
            });
        });

        const activeTab = document.querySelector('.tab-track .tab-btn.tab-active');
        if (activeTab) {
            requestAnimationFrame(function () {
                window.updateTabSlider(activeTab, true);
            });
            window.addEventListener('resize', function () {
                const current = document.querySelector('.tab-track .tab-btn.tab-active');
                if (current) window.updateTabSlider(current, true);
            });
        }
    });
})();
