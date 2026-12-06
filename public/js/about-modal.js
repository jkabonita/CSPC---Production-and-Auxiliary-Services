(() => {
    const modal = document.getElementById('aboutModal');
    if (!modal) return;

    let previousOverflow = '';
    let trigger = null;

    window.openAboutModal = () => {
        if (modal.open) return;
        trigger = document.activeElement;
        previousOverflow = document.body.style.overflow;
        modal.classList.remove('hidden');
        modal.showModal();
        document.body.style.overflow = 'hidden';
        modal.querySelector('.about-body').scrollTop = 0;
    };

    window.closeAboutModal = () => {
        if (modal.open) modal.close();
    };

    // Keep Tab navigation inside the dialog, including the first/last controls.
    modal.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const controls = Array.from(modal.querySelectorAll('a[href], button:not([disabled])'))
            .filter((control) => control.getClientRects().length > 0);
        const first = controls[0];
        const last = controls[controls.length - 1];
        const active = document.activeElement;
        if (event.shiftKey && (active === first || !modal.contains(active))) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && (active === last || !modal.contains(active))) {
            event.preventDefault();
            first?.focus();
        }
    });

    // Native dialog handles Escape and makes the background inert.
    modal.addEventListener('close', () => {
        modal.classList.add('hidden');
        document.body.style.overflow = previousOverflow;
        if (trigger && trigger.isConnected) trigger.focus({ preventScroll: true });
    });

    let pointerStartedOutside = false;
    const isOutside = (event) => {
        const rect = modal.getBoundingClientRect();
        return event.clientX < rect.left || event.clientX > rect.right ||
            event.clientY < rect.top || event.clientY > rect.bottom;
    };
    modal.addEventListener('pointerdown', (event) => {
        pointerStartedOutside = event.target === modal && isOutside(event);
    });
    modal.addEventListener('click', (event) => {
        if (pointerStartedOutside && event.target === modal && isOutside(event)) modal.close();
        pointerStartedOutside = false;
    });
})();
