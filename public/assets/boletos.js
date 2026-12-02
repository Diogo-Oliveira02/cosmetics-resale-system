(() => {
    const button = document.getElementById('enableBillNotifications');
    const payload = document.getElementById('brandBillNotifications');
    if (!button || !payload) return;

    const items = JSON.parse(payload.textContent || '[]');
    const ENABLED_KEY = 'mf_bill_notifications_enabled';

    if (!('Notification' in window)) {
        button.disabled = true;
        button.textContent = 'Navegador sem suporte';
        return;
    }

    const updateButtonState = () => {
        const isEnabled = localStorage.getItem(ENABLED_KEY) === '1';

        if (Notification.permission === 'granted' && isEnabled) {
            button.textContent = 'Notificações ativadas';
            button.disabled = true; // Opcional: evita novos cliques se já estiver ativo
        } else if (Notification.permission === 'denied') {
            button.textContent = 'Notificações bloqueadas';
        }
    };

    const notify = () => {
        const isEnabled = localStorage.getItem(ENABLED_KEY) === '1';
        if (Notification.permission !== 'granted' || !isEnabled) return;

        const day = new Date().toISOString().slice(0, 10);
        items.forEach(item => {
            const key = 'mf_bill_notice_' + day + '_' + item.id;
            if (!localStorage.getItem(key)) {
                new Notification(item.title, {
                    body: item.body,
                    tag: 'bill-' + item.id
                });
                localStorage.setItem(key, '1');
            }
        });
    };

    button.addEventListener('click', async () => {
        const permission = await Notification.requestPermission();
        if (permission === 'granted') {
            localStorage.setItem(ENABLED_KEY, '1');
            updateButtonState();
            notify();
        } else {
            localStorage.removeItem(ENABLED_KEY);
            button.textContent = 'Permissão não concedida';
        }
    });

    // Ao carregar a página, verifica o que já estava salvo
    updateButtonState();
    notify();
})();
