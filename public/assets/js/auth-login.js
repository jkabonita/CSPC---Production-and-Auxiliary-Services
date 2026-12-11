/* Sign-in controls work independently of the optional Google SDK. */
(() => {
    'use strict';
    const config = JSON.parse(document.getElementById('loginConfig').textContent);
    const byId = id => document.getElementById(id);
    const buttons = { google: byId('googleSignInBtn'), password: byId('passwordSubmit'), code: byId('sendCodeBtn') };
    const labels = { google: byId('googleBtnText'), password: buttons.password.querySelector('.button-label'), code: byId('sendCodeText') };
    const idleLabels = { google: 'Continue with Google', password: 'Sign in', code: 'Send verification code' };
    const tabs = [byId('passwordTab'), byId('emailCodeTab')];
    const panel = byId('sign-in');
    let pending = null;
    let googleSignIn = null;
    let welcomeTimeout = null;
    let welcomeInterval = null;
    let welcomeBackground = [];
    let previousOverflow = '';
    window.firebaseReady = false;

    function showAlert(message) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-error';
        const text = document.createElement('p');
        text.textContent = message;
        alert.append(text);
        byId('alertContainer').replaceChildren(alert);
    }

    function setStatus(message) { byId('authStatus').textContent = message; }

    function start(method, message) {
        if (pending) return false;
        pending = method;
        byId('alertContainer').replaceChildren();
        panel.classList.add('is-pending');
        Object.values(buttons).forEach(button => { button.disabled = true; });
        tabs.forEach(tab => { tab.disabled = true; });
        buttons[method].setAttribute('aria-busy', 'true');
        buttons[method].querySelector('.spinner').hidden = false;
        labels[method].textContent = method === 'code' ? 'Sending code…' : method === 'google' ? 'Connecting to Google…' : 'Signing in…';
        setStatus(message);
        return true;
    }

    function finish() {
        const method = pending;
        pending = null;
        panel.classList.remove('is-pending');
        buttons.password.disabled = buttons.code.disabled = false;
        buttons.google.disabled = !googleSignIn;
        tabs.forEach(tab => { tab.disabled = false; });
        if (method) {
            buttons[method].removeAttribute('aria-busy');
            buttons[method].querySelector('.spinner').hidden = true;
            labels[method].textContent = idleLabels[method];
        }
        setStatus('Secure access to your campus account.');
    }

    async function requestJSON(url, options, fallback) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);
        try {
            const response = await fetch(url, { ...options, signal: controller.signal });
            let data;
            try { data = JSON.parse(await response.text()); }
            catch (error) {
                if (error.name === 'AbortError') throw error;
                throw new Error(fallback);
            }
            if (!response.ok || !data?.success) throw new Error(data?.message || fallback);
            return data;
        } catch (error) {
            if (error.name === 'AbortError') throw new Error('This is taking longer than expected. Please try again.');
            if (error instanceof TypeError) throw new Error('Unable to connect. Check your internet connection and try again.');
            throw error;
        } finally { clearTimeout(timeout); }
    }

    function showWelcome(profile, destination) {
        const welcome = byId('login-welcome');
        const name = String(profile.name || 'there').trim() || 'there';
        byId('welcome-title').textContent = `Welcome, ${name}!`;
        byId('welcome-initial').textContent = Array.from(name)[0].toLocaleUpperCase();
        const photo = byId('welcome-photo');
        photo.hidden = true;
        photo.onload = () => { photo.hidden = false; };
        photo.onerror = () => { photo.hidden = true; };
        try {
            const photoUrl = new URL(profile.photo_url, location.href);
            if (profile.photo_url && ['https:', 'http:'].includes(photoUrl.protocol)) photo.src = photoUrl.href;
        } catch { /* The initials remain visible if the photo is unavailable. */ }
        welcomeBackground = [...document.body.children].filter(element => element !== welcome).map(element => [element, element.inert]);
        welcomeBackground.forEach(([element]) => { element.inert = true; });
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        welcome.hidden = false;
        const dialog = welcome.querySelector('[role="dialog"]');
        dialog.focus();
        // Keep focus in the confirmation while the automatic redirect is pending.
        dialog.onkeydown = event => { if (event.key === 'Tab') event.preventDefault(); };
        const endsAt = performance.now() + 3000;
        byId('welcome-seconds').textContent = '3';
        welcomeInterval = setInterval(() => { byId('welcome-seconds').textContent = String(Math.max(1, Math.ceil((endsAt - performance.now()) / 1000))); }, 250);
        welcomeTimeout = setTimeout(() => {
            clearInterval(welcomeInterval);
            window.location.assign(destination.toString());
        }, 3000);
    }

    function redirect(data, fallback) {
        const url = new URL(data.redirect || fallback, window.location.href);
        // Authentication responses must only navigate within this application.
        if (url.origin !== location.origin) throw new Error('Unable to open your account. Please try again.');
        if (Array.isArray(data.setup_required) && data.setup_required.length) {
            url.searchParams.set('setup', data.setup_required.join(','));
        }
        setStatus(pending === 'code' ? 'Code sent. Opening verification…' : 'Signed in. Opening your account…');
        labels[pending].textContent = pending === 'code' ? 'Code sent…' : 'Signed in…';
        if (data.welcome && pending !== 'code') showWelcome(data.welcome, url);
        else window.location.assign(url.toString());
    }

    function selectTab(index, focus = false) {
        if (pending) return;
        const forms = [byId('passwordForm'), byId('emailCodeForm')];
        const currentIndex = tabs.findIndex(tab => tab.getAttribute('aria-selected') === 'true');
        const email = forms[currentIndex].elements.email.value;
        if (!forms[index].elements.email.value) forms[index].elements.email.value = email;
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            byId(tab.getAttribute('aria-controls')).hidden = i !== index;
        });
        byId('alertContainer').replaceChildren();
        if (focus) tabs[index].focus();
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(index));
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            selectTab(event.key === 'Home' ? 0 : event.key === 'End' ? 1 : 1 - index, true);
        });
    });

    byId('togglePassword').addEventListener('click', event => {
        const input = byId('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        event.currentTarget.textContent = show ? 'Hide' : 'Show';
        event.currentTarget.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        event.currentTarget.setAttribute('aria-pressed', String(show));
    });

    function handleEmailForm(id, method, url, fallbackUrl, message, failure) {
        byId(id).addEventListener('submit', async event => {
            event.preventDefault();
            const form = event.currentTarget;
            if (!form.reportValidity() || !start(method, message)) return;
            const body = new FormData(form);
            body.set('email', form.elements.email.value.trim());
            try {
                const data = await requestJSON(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } }, failure);
                redirect(data, fallbackUrl);
            } catch (error) {
                finish();
                showAlert(error.message);
            }
        });
    }
    handleEmailForm('passwordForm', 'password', config.passwordUrl, config.dashboardUrl, 'Checking your account…', 'Unable to sign in. Please check your details and try again.');
    handleEmailForm('emailCodeForm', 'code', config.emailCodeUrl, config.verifyCodeUrl, 'Sending a verification code to your email…', 'Unable to send a code. Please try again shortly.');

    buttons.google.addEventListener('click', async () => {
        if (!googleSignIn || !start('google', 'Complete sign-in in the Google window.')) return;
        try {
            // Invoke the popup directly in the click handler to retain user activation.
            const result = await googleSignIn();
            labels.google.textContent = 'Signing in…';
            setStatus('Preparing your campus account…');
            const user = result.user;
            const idToken = await user.getIdToken();
            const data = await requestJSON(config.googleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': config.csrfHash, 'Authorization': `Bearer ${idToken}`, 'X-Fast-Login': 'true' },
                body: JSON.stringify({ uid: user.uid, email: user.email, displayName: user.displayName, photoURL: user.photoURL, emailVerified: user.emailVerified, idToken, signInProvider: 'google.com', authTime: user.metadata?.lastSignInTime, fastLogin: true })
            }, 'Google sign-in is temporarily unavailable. Please try again shortly.');
            redirect(data, config.dashboardUrl);
        } catch (error) {
            const messages = {
                'auth/popup-closed-by-user': 'Google sign-in was cancelled. You can try again when you’re ready.',
                'auth/cancelled-popup-request': 'Google sign-in was cancelled. Please try again.',
                'auth/popup-blocked': 'Allow pop-ups for this site, then try Google sign-in again.',
                'auth/network-request-failed': 'Unable to connect to Google. Check your connection and try again.',
                'auth/too-many-requests': 'Too many sign-in attempts. Please try again later.'
            };
            finish();
            showAlert(messages[error.code] || error.message || 'Google sign-in failed. Please try again.');
        }
    });

    function googleUnavailable() {
        labels.google.textContent = 'Google unavailable';
        byId('googleLoader').hidden = true;
        byId('googleAvailability').textContent = 'Google sign-in is unavailable. Please use email below.';
        byId('googleAvailability').hidden = false;
    }

    async function initializeGoogle() {
        if (!config.firebase.apiKey || !config.firebase.authDomain || !config.firebase.projectId) { googleUnavailable(); return; }
        const timeout = setTimeout(googleUnavailable, 12000);
        try {
            const [appSDK, authSDK] = await Promise.all([
                import('https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js'),
                import('https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js')
            ]);
            const app = appSDK.initializeApp(config.firebase);
            const auth = authSDK.getAuth(app);
            const provider = new authSDK.GoogleAuthProvider();
            provider.addScope('email');
            provider.addScope('profile');
            provider.setCustomParameters({ prompt: 'select_account', include_granted_scopes: 'true' });
            googleSignIn = () => authSDK.signInWithPopup(auth, provider);
            window.firebaseApp = app;
            window.firebaseAuth = auth;
            window.googleProvider = provider;
            window.firebaseReady = true;
            buttons.google.disabled = Boolean(pending);
            labels.google.textContent = idleLabels.google;
            byId('googleLoader').hidden = true;
            byId('googleAvailability').hidden = true;
        } catch { googleUnavailable(); }
        finally { clearTimeout(timeout); }
    }
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        clearTimeout(welcomeTimeout);
        clearInterval(welcomeInterval);
        byId('login-welcome').hidden = true;
        welcomeBackground.forEach(([element, inert]) => { element.inert = inert; });
        document.body.style.overflow = previousOverflow;
        finish();
        if (config.welcome && !googleSignIn) initializeGoogle();
    });
    if (config.welcome) {
        Object.values(buttons).forEach(button => { button.disabled = true; });
        showWelcome(config.welcome, new URL(config.dashboardUrl, location.href));
    } else initializeGoogle();
})();
