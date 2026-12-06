// Run on the isolated messages fixture at each target viewport.
(async () => {
    if (!window.__fixtureRequests) throw new Error('Use the isolated fixture with ?mock=1.');
    const checks = [], check = (ok, label) => { if (!ok) throw new Error(innerWidth + 'px: ' + label); checks.push(label); };
    check(document.documentElement.scrollWidth <= innerWidth, 'No page overflow');
    const desktop = document.querySelector('.student-desktop-navigation'), mobile = document.querySelector('.student-mobile-navigation');
    check(getComputedStyle(innerWidth >= 1200 ? desktop : mobile).display === 'flex', 'Correct navigation breakpoint');
    if (innerWidth < 1200) {
        toggleMobileMenu();
        check(getComputedStyle(document.getElementById('mobile-menu')).display === 'block' && document.querySelector('[aria-controls="mobile-menu"]').getAttribute('aria-expanded') === 'true', 'Menu opens with matching accessibility state');
        toggleMobileSearch();
        check(!document.getElementById('mobile-menu').classList.contains('show') && document.activeElement.id === 'mobile-search-input', 'Search closes menu and focuses its input');
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
        check(!document.getElementById('mobile-search').classList.contains('show'), 'Escape closes mobile search');
    }
    for (const open of [openNotificationModal, openPreOrdersModal]) {
        await open();
        const panel = [...document.querySelectorAll('.student-dialog-backdrop')].find(el => !el.classList.contains('hidden')).querySelector('.student-dialog');
        const rect = panel.getBoundingClientRect();
        check(rect.left >= 0 && rect.right <= innerWidth && rect.top >= 0 && rect.bottom <= innerHeight, panel.querySelector('h2').textContent + ' fits viewport');
        check(rect.width >= Math.min(innerWidth - 28, 560) - 20, 'Dialog maintains usable width');
        window.StudentDialogs.close();
    }
    check(document.querySelector('.messages-composer').getBoundingClientRect().bottom <= innerHeight, 'Composer remains in view');
    return JSON.stringify({ viewport: innerWidth, passed: checks.length });
})();
