const sdk = 'https://www.gstatic.com/firebasejs/13.4.0';

let ready;

export function firebaseAuth(config) {
    if (!config?.apiKey || !config?.authDomain || !config?.projectId) {
        return Promise.resolve(null);
    }

    if (!ready) {
        ready = Promise.all([
            import(/* @vite-ignore */ `${sdk}/firebase-app.js`),
            import(/* @vite-ignore */ `${sdk}/firebase-auth.js`),
        ]).then(([appSdk, authSdk]) => {
            const app = appSdk.initializeApp(config);

            import(/* @vite-ignore */ `${sdk}/firebase-analytics.js`)
                .then(async (analyticsSdk) => {
                    if (await analyticsSdk.isSupported()) {
                        analyticsSdk.getAnalytics(app);
                    }
                })
                .catch(() => {});

            return {
                auth: authSdk.initializeAuth(app, {
                    persistence: authSdk.inMemoryPersistence,
                    popupRedirectResolver: authSdk.browserPopupRedirectResolver,
                }),
                signInWithPopup: authSdk.signInWithPopup,
                GoogleAuthProvider: authSdk.GoogleAuthProvider,
                signOut: authSdk.signOut,
            };
        }).catch(() => null);
    }

    return ready;
}

export function googleSignInMessage(code) {
    return {
        'auth/operation-not-allowed': 'Google sign-in is disabled in Firebase Authentication.',
        'auth/unauthorized-domain': 'This website domain must be authorized in Firebase Authentication.',
        'auth/popup-blocked': 'Allow pop-ups for this website and try again.',
        'auth/popup-closed-by-user': 'Google sign-in was cancelled. Please try again.',
    }[code] ?? 'Google sign-in failed. Please try again.';
}
