/* ==========================================================================
   TOKO EMAS SINGGALANG JAYA - INTERACTIVE MOTION CONTROLLER
   ========================================================================== */

(function () {
    'use strict';

    // 1. Tactile Ripple Effect on Interactive Buttons
    document.addEventListener('pointerdown', function (e) {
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

    // 2. Smooth Page-Exit Transition for Sidebar Links
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a.nav-item');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) {
            return;
        }
        // Skip if already on the active page
        if (link.classList.contains('nav-active')) {
            e.preventDefault();
            return;
        }
        const mainEl = document.querySelector('main');
        if (mainEl && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            e.preventDefault();
            mainEl.classList.add('page-leaving');
            setTimeout(function () {
                window.location.href = href;
            }, 130);
        }
    });

    // 3. Animated Modal Open/Close Helpers (Global)
    window.openAnimatedModal = function (id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        // Force reflow so transition plays from opacity 0 -> 1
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
        }, 220);
    };

    // Click outside modal panel or press Escape to close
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

    // 4. Sliding Tab Indicator Helper
    window.updateTabSlider = function (activeBtn) {
        if (!activeBtn) return;
        const track = activeBtn.closest('.tab-track');
        if (!track) return;
        const slider = track.querySelector('.tab-slider');
        if (!slider) return;

        slider.style.width = activeBtn.offsetWidth + 'px';
        slider.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
    };

    // Initialize sliding tabs & auto-assign stagger indices on load
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.stagger-group').forEach(function (group) {
            group.querySelectorAll('.stagger-item').forEach(function (item, idx) {
                item.style.setProperty('--stagger-index', Math.min(idx, 10));
            });
        });

        const activeTab = document.querySelector('.tab-track .tab-btn.tab-active');
        if (activeTab) {
            requestAnimationFrame(function () {
                window.updateTabSlider(activeTab);
            });
            window.addEventListener('resize', function () {
                const current = document.querySelector('.tab-track .tab-btn.tab-active');
                if (current) window.updateTabSlider(current);
            });
        }
    });
})();
