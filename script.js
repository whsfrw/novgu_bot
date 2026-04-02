document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.getElementById('chatMessages');
    const userInput = document.getElementById('userInput');
    const sendBtn = document.getElementById('sendBtn');

    // Отправка сообщения
    function sendMessage() {
        const message = userInput.value.trim();
        if (!message) return;

        // Добавляем сообщение пользователя
        addMessage(message, 'user');
        userInput.value = '';
        
        // Показываем индикатор набора
        const typingId = showTypingIndicator();
        
        // Отправляем запрос на сервер
        fetch('backend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'query=' + encodeURIComponent(message)
        })
        .then(response => response.json())
        .then(data => {
            // Убираем индикатор набора
            removeTypingIndicator(typingId);
            // Добавляем ответ бота
            addMessage(data.response, 'bot');
        })
        .catch(error => {
            removeTypingIndicator(typingId);
            addMessage('Извините, произошла ошибка. Пожалуйста, попробуйте позже.', 'bot');
            console.error('Error:', error);
        });
    }

    // Добавление сообщения в чат
    function addMessage(text, sender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}-message`;
        
        const time = new Date().toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
        
        messageDiv.innerHTML = `
            <div class="message-content">${escapeHtml(text)}</div>
            <div class="message-time">${time}</div>
        `;
        
        chatMessages.appendChild(messageDiv);
        scrollToBottom();
    }
    
    // Показ индикатора "печатает"
    function showTypingIndicator() {
        const id = 'typing-' + Date.now();
        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot-message';
        typingDiv.id = id;
        typingDiv.innerHTML = `
            <div class="message-content typing-indicator">
                <span>●</span><span>●</span><span>●</span>
            </div>
        `;
        chatMessages.appendChild(typingDiv);
        scrollToBottom();
        return id;
    }
    
    // Удаление индикатора
    function removeTypingIndicator(id) {
        const element = document.getElementById(id);
        if (element) element.remove();
    }
    
    // Прокрутка вниз
    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Экранирование HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Обработчики событий
    sendBtn.addEventListener('click', sendMessage);
    userInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
    
    // Быстрые вопросы
    document.querySelectorAll('.quick-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            userInput.value = this.textContent;
            sendMessage();
        });
    });
});