const startedAt = Date.now();
let sent = false;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function sendDuration() {
    if (sent) {
        return;
    }

    const seconds = Math.max(1, Math.round((Date.now() - startedAt) / 1000));
    if (seconds < 3) {
        return;
    }

    sent = true;

    fetch('/traffic/ping', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({ seconds }),
        keepalive: true,
        credentials: 'same-origin',
    }).catch(() => {});
}

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
        sendDuration();
    }
});

window.addEventListener('pagehide', sendDuration);