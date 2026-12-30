import pulse from './pulse';

// Live updates: <body x-data="pulse"> on the app layout (resources/js/pulse.js).
function registerPulse() {
    window.Alpine.data('pulse', pulse);
}

document.addEventListener('alpine:init', registerPulse);

/*
 * When a page sits open long enough for its session to expire, Livewire gets a 419 and
 * shows a blocking "This page has expired" dialog. Reload the page instead: the user
 * lands on the sign-in page.
 */
function reloadWhenSessionExpires() {
    window.Livewire.interceptRequest((request) => {
        request.onError((error) => {
            if (error.response.status === 419) {
                error.preventDefault();
                window.location.reload();
            }
        });
    });
}

document.addEventListener('livewire:init', reloadWhenSessionExpires);
