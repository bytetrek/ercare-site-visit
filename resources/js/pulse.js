/*
 * Live updates. The Alpine component x-data="pulse" sits on the layout's <body>.
 *
 * Every 10 seconds it asks GET /pulse whether anything changed. The answer has a version for
 * each facility the user can see (the time it last changed, in milliseconds) and the user's
 * unread notification count, e.g.
 *     { "now": 1767000000000, "facilities": { "1": 1767000000123 }, "unread": 3 }
 *
 * When a version or the unread count changed, it sends the Livewire event "pulse-changed".
 * Lists and the notification bell listen to that event and render again. Every 60 seconds
 * it sends the event anyway, as a safety net.
 *
 * When /pulse can't be reached twice in a row, the sidebar shows "Stale" with a Reconnect
 * button (resources/views/components/pulse.blade.php). The next answer clears it.
 *
 * /pulse gets no cookies, so asking never keeps a session alive. The address is signed and
 * works for 15 minutes; the notification bell prints a fresh one on every render
 * (data-pulse-url), and ask() reads it from the page each time.
 */

const ASK_EVERY_MS = 10000;
const SAFETY_REFRESH_MS = 60000;

// "Stale" shows after this many failed answers in a row.
const FAILURES_BEFORE_STALE = 2;

export default function pulse() {
    return {
        stale: false,
        failures: 0,
        lastEventAt: Date.now(),

        // The facility versions and unread count from the previous answer.
        lastVersions: null,
        lastUnread: 0,

        // True after a 403 made us ask Livewire for a new URL, so we only do that once.
        askedForNewUrl: false,

        askTimer: null,

        init() {
            this.ask();

            this.askTimer = setInterval(() => {
                this.ask();
            }, ASK_EVERY_MS);
        },

        destroy() {
            clearInterval(this.askTimer);
        },

        async ask() {
            // The notification bell's hidden element with the newest pulse URL.
            const bell = document.querySelector('[data-pulse-url]');

            if (bell === null) {
                return;
            }

            // Before the first answer, compare with the unread count the page was rendered with.
            if (this.lastVersions === null) {
                this.lastUnread = Number(bell.dataset.pulseUnread);
            }

            let response;

            try {
                response = await fetch(bell.dataset.pulseUrl, { credentials: 'omit', cache: 'no-store' });
            } catch {
                // No network.
                this.handleFailure(0);

                return;
            }

            if (! response.ok) {
                this.handleFailure(response.status);

                return;
            }

            const answer = await response.json();

            this.handleAnswer(answer);
        },

        handleAnswer(answer) {
            this.failures = 0;
            this.stale = false;
            this.askedForNewUrl = false;

            const changed = this.hasChanged(answer);
            const safetyRefreshIsDue = Date.now() - this.lastEventAt >= SAFETY_REFRESH_MS;

            this.lastVersions = answer.facilities;
            this.lastUnread = answer.unread;

            if (changed || safetyRefreshIsDue) {
                this.sendEvent();
            }
        },

        // Did a facility or the unread count change since the previous answer?
        hasChanged(answer) {
            if (answer.unread !== this.lastUnread) {
                return true;
            }

            for (const facilityId in answer.facilities) {
                const version = answer.facilities[facilityId];

                if (this.lastVersions === null) {
                    // The first answer: did the facility change after this page was rendered?
                    if (version >= this.renderedAt()) {
                        return true;
                    }
                } else if (version !== this.lastVersions[facilityId]) {
                    return true;
                }
            }

            return false;
        },

        /*
         * When the page was rendered, rounded down to the whole second. The database keeps
         * whole seconds, so a change in the same second as the render counts as a change.
         */
        renderedAt() {
            const settings = document.querySelector('[data-pulse]');
            const renderedAt = Number(settings.dataset.pulseRenderedAt);

            return Math.floor(renderedAt / 1000) * 1000;
        },

        /*
         * 403: the URL ran out (e.g. the computer slept for more than 15 minutes). One
         * "pulse-changed" makes the bell render again with a new URL. If the session is gone
         * too, that request gets a 419 and the page reloads (resources/js/app.js).
         * Anything else is a failure: two in a row and the sidebar says "Stale".
         */
        handleFailure(status) {
            if (status === 403 && ! this.askedForNewUrl) {
                this.askedForNewUrl = true;
                this.sendEvent();

                return;
            }

            this.failures = this.failures + 1;

            if (this.failures >= FAILURES_BEFORE_STALE) {
                this.stale = true;
            }
        },

        sendEvent() {
            this.lastEventAt = Date.now();
            window.Livewire.dispatch('pulse-changed');
        },

        // The "Reconnect" button: ask again right now.
        reconnect() {
            this.ask();
        },
    };
}
