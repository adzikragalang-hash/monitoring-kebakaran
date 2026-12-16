<script>
    (() => {
        const channelName = 'monitoring-kebakaran:data-changed';
        const storageKey = `${channelName}:event`;
        let channel = null;
        let lastMessage = '';
        let reloadScheduled = false;

        const refreshForMessage = message => {
            if (typeof message !== 'string' || !message || message === lastMessage || reloadScheduled) return;
            lastMessage = message;
            reloadScheduled = true;
            window.location.reload();
        };

        try {
            if ('BroadcastChannel' in window) {
                channel = new BroadcastChannel(channelName);
                channel.addEventListener('message', event => refreshForMessage(event.data));
            }
        } catch (error) {
            console.error('Sinkronisasi perubahan pengaturan lintas tab gagal diinisialisasi.', error);
        }

        window.addEventListener('storage', event => {
            if (event.key === storageKey) refreshForMessage(event.newValue);
        });
        window.addEventListener('monitoring-data-changed', () => {
            const message = `${Date.now()}-${Math.random().toString(36).slice(2)}`;
            if (channel) {
                try {
                    channel.postMessage(message);
                    return;
                } catch (error) {
                    console.error('Perubahan pengaturan gagal dikirim ke tab lain melalui BroadcastChannel.', error);
                }
            }

            try {
                localStorage.setItem(storageKey, message);
            } catch (error) {
                console.error('Perubahan pengaturan gagal dikirim ke tab lain melalui penyimpanan browser.', error);
            }
        });
        window.addEventListener('pagehide', () => channel?.close(), { once: true });
    })();
</script>
