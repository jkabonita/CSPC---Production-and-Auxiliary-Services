// Run at 320, 390, 768 and 1440px on the isolated preview.
(() => {
    window.showStudentIdSetupModal();
    const root = document.getElementById('student-id-setup-modal'), panel = root.querySelector('[role="dialog"]');
    const rect = panel.getBoundingClientRect(), office = document.getElementById('school-id-office-btn').getBoundingClientRect();
    if (rect.width > innerWidth || rect.left < 0 || rect.right > innerWidth || rect.height > innerHeight) throw new Error('School ID dialog overflows viewport');
    if (office.bottom > innerHeight || office.top < 0 || office.height < 44) throw new Error('Office option is not visible or usable');
    const body = root.querySelector('.school-id-body');
    if (body.scrollHeight > body.clientHeight && getComputedStyle(body).overflowY !== 'auto') throw new Error('School ID content cannot scroll');
    if (document.documentElement.scrollWidth > innerWidth) throw new Error('Page overflows horizontally');
    return { width: innerWidth, dialogWidth: Math.round(rect.width), officeVisible: true, bodyScrollable: true };
})();
