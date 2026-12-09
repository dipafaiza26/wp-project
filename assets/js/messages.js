document.addEventListener('DOMContentLoaded', function () {

    const messageBox = document.getElementById('messageBox');
    const messageForm = document.getElementById('messageForm');
    const messageInput = document.getElementById('messageInput');
    const loadingIndicator = document.getElementById('loadingIndicator');
    const messageStatus = document.getElementById('messageStatus');

    if (!messageBox || !messageForm || !messageInput) {
        return;
    }

    const fetchUrl = messageBox.dataset.fetchUrl;
    const sendUrl = messageBox.dataset.sendUrl;
    const receiverId = messageBox.dataset.receiverId;
    const userId = messageBox.dataset.userId;
    const csrfToken = messageBox.dataset.csrfToken;

    let isSending = false;

    function showLoading(show) {
        if (loadingIndicator) {
            loadingIndicator.classList.toggle('d-none', !show);
        }
    }

    function showStatus(message, type) {
        if (!messageStatus) return;

        messageStatus.textContent = message;
        messageStatus.className =
            'alert alert-' + type + ' mt-2 mb-0';

        messageStatus.style.display = 'block';
    }

    function hideStatus() {
        if (messageStatus) {
            messageStatus.style.display = 'none';
        }
    }

    async function getJSON(response) {

        const contentType =
            response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            const text = await response.text();

            console.error('Unexpected server response:', text);

            throw new Error(
                'Server returned HTML instead of JSON. Check API URL or PHP error.'
            );
        }

        return await response.json();
    }

    async function loadMessages(showLoader = false) {

        if (showLoader) {
            showLoading(true);
        }

        try {

            const response = await fetch(
                fetchUrl + '?with=' + encodeURIComponent(receiverId),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                }
            );

            const result = await getJSON(response);

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Unable to load messages.'
                );
            }

            renderMessages(result.messages || []);

            return true;

        } catch (error) {

            console.error('Fetch error:', error);

            if (showLoader) {
                showStatus(error.message, 'danger');
            }

            return false;

        } finally {

            if (showLoader) {
                showLoading(false);
            }
        }
    }

    function renderMessages(messages) {

        messageBox.innerHTML = '';

        if (messages.length === 0) {

            const emptyMessage = document.createElement('p');

            emptyMessage.className =
                'text-center text-muted mt-5';

            emptyMessage.textContent =
                'No messages yet. Start a conversation!';

            messageBox.appendChild(emptyMessage);

            return;
        }

        messages.forEach(function (msg) {

            const isSent =
                Number(msg.sender_id) === Number(userId);

            const bubble = document.createElement('div');

            bubble.className = isSent ? 'sent' : 'received';

            const sender = document.createElement('strong');

            sender.textContent = msg.sender_name;

            const text = document.createElement('p');

            text.className = 'mb-1';
            text.textContent = msg.message_text;

            const time = document.createElement('small');

            time.className = 'text-muted';
            time.textContent = msg.created_at;

            if (isSent) {

                time.textContent +=
                    Number(msg.is_read) === 1
                        ? ' ✓✓ Read'
                        : ' ✓ Sent';
            }

            bubble.appendChild(sender);
            bubble.appendChild(document.createElement('br'));
            bubble.appendChild(text);
            bubble.appendChild(time);

            if (isSent) {

                const actions = document.createElement('div');

                actions.className = 'mt-2';

                // Edit button
                const editLink = document.createElement('a');

                editLink.href =
                    'messages.php?with=' +
                    encodeURIComponent(receiverId) +
                    '&edit=' +
                    encodeURIComponent(msg.message_id);

                editLink.className =
                    'btn btn-sm btn-warning me-1';

                editLink.textContent = 'Edit';

                actions.appendChild(editLink);

                // Delete form
                const deleteForm = document.createElement('form');

                deleteForm.method = 'POST';
                deleteForm.className = 'd-inline';

                deleteForm.onsubmit = function () {

                    return confirm(
                        'Are you sure you want to delete this message?'
                    );
                };

                const fields = {
                    csrf_token: csrfToken,
                    action: 'delete',
                    message_id: msg.message_id,
                    receiver_id: receiverId
                };

                Object.keys(fields).forEach(function (key) {

                    const input = document.createElement('input');

                    input.type = 'hidden';
                    input.name = key;
                    input.value = fields[key];

                    deleteForm.appendChild(input);
                });

                const deleteButton =
                    document.createElement('button');

                deleteButton.type = 'submit';
                deleteButton.className =
                    'btn btn-sm btn-danger';

                deleteButton.textContent = 'Delete';

                deleteForm.appendChild(deleteButton);

                actions.appendChild(deleteForm);

                bubble.appendChild(actions);
            }

            messageBox.appendChild(bubble);

        });

        messageBox.scrollTop = messageBox.scrollHeight;
    }

    // Send message using Fetch API
    messageForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (isSending) return;

        const message = messageInput.value.trim();

        if (message === '') {

            showStatus('Please enter a message.', 'warning');
            return;
        }

        if (message.length > 10000) {

            showStatus('Message is too long.', 'warning');
            return;
        }

        isSending = true;

        hideStatus();

        const sendButton =
            messageForm.querySelector('button[type="submit"]');

        if (sendButton) {
            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';
        }

        showLoading(true);

        try {

            const response = await fetch(sendUrl, {

                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'Accept': 'application/json'
                },

                body: JSON.stringify({
                    receiver_id: receiverId,
                    message_text: message
                })

            });

            const result = await getJSON(response);

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Message could not be sent.'
                );
            }

            messageInput.value = '';

            const loaded = await loadMessages(false);

            if (loaded) {

                showStatus(
                    'Message sent successfully!',
                    'success'
                );

            } else {

                showStatus(
                    'Message sent, but conversation could not be refreshed.',
                    'warning'
                );
            }

        } catch (error) {

            console.error('Send error:', error);

            showStatus(error.message, 'danger');

        } finally {

            isSending = false;

            showLoading(false);

            if (sendButton) {
                sendButton.disabled = false;
                sendButton.textContent = 'Send';
            }
        }

    });

    // Initial message loading
    loadMessages(true);

    // Auto refresh every 5 seconds
    setInterval(function () {

        if (!isSending && !document.hidden) {
            loadMessages(false);
        }

    }, 5000);

});