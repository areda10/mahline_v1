@auth
    @php
        $sessionWarningService = app(\App\Domains\Identity\Authentication\Services\SessionService::class);
        $sessionWarningRecord = $sessionWarningService->current(
            auth()->user(),
            request()->session()->getId(),
        );
        $sessionWarningTimeout = $sessionWarningService->inactivityTimeoutMinutes(auth()->user()) * 60;
        $sessionWarningLastActivity = $sessionWarningRecord?->last_activity_at?->timestamp;
        $sessionWarningUser = auth()->user();
        $sessionWarningExtendRoute = match (true) {
            $sessionWarningUser->hasRole('super_admin_root') => route('root.backoffice.security.sessions.extend'),
            $sessionWarningUser->hasRole('customer') => route('customer.security.sessions.extend'),
            $sessionWarningUser->hasRole('delivery_carrier') => route('delivery.security.sessions.extend'),
            default => route('backoffice.security.sessions.extend'),
        };
    @endphp

    @if($sessionWarningRecord !== null && $sessionWarningLastActivity !== null)
        <section
            id="mahline-session-warning"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="mahline-session-warning-title"
            aria-describedby="mahline-session-warning-description"
            data-timeout-seconds="{{ $sessionWarningTimeout }}"
            data-last-activity="{{ $sessionWarningLastActivity }}"
            data-warning-seconds="120"
            data-extend-url="{{ $sessionWarningExtendRoute }}"
            data-login-url="{{ route('authentication.login') }}"
            hidden
            class="mahline-session-warning-overlay" style="position:fixed;inset:0;z-index:9999;background:rgba(10,25,20,.68);display:none;align-items:center;justify-content:center;padding:clamp(12px,4vw,24px)"
        >
            <div class="mahline-session-warning-dialog" role="document" style="box-sizing:border-box;width:min(100%,480px);max-width:100%;max-height:calc(100dvh - 24px);overflow:auto;background:#fff;border-radius:12px;padding:clamp(16px,5vw,26px);box-shadow:0 18px 55px rgba(0,0,0,.25)">
                <h2 id="mahline-session-warning-title" style="margin-top:0">{{ __('identity.session_expiring') }}</h2>
                <p id="mahline-session-warning-description">
                    <span id="mahline-session-description-text">{{ __('identity.session_description') }}</span>
                    <strong id="mahline-session-countdown" aria-live="off">02:00</strong>
                    <span id="mahline-session-reason">{{ __('identity.session_inactivity') }}</span>
                </p>
                <p id="mahline-session-warning-error" role="alert" style="color:#9b1c1c" hidden>
                    {{ __('identity.session_error') }}
                </p>
                <div class="mahline-session-warning-actions" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end">
                    <form method="POST" action="{{ route('authentication.logout') }}">
                        @csrf
                        <button type="submit" style="border:1px solid #bdc8ce;border-radius:6px;padding:10px 14px;background:#fff;color:#202b36;cursor:pointer">
                            {{ __('identity.session_logout') }}
                        </button>
                    </form>
                    <button
                        id="mahline-session-extend"
                        type="button"
                        style="border:0;border-radius:6px;padding:10px 14px;background:#176b57;color:#fff;cursor:pointer"
                    >
                        {{ __('identity.session_continue') }}
                    </button>
                </div>
            </div>
        </section>

        <style>
            @media (max-width: 480px) {
                .mahline-session-warning-dialog { width: 100%; }
                .mahline-session-warning-actions { flex-direction: column-reverse; align-items: stretch; }
                .mahline-session-warning-actions form,
                .mahline-session-warning-actions form button,
                .mahline-session-warning-actions > button { width: 100%; min-height: 46px; }
            }
        </style>

        <script>
            (() => {
                const warning = document.getElementById('mahline-session-warning');

                if (!warning || warning.dataset.initialized === 'true') {
                    return;
                }

                warning.dataset.initialized = 'true';

                let timeoutSeconds = Number(warning.dataset.timeoutSeconds);
                const warningSeconds = Number(warning.dataset.warningSeconds);
                const countdown = document.getElementById('mahline-session-countdown');
                const extendButton = document.getElementById('mahline-session-extend');
                const errorMessage = document.getElementById('mahline-session-warning-error');
                const language = (document.documentElement.lang || 'fr').slice(0, 2).toLowerCase();

                const messages = {
                    fr: {
                        title: '{{ __('identity.session_expiring') }}',
                        description: '{{ __('identity.session_description') }}',
                        reason: '{{ __('identity.session_inactivity') }}',
                        extend: '{{ __('identity.session_continue') }}',
                        logout: '{{ __('identity.session_logout') }}',
                        error: '{{ __('identity.session_error') }}',
                    },
                    en: {
                        title: 'Your session is about to expire',
                        description: 'To protect your account, your session will expire in',
                        reason: 'because of inactivity.',
                        extend: 'Continue my session',
                        logout: 'Sign out',
                        error: 'The session could not be extended. Please try again.',
                    },
                    ar: {
                        title: 'ستنتهي جلستك قريباً',
                        description: 'لحماية حسابك، ستنتهي جلستك خلال',
                        reason: 'بسبب عدم النشاط.',
                        extend: 'متابعة الجلسة',
                        logout: 'تسجيل الخروج',
                        error: 'تعذر تمديد الجلسة. يرجى المحاولة مرة أخرى.',
                    }
                };

                const dictionary = messages[language] || messages.fr;
                const title = document.getElementById('mahline-session-warning-title');
                const descriptionText = document.getElementById('mahline-session-description-text');
                const reasonText = document.getElementById('mahline-session-reason');
                const logoutButton = warning.querySelector('form button');
                const dialogButtons = [logoutButton, extendButton];

                title.textContent = dictionary.title;
                descriptionText.textContent = dictionary.description;
                reasonText.textContent = dictionary.reason;
                extendButton.textContent = dictionary.extend;
                logoutButton.textContent = dictionary.logout;
                errorMessage.textContent = dictionary.error;

                const loginUrl = warning.dataset.loginUrl;
                let timer = null;
                let focusedBeforeWarning = null;

                const formatTime = (seconds) => {
                    const minutes = Math.floor(seconds / 60);
                    const remainder = seconds % 60;

                    return String(minutes).padStart(2, '0') + ':' +
                        String(remainder).padStart(2, '0');
                };

                const hideWarning = () => {
                    warning.hidden = true;
                    warning.style.display = 'none';

                    if (focusedBeforeWarning && document.contains(focusedBeforeWarning)) {
                        focusedBeforeWarning.focus();
                    }
                };

                const showWarning = () => {
                    if (!warning.hidden) {
                        return;
                    }

                    focusedBeforeWarning = document.activeElement;
                    warning.hidden = false;
                    warning.style.display = 'flex';
                    extendButton.focus();
                };

                const update = () => {
                    const lastActivity = Number(warning.dataset.lastActivity);
                    const elapsed = Math.max(0, Math.floor(Date.now() / 1000 - lastActivity));
                    const remaining = timeoutSeconds - elapsed;

                    if (remaining <= 0) {
                        window.location.assign(loginUrl);
                        return;
                    }

                    countdown.textContent = formatTime(remaining);

                    if (remaining <= warningSeconds) {
                        showWarning();
                    } else if (!warning.hidden) {
                        hideWarning();
                    }
                };

                extendButton.addEventListener('click', async () => {
                    extendButton.disabled = true;
                    errorMessage.hidden = true;

                    try {
                        const response = await fetch(warning.dataset.extendUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });

                        if (response.redirected) {
                            window.location.assign(response.url || loginUrl);
                            return;
                        }

                        if (response.status === 401) {
                            window.location.assign(loginUrl);
                            return;
                        }

                        if (!response.ok) {
                            throw new Error('Session extension failed.');
                        }

                        const result = await response.json();

                        if (result.status !== 'extended') {
                            throw new Error('Unexpected session extension response.');
                        }

                        timeoutSeconds = Number(result.timeout_seconds);
                        warning.dataset.timeoutSeconds = String(timeoutSeconds);
                        warning.dataset.lastActivity = String(Math.floor(Date.now() / 1000));
                        hideWarning();
                        update();
                    } catch (error) {
                        errorMessage.hidden = false;
                    } finally {
                        extendButton.disabled = false;
                    }
                });

                warning.addEventListener('keydown', (event) => {
                    if (event.key !== 'Tab') {
                        return;
                    }

                    const firstButton = dialogButtons[0];
                    const lastButton = dialogButtons[dialogButtons.length - 1];

                    if (event.shiftKey && document.activeElement === firstButton) {
                        event.preventDefault();
                        lastButton.focus();
                    } else if (!event.shiftKey && document.activeElement === lastButton) {
                        event.preventDefault();
                        firstButton.focus();
                    }
                });

                document.addEventListener('visibilitychange', update);
                window.addEventListener('pageshow', update);

                update();
                timer = window.setInterval(update, 1000);

                window.addEventListener('pagehide', () => {
                    if (timer !== null) {
                        window.clearInterval(timer);
                    }
                }, { once: true });
            })();
        </script>
    @endif
@endauth
