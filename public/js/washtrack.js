document.addEventListener('DOMContentLoaded', () => {
    const queueBoardContainer = document.getElementById('queue-board-container');
    const queueAlertBox = document.getElementById('queue-ajax-alert');
    const refreshQueueBtn = document.getElementById('refresh-queue-btn');
    const autoRefreshToggle = document.getElementById('queue-auto-refresh');

    const showQueueFeedback = (message, isError = false) => {
        if (!queueAlertBox) {
            return;
        }
        queueAlertBox.className = `alert ${isError ? 'alert-danger' : 'alert-success'} alert-dismissible fade show`;
        queueAlertBox.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                <i class="bi ${isError ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'}"></i>
                <span>${escapeHtml(message)}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        queueAlertBox.classList.remove('d-none');
    };

    const escapeHtml = (unsafe) => {
        return String(unsafe)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const refreshQueueBoard = async (showTimestamp = false) => {
        if (!queueBoardContainer) {
            return;
        }

        const url = queueBoardContainer.dataset.refreshUrl;
        if (!url) {
            return;
        }

        try {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            if (payload.html) {
                queueBoardContainer.innerHTML = payload.html;
                if (showTimestamp) {
                    const lastSync = document.getElementById('queue-last-sync');
                    if (lastSync) {
                        lastSync.textContent = `Updated ${new Date().toLocaleTimeString()}`;
                    }
                }
            }
        } catch (error) {
            console.error('Failed to refresh queue board:', error);
        }
    };

    if (queueBoardContainer) {
        queueBoardContainer.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-queue-action]');
            if (!form) {
                return;
            }

            event.preventDefault();

            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
            }

            try {
                const formData = new FormData(form);
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const payload = await response.json();

                if (!response.ok) {
                    showQueueFeedback(payload.message || 'Unable to update queue stage.', true);
                    if (submitButton) {
                        submitButton.disabled = false;
                    }
                    return;
                }

                if (payload.html) {
                    queueBoardContainer.innerHTML = payload.html;
                }
                if (payload.message) {
                    showQueueFeedback(payload.message, false);
                }

                const lastSync = document.getElementById('queue-last-sync');
                if (lastSync) {
                    lastSync.textContent = `Updated ${new Date().toLocaleTimeString()}`;
                }
            } catch (error) {
                console.error('Queue action failed, falling back to form submit:', error);
                form.submit();
            }
        });

        if (refreshQueueBtn) {
            refreshQueueBtn.addEventListener('click', () => {
                refreshQueueBoard(true);
            });
        }

        let autoRefreshInterval = null;
        const startPolling = () => {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }
            autoRefreshInterval = setInterval(() => {
                refreshQueueBoard(true);
            }, 15000);
        };

        if (autoRefreshToggle) {
            if (autoRefreshToggle.checked) {
                startPolling();
            }
            autoRefreshToggle.addEventListener('change', () => {
                if (autoRefreshToggle.checked) {
                    startPolling();
                } else if (autoRefreshInterval) {
                    clearInterval(autoRefreshInterval);
                    autoRefreshInterval = null;
                }
            });
        }
    }
});
