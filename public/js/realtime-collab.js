/**
 * Dadhen Mandiri — Real-Time Collaboration Engine (Laravel Echo + Reverb)
 *
 * Provides:
 * - Singleton Echo client initialization with automatic reconnect handling
 * - Global Livewire X-Socket-ID header injection so server broadcasts use ->toOthers()
 * - Presence channel subscriptions for Analisa, Payroll, and Uang Makan
 * - Debounced live-typing whispers (~140ms) to avoid WebSocket flooding
 * - Throttled bottom-right toast notifications & active editor tracking
 */
(function (window) {
    'use strict';

    if (window.DadhenRealtime) {
        return;
    }

    const tabId = 'tab_' + Math.random().toString(36).slice(2, 10) + '_' + Date.now().toString(36);
    const channels = new Map();
    const statusListeners = new Set();
    const toastDedupe = new Map();
    let echoInstance = null;
    let connectionState = 'idle'; // idle | connecting | connected | reconnecting | unavailable | failed | offline
    let livewireHooked = false;

    function getConfig() {
        return window.__REVERB_CONFIG__ || null;
    }

    function setConnectionState(nextState) {
        if (connectionState === nextState) {
            return;
        }
        connectionState = nextState;
        statusListeners.forEach(function (fn) {
            try {
                fn(connectionState, getSocketId());
            } catch (e) {
                console.warn('[Realtime] status listener error', e);
            }
        });
        window.dispatchEvent(new CustomEvent('realtime-connection-changed', {
            detail: { state: connectionState, socketId: getSocketId() }
        }));
    }

    function resolveEchoConstructor() {
        if (typeof window.__DadhenEchoCtor === 'function') {
            return window.__DadhenEchoCtor;
        }
        if (typeof window.Echo === 'function') {
            window.__DadhenEchoCtor = window.Echo;
            return window.__DadhenEchoCtor;
        }
        if (window.Echo && typeof window.Echo.default === 'function') {
            window.__DadhenEchoCtor = window.Echo.default;
            return window.__DadhenEchoCtor;
        }
        return null;
    }

    // echo.iife.js exposes a module namespace object ({ default: Echo }) on window.Echo,
    // while Livewire's built-in request hook calls window.Echo.socketId() directly.
    // Ensure window.Echo.socketId is always callable even before Echo connects or when offline.
    resolveEchoConstructor();
    if (window.Echo && typeof window.Echo.socketId !== 'function') {
        window.Echo.socketId = function () {
            return getSocketId();
        };
    }

    function ensureEcho() {
        if (echoInstance) {
            return echoInstance;
        }

        const cfg = getConfig();
        if (!cfg || !cfg.key) {
            setConnectionState('offline');
            return null;
        }

        const EchoCtor = resolveEchoConstructor();
        if (!EchoCtor || typeof window.Pusher === 'undefined') {
            setConnectionState('offline');
            return null;
        }

        try {
            setConnectionState('connecting');
            const scheme = String(cfg.scheme || 'http').toLowerCase();
            const useTLS = scheme === 'https';
            const port = Number(cfg.port || (useTLS ? 443 : 8080));

            echoInstance = new EchoCtor({
                broadcaster: 'reverb',
                key: cfg.key,
                wsHost: cfg.host || window.location.hostname || 'localhost',
                wsPort: useTLS ? (Number(cfg.wsPort) || 80) : port,
                wssPort: useTLS ? port : (Number(cfg.wssPort) || 443),
                forceTLS: useTLS,
                enabledTransports: ['ws', 'wss'],
                disableStats: true,
                authEndpoint: cfg.authEndpoint || '/broadcasting/auth',
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json',
                    },
                },
            });
            window.Echo = echoInstance;

            const conn = echoInstance.connector && echoInstance.connector.pusher
                ? echoInstance.connector.pusher.connection
                : null;

            if (conn && typeof conn.bind === 'function') {
                conn.bind('connected', function () {
                    setConnectionState('connected');
                });
                conn.bind('connecting', function () {
                    setConnectionState('reconnecting');
                });
                conn.bind('unavailable', function () {
                    setConnectionState('unavailable');
                });
                conn.bind('disconnected', function () {
                    setConnectionState('reconnecting');
                });
                conn.bind('failed', function () {
                    setConnectionState('failed');
                });
                conn.bind('error', function () {
                    if (connectionState === 'idle' || connectionState === 'connecting') {
                        setConnectionState('unavailable');
                    }
                });

                if (conn.state === 'connected') {
                    setConnectionState('connected');
                }
            }
        } catch (err) {
            console.warn('[Realtime] Echo init failed, falling back cleanly:', err);
            setConnectionState('offline');
            echoInstance = null;
        }

        return echoInstance;
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function getSocketId() {
        const echo = echoInstance;
        if (!echo || typeof echo.socketId !== 'function') {
            return null;
        }
        try {
            return echo.socketId() || null;
        } catch (e) {
            return null;
        }
    }

    function registerLivewireSocketHeader() {
        if (livewireHooked || typeof window.Livewire === 'undefined' || typeof window.Livewire.hook !== 'function') {
            return;
        }
        livewireHooked = true;
        window.Livewire.hook('request', function (payload) {
            const sid = getSocketId();
            if (sid && payload && payload.options) {
                payload.options.headers = Object.assign({}, payload.options.headers || {}, {
                    'X-Socket-ID': sid,
                });
            }
        });
    }

    document.addEventListener('livewire:init', registerLivewireSocketHeader);
    if (typeof window.Livewire !== 'undefined') {
        registerLivewireSocketHeader();
    }

    window.addEventListener('online', function () {
        const conn = echoInstance && echoInstance.connector && echoInstance.connector.pusher
            ? echoInstance.connector.pusher.connection
            : null;
        if (conn && conn.state !== 'connected' && typeof conn.connect === 'function') {
            setConnectionState('reconnecting');
            try {
                conn.connect();
            } catch (e) {}
        }
    });

    window.addEventListener('offline', function () {
        setConnectionState('offline');
    });

    function notify(message, type, dedupeKey, ttlMs) {
        if (!message) {
            return;
        }
        const key = dedupeKey || (String(type || 'info') + ':' + message);
        const ttl = Number(ttlMs || 2200);
        const now = Date.now();
        const prev = toastDedupe.get(key) || 0;
        if (now - prev < ttl) {
            return;
        }
        toastDedupe.set(key, now);

        window.dispatchEvent(new CustomEvent('toast', {
            detail: {
                message: message,
                type: type || 'info',
            }
        }));
    }

    function getCurrentUser() {
        const cfg = getConfig();
        return (cfg && cfg.user) ? cfg.user : { id: null, name: 'Rekan Tim', role: 'team' };
    }

    /**
     * Join a Laravel Echo presence channel with uniform typing, presence, and event bindings.
     *
     * @param {string} channelName - e.g. "analisa.sheet.12"
     * @param {object} handlers
     */
    function join(channelName, handlers) {
        const cb = handlers || {};
        const echo = ensureEcho();
        if (!echo || !channelName) {
            return {
                channelName: channelName,
                tabId: tabId,
                whisper: function () {},
                whisperDebounced: function () {},
                leave: function () {},
            };
        }

        // Leave previous subscription with same name so Livewire remounts stay leak-free
        leave(channelName);

        const whisperTimers = new Map();
        const entry = {
            channelName: channelName,
            tabId: tabId,
            members: [],
            channel: null,
            whisper: function (eventName, data) {
                if (!entry.channel || typeof entry.channel.whisper !== 'function') {
                    return;
                }
                try {
                    const user = getCurrentUser();
                    entry.channel.whisper(eventName, Object.assign({
                        tab_id: tabId,
                        user_id: user.id,
                        user_name: user.name,
                        user_role: user.role,
                        sent_at: Date.now(),
                    }, data || {}));
                } catch (e) {
                    // Connection might be temporarily unavailable; stay silent.
                }
            },
            whisperDebounced: function (key, eventName, data, delayMs) {
                const delay = typeof delayMs === 'number' ? delayMs : 140;
                const existing = whisperTimers.get(key);
                if (existing) {
                    clearTimeout(existing);
                }
                whisperTimers.set(key, setTimeout(function () {
                    whisperTimers.delete(key);
                    entry.whisper(eventName, data);
                }, delay));
            },
            leave: function () {
                whisperTimers.forEach(function (t) { clearTimeout(t); });
                whisperTimers.clear();
                leave(channelName);
            },
        };

        try {
            const channel = echo.join(channelName);
            entry.channel = channel;
            channels.set(channelName, entry);

            channel.here(function (members) {
                entry.members = Array.isArray(members) ? members : [];
                if (typeof cb.onHere === 'function') {
                    cb.onHere(entry.members);
                }
            });

            channel.joining(function (member) {
                if (!entry.members.some(function (m) { return Number(m.id) === Number(member.id); })) {
                    entry.members = entry.members.concat([member]);
                }
                if (typeof cb.onJoining === 'function') {
                    cb.onJoining(member, entry.members);
                }
            });

            channel.leaving(function (member) {
                entry.members = entry.members.filter(function (m) {
                    return Number(m.id) !== Number(member.id);
                });
                if (typeof cb.onLeaving === 'function') {
                    cb.onLeaving(member, entry.members);
                }
            });

            if (typeof cb.onError === 'function' || typeof channel.error === 'function') {
                channel.error(function (err) {
                    if (typeof cb.onError === 'function') {
                        cb.onError(err);
                    }
                });
            }

            // Custom whisper listeners
            if (cb.whispers && typeof cb.whispers === 'object') {
                Object.keys(cb.whispers).forEach(function (whisperEvent) {
                    const fn = cb.whispers[whisperEvent];
                    if (typeof fn === 'function') {
                        channel.listenForWhisper(whisperEvent, function (payload) {
                            if (payload && payload.tab_id === tabId) {
                                return;
                            }
                            fn(payload);
                        });
                    }
                });
            }

            // Custom broadcast listeners (event names like '.AnalisaCellSaved')
            if (cb.events && typeof cb.events === 'object') {
                Object.keys(cb.events).forEach(function (eventName) {
                    const fn = cb.events[eventName];
                    if (typeof fn === 'function') {
                        channel.listen(eventName, function (payload) {
                            fn(payload);
                        });
                    }
                });
            }
        } catch (err) {
            console.warn('[Realtime] failed joining channel', channelName, err);
        }

        return entry;
    }

    function leave(channelName) {
        if (!channelName) {
            return;
        }
        channels.delete(channelName);
        if (echoInstance && typeof echoInstance.leave === 'function') {
            try {
                echoInstance.leave(channelName);
            } catch (e) {}
        }
    }

    function onStatusChange(fn) {
        if (typeof fn !== 'function') {
            return function () {};
        }
        statusListeners.add(fn);
        try {
            fn(connectionState, getSocketId());
        } catch (e) {}
        return function () {
            statusListeners.delete(fn);
        };
    }

    window.DadhenRealtime = {
        tabId: tabId,
        ensureEcho: ensureEcho,
        socketId: getSocketId,
        getState: function () { return connectionState; },
        onStatusChange: onStatusChange,
        join: join,
        leave: leave,
        notify: notify,
        getCurrentUser: getCurrentUser,
        headers: function (extra) {
            const headers = Object.assign({
                'X-CSRF-TOKEN': getCsrfToken(),
            }, extra || {});
            const sid = getSocketId();
            if (sid) {
                headers['X-Socket-ID'] = sid;
            }
            return headers;
        },
    };
})(window);
