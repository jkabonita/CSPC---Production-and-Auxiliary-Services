<dialog id="aboutModal" class="about-dialog hidden" aria-labelledby="about-title" aria-describedby="about-description">
    <div class="about-panel">
        <header class="about-header">
            <div class="about-brand">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo" width="44" height="44" loading="lazy" decoding="async">
                <div><p class="about-eyebrow">THE CAMPUS SERVICES PLATFORM</p><h2 id="about-title">About PRODAXSYS</h2></div>
            </div>
            <button class="about-icon-button about-close" type="button" onclick="closeAboutModal()" aria-label="Close About PRODAXSYS" autofocus><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg></button>
        </header>
        <div class="about-body">
            <section class="about-intro" aria-labelledby="about-intro-title">
                <span class="about-kicker">PURPOSE-BUILT FOR CSPC</span>
                <h3 id="about-intro-title">Campus services.<br><span>Made simpler.</span></h3>
                <p id="about-description">A web-based management system for CSPC’s Production and Auxiliary Services, with inventory and sales tracking.</p>
                <div class="about-capabilities" aria-label="System capabilities"><span>Production &amp; auxiliary services</span><span>Inventory management</span><span>Sales tracking</span></div>
            </section>
            <section class="about-case-study" aria-labelledby="about-case-study-title">
                <div class="about-case-study-heading">
                    <div><p class="about-eyebrow">RECRUITER SNAPSHOT</p><h3 id="about-case-study-title">A complete workflow, from request to resolution.</h3></div>
                    <span class="about-case-study-badge">FULL-STACK DELIVERY</span>
                </div>
                <p class="about-case-study-lead">PRODAXSYS brings campus ordering, inventory, cashier processing, vehicle-pass approvals, and reporting into one role-aware platform for CSPC.</p>
                <div class="about-case-study-grid">
                    <div class="about-case-study-card"><strong>4</strong><span>role-based workspaces</span><small>Student, Admin, GSU Admin, Cashier</small></div>
                    <div class="about-case-study-card"><strong>3</strong><span>verification channels</span><small>QR, OCR, and email workflows</small></div>
                    <div class="about-case-study-card"><strong>1</strong><span>shared operations view</span><small>Orders, inventory, passes, reports</small></div>
                </div>
                <div class="about-case-study-columns">
                    <div><p class="about-mini-label">WHAT I BUILT</p><ul><li>Responsive student shopping and order flows</li><li>Role-aware dashboards with approval states</li><li>QR pickup and vehicle-pass verification</li><li>OCR-assisted document review and notifications</li></ul></div>
                    <div><p class="about-mini-label">STACK</p><div class="about-stack"><span>PHP 8.1+</span><span>CodeIgniter 4</span><span>MySQL 8</span><span>JavaScript</span><span>Docker</span><span>Wasmer</span></div></div>
                </div>
                <div class="about-case-study-links" aria-label="Project links">
                    <a href="https://prodaxsys.wasmer.app" target="_blank" rel="noopener noreferrer">Live demo <span aria-hidden="true">↗</span></a>
                    <a href="https://github.com/jkabonita/CSPC---Production-and-Auxiliary-Services" target="_blank" rel="noopener noreferrer">Source on GitHub <span aria-hidden="true">↗</span></a>
                    <a href="https://jancee.vercel.app/projects/prodaxsys" target="_blank" rel="noopener noreferrer">Portfolio case study <span aria-hidden="true">↗</span></a>
                </div>
            </section>
            <section class="about-team" aria-labelledby="about-team-title">
                <div class="about-team-heading"><div><p class="about-eyebrow">THE PEOPLE BEHIND THE PLATFORM</p><h3 id="about-team-title">Meet the team</h3></div><span class="about-team-count">03 MEMBERS</span></div>
                <div class="about-team-grid">
                <article class="about-team-card">
                    <div class="about-portrait"><img src="<?= base_url('images/about/julian.jpg') ?>" alt="Julian Paul M. Padua" width="427" height="640" loading="lazy" decoding="async"></div>
                    <div class="about-person">
                        <p class="about-role">Project Head</p>
                        <h4>Julian Paul M. Padua</h4>
                        <p class="about-section">BSIT · 4B</p>
                        <div class="about-socials" aria-label="Connect with Julian Paul M. Padua">
                            <a href="https://www.facebook.com/julianpaul.padua" target="_blank" rel="noopener noreferrer" aria-label="Julian Paul M. Padua on Facebook" title="Facebook"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
                            <a href="https://www.instagram.com/juwlsssss/" target="_blank" rel="noopener noreferrer" aria-label="Julian Paul M. Padua on Instagram" title="Instagram"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
                        </div>
                    </div>
                </article>
                <article class="about-team-card">
                    <div class="about-portrait"><img src="<?= base_url('images/about/jancee.jpg') ?>" alt="Jancee Kenn E. Abonita" width="427" height="640" loading="lazy" decoding="async"></div>
                    <div class="about-person">
                        <p class="about-role">System Developer</p>
                        <h4>Jancee Kenn E. Abonita</h4>
                        <p class="about-section">BSIT · 4B</p>
                        <div class="about-socials" aria-label="Connect with Jancee Kenn E. Abonita">
                            <a href="https://jancee.vercel.app" target="_blank" rel="noopener noreferrer" aria-label="Jancee Kenn E. Abonita’s portfolio" title="Portfolio"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c5 5 5 13 0 18-5-5-5-13 0-18Z"/></svg></a>
                            <a href="https://linkedin.com/in/janceeabonita" target="_blank" rel="noopener noreferrer" aria-label="Jancee Kenn E. Abonita on LinkedIn" title="LinkedIn"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M20.45 2H3.55C2.69 2 2 2.68 2 3.52v16.96c0 .84.69 1.52 1.55 1.52h16.9c.86 0 1.55-.68 1.55-1.52V3.52c0-.84-.69-1.52-1.55-1.52ZM7.93 18.75H4.98V9.2h2.95v9.55ZM6.45 7.9a1.71 1.71 0 1 1 0-3.42 1.71 1.71 0 0 1 0 3.42Zm12.3 10.85H15.8V14.1c0-1.11-.02-2.54-1.55-2.54-1.55 0-1.79 1.21-1.79 2.46v4.73H9.51V9.2h2.83v1.3h.04c.39-.75 1.36-1.55 2.79-1.55 2.98 0 3.58 1.96 3.58 4.51v5.29Z"/></svg></a>
                            <a href="https://github.com/jkabonita" target="_blank" rel="noopener noreferrer" aria-label="Jancee Kenn E. Abonita on GitHub" title="GitHub"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M12 .75a11.25 11.25 0 0 0-3.56 21.92c.56.1.77-.24.77-.54v-2.09c-3.13.68-3.79-1.33-3.79-1.33-.51-1.3-1.25-1.65-1.25-1.65-1.02-.7.08-.69.08-.69 1.13.08 1.72 1.16 1.72 1.16 1 1.71 2.64 1.22 3.28.93.1-.73.39-1.22.71-1.5-2.5-.29-5.13-1.25-5.13-5.56 0-1.23.44-2.23 1.16-3.02-.12-.28-.5-1.43.11-2.98 0 0 .94-.3 3.09 1.15a10.76 10.76 0 0 1 5.62 0c2.15-1.45 3.09-1.15 3.09-1.15.61 1.55.23 2.7.11 2.98.72.79 1.16 1.79 1.16 3.02 0 4.32-2.63 5.27-5.14 5.55.4.35.76 1.03.76 2.08v3.1c0 .3.2.65.77.54A11.25 11.25 0 0 0 12 .75Z"/></svg></a>
                            <a href="https://www.facebook.com/theonlyjancee" target="_blank" rel="noopener noreferrer" aria-label="Jancee Kenn E. Abonita on Facebook" title="Facebook"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
                            <a href="http://instagram.com/theonlyjancee" target="_blank" rel="noopener noreferrer" aria-label="Jancee Kenn E. Abonita on Instagram" title="Instagram"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
                            <a href="mailto:abonita.jancee@gmail.com" aria-label="Email Jancee Kenn E. Abonita" title="Email"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg></a>
                        </div>
                    </div>
                </article>
                <article class="about-team-card">
                    <div class="about-portrait"><img src="<?= base_url('images/about/kathleen.jpg') ?>" alt="Kathleen Tess Hugo" width="427" height="640" loading="lazy" decoding="async"></div>
                    <div class="about-person">
                        <p class="about-role">Project Co-Head</p>
                        <h4>Kathleen Tess Hugo</h4>
                        <p class="about-section">BSIT · 4A</p>
                        <div class="about-socials" aria-label="Connect with Kathleen Tess Hugo">
                            <a href="https://www.facebook.com/kathleen.hugo13" target="_blank" rel="noopener noreferrer" aria-label="Kathleen Tess Hugo on Facebook" title="Facebook"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
                        </div>
                    </div>
                </article>
                </div>
            </section>
            <div class="about-institution">
                <div class="about-institution-logos"><img src="<?= base_url('images/about/cspc-logo.png') ?>" alt="CSPC logo" width="36" height="36" loading="lazy" decoding="async"><img src="<?= base_url('images/about/ccs-logo.png') ?>" alt="College of Computer Studies logo" width="36" height="36" loading="lazy" decoding="async"></div>
                <div><p>Camarines Sur Polytechnic Colleges</p><span>College of Computer Studies</span></div>
            </div>
        </div>
        <footer class="about-footer"><p>&copy; <?= date('Y') ?> PRODAXSYS <span>Production and Auxiliary Services System</span></p><button class="about-done" type="button" onclick="closeAboutModal()">Done<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg></button></footer>
    </div>
</dialog>
<script src="<?= base_url('js/about-modal.js') ?>"></script>
