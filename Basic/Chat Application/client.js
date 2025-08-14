const loginScreen = document.getElementById('login-screen');
const chatScreen = document.getElementById('chat-screen');
const usernameInput = document.getElementById('username-input');
const joinChatBtn = document.getElementById('join-chat-btn');
const authError = document.getElementById('auth-error');

const roomList = document.getElementById('room-list');
const onlineUsersList = document.getElementById('online-users-list');
const newRoomInput = document.getElementById('new-room-input');
const createRoomBtn = document.getElementById('create-room-btn');
const currentRoomName = document.getElementById('current-room-name');
const messagesDiv = document.getElementById('messages');
const messageText = document.getElementById('message-text');
const sendMessageBtn = document.getElementById('send-message-btn');

const mainChat = document.querySelector('.main-chat');
const sidebar = document.querySelector('.sidebar');
// No specific back button in generic design, but we'll use a conceptual one for mobile flow

const privateChatModal = document.getElementById('private-chat-modal');
const privateChatHeader = document.getElementById('private-chat-header');
const privateMessagesDiv = document.getElementById('private-messages');
const privateMessageInput = document.getElementById('private-message-input');
const sendPrivateMessageBtn = document.getElementById('send-private-message-btn');
const closePrivateChatBtn = document.getElementById('close-private-chat-btn');

let ws;
let username = '';
let currentRoom = '';
let currentPrivateChatUser = '';

// Store private message history for each user
const privateChatHistory = new Map(); // Map<username, Array<{ username: string, message: string, timestamp: string, fromSelf: boolean }>>

function showScreen(screenId) {
    document.querySelectorAll('.screen').forEach(screen => {
        screen.classList.remove('active');
    });
    document.getElementById(screenId).classList.add('active');
}

function connectWebSocket() {
    ws = new WebSocket(`ws://localhost:3000`); // Connect to the WebSocket server

    ws.onopen = () => {
        console.log('Connected to WebSocket server');
    };

    ws.onmessage = event => {
        const data = JSON.parse(event.data);

        switch (data.type) {
            case 'auth_success':
                username = data.username;
                showScreen('chat-screen');
                // On mobile, ensure sidebar is visible initially
                if (window.innerWidth <= 768) {
                    sidebar.classList.add('active');
                    mainChat.classList.add('hidden-on-mobile');
                }
                break;
            case 'auth_error':
                authError.textContent = data.message;
                break;
            case 'room_list':
                updateRoomList(data.rooms);
                break;
            case 'users_list':
                updateOnlineUsersList(data.users);
                break;
            case 'room_error':
                alert(data.message);
                break;
            case 'join_success':
                currentRoom = data.room;
                currentRoomName.textContent = `Room: ${currentRoom}`;
                messagesDiv.innerHTML = ''; // Clear messages when joining a new room
                // Highlight active room in sidebar
                document.querySelectorAll('#room-list li').forEach(li => {
                    li.classList.remove('active');
                    if (li.textContent === currentRoom) {
                        li.classList.add('active');
                    }
                });
                // On mobile, hide sidebar and show main chat
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                    mainChat.classList.remove('hidden-on-mobile');
                }
                break;
            case 'chat_history':
                data.messages.forEach(msg => displayMessage(msg, messagesDiv));
                break;
            case 'message':
                displayMessage(data, messagesDiv);
                break;
            case 'user_joined':
                displaySystemMessage(`${data.username} has joined the room.`, messagesDiv);
                break;
            case 'user_left':
                displaySystemMessage(`${data.username} has left the room.`, messagesDiv);
                break;
            case 'message_error':
                alert(data.message);
                break;
            case 'private_message':
                handlePrivateMessage(data);
                break;
            case 'private_message_error':
                alert(data.message);
                break;
        }
    };

    ws.onclose = () => {
        console.log('Disconnected from WebSocket server');
        // Optionally, try to reconnect or show a message to the user
    };

    ws.onerror = error => {
        console.error('WebSocket error:', error);
        authError.textContent = 'Could not connect to chat server. Please try again later.';
        showScreen('login-screen');
    };
}

function updateRoomList(rooms) {
    roomList.innerHTML = '';
    rooms.forEach(room => {
        const li = document.createElement('li');
        li.textContent = room;
        li.addEventListener('click', () => joinRoom(room));
        roomList.appendChild(li);
    });
}

function updateOnlineUsersList(users) {
    onlineUsersList.innerHTML = '';
    users.forEach(user => {
        if (user !== username) { // Don't list self
            const li = document.createElement('li');
            li.textContent = user;
            li.addEventListener('click', () => startPrivateChat(user));
            onlineUsersList.appendChild(li);
        }
    });
}

function displayMessage(msg, targetDiv) {
    const messageElement = document.createElement('div');
    messageElement.classList.add('message');

    if (msg.username === username || msg.fromSelf) {
        messageElement.classList.add('my-message');
    }

    const usernameSpan = document.createElement('span');
    usernameSpan.classList.add('username');
    usernameSpan.textContent = msg.username;

    const textParagraph = document.createElement('p');
    // Basic text formatting
    let formattedText = msg.message;
    // Bold: **text**
    formattedText = formattedText.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    // Italics: *text*
    formattedText = formattedText.replace(/\*(.*?)\*/g, '<em>$1</em>');
    // Links: [text](url)
    formattedText = formattedText.replace(/\[(.*?)\]\((.*?)\)/g, '<a href="$2" target="_blank">$1</a>');
    textParagraph.innerHTML = formattedText;

    const timestampSpan = document.createElement('span');
    timestampSpan.classList.add('timestamp');
    timestampSpan.textContent = msg.timestamp;

    messageElement.appendChild(usernameSpan);
    messageElement.appendChild(textParagraph);
    messageElement.appendChild(timestampSpan);

    targetDiv.appendChild(messageElement);
    targetDiv.scrollTop = targetDiv.scrollHeight; // Auto-scroll to bottom
}

function displaySystemMessage(text, targetDiv) {
    const systemMessageElement = document.createElement('div');
    systemMessageElement.classList.add('message', 'system-message');
    systemMessageElement.textContent = text;
    targetDiv.appendChild(systemMessageElement);
    targetDiv.scrollTop = targetDiv.scrollHeight;
}

function sendMessage() {
    const text = messageText.value.trim();
    if (text && currentRoom) {
        ws.send(JSON.stringify({ type: 'message', text: text }));
        messageText.value = '';
    } else if (!currentRoom) {
        alert('Please join a room first.');
    }
}

function createRoom() {
    const roomName = newRoomInput.value.trim();
    if (roomName) {
        ws.send(JSON.stringify({ type: 'create_room', roomName: roomName }));
        newRoomInput.value = '';
    }
}

function joinRoom(roomName) {
    if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: 'join_room', roomName: roomName }));
    } else {
        alert('WebSocket not connected. Please refresh the page.');
    }
}

function startPrivateChat(targetUsername) {
    currentPrivateChatUser = targetUsername;
    privateChatHeader.textContent = `Chat with ${targetUsername}`;
    privateMessagesDiv.innerHTML = ''; // Clear previous private messages

    // Load history for this private chat
    if (privateChatHistory.has(targetUsername)) {
        privateChatHistory.get(targetUsername).forEach(msg => displayMessage(msg, privateMessagesDiv));
    }

    privateChatModal.style.display = 'block';
    privateMessageInput.focus();

    // On mobile, hide main chat when private chat is active
    if (window.innerWidth <= 768) {
        mainChat.classList.add('hidden-on-mobile');
    }
}

function sendPrivateMessage() {
    const text = privateMessageInput.value.trim();
    if (text && currentPrivateChatUser) {
        ws.send(JSON.stringify({ type: 'private_message', targetUsername: currentPrivateChatUser, text: text }));
        privateMessageInput.value = '';
    } else if (!currentPrivateChatUser) {
        alert('No user selected for private chat.');
    }
}

function handlePrivateMessage(data) {
    const sender = data.username;
    const target = data.targetUsername; // This will be the current user's username if they are the recipient
    const isFromSelf = data.fromSelf; // True if this message was sent by the current user

    let chatPartner = sender;
    if (isFromSelf) {
        chatPartner = target; // If from self, the partner is the target
    }

    if (!privateChatHistory.has(chatPartner)) {
        privateChatHistory.set(chatPartner, []);
    }

    privateChatHistory.get(chatPartner).push({ ...data, fromSelf: isFromSelf });

    // If the private chat modal is open for this user, display the message
    if (privateChatModal.style.display === 'block' && currentPrivateChatUser === chatPartner) {
        displayMessage({ ...data, username: sender, fromSelf: isFromSelf }, privateMessagesDiv);
    } else if (!isFromSelf) {
        // Optional: Add a notification for new private message if chat is not open
        alert(`New private message from ${sender}: ${data.message}`);
    }
}

// Event Listeners
joinChatBtn.addEventListener('click', () => {
    const user = usernameInput.value.trim();
    if (user) {
        connectWebSocket();
        // Send authentication request after WebSocket connection is established
        ws.onopen = () => {
            ws.send(JSON.stringify({ type: 'auth', username: user }));
        };
    } else {
        authError.textContent = 'Username cannot be empty.';
    }
});

createRoomBtn.addEventListener('click', createRoom);
sendMessageBtn.addEventListener('click', sendMessage);
sendPrivateMessageBtn.addEventListener('click', sendPrivateMessage);

closePrivateChatBtn.addEventListener('click', () => {
    privateChatModal.style.display = 'none';
    currentPrivateChatUser = '';
    // On mobile, show main chat again
    if (window.innerWidth <= 768) {
        mainChat.classList.remove('hidden-on-mobile');
    }
});

messageText.addEventListener('keypress', (e) => {
    console.log('Enter key pressed in messageText');
    if (e.key === 'Enter') {
        sendMessage();
    }
});

newRoomInput.addEventListener('keypress', (e) => {
    console.log('Enter key pressed in newRoomInput');
    if (e.key === 'Enter') {
        createRoom();
    }
});

usernameInput.addEventListener('keypress', (e) => {
    console.log('Enter key pressed in usernameInput');
    if (e.key === 'Enter') {
        const user = usernameInput.value.trim();
        console.log('Username input value:', user);
        if (user) {
            connectWebSocket();
            ws.onopen = () => {
                ws.send(JSON.stringify({ type: 'auth', username: user }));
            };
        } else {
            authError.textContent = 'Username cannot be empty.';
        }
    }
});

privateMessageInput.addEventListener('keypress', (e) => {
    console.log('Enter key pressed in privateMessageInput');
    if (e.key === 'Enter') {
        sendPrivateMessage();
    }
});

// Initial screen display
showScreen('login-screen');

// Handle initial mobile view (show sidebar by default)
if (window.innerWidth <= 768) {
    sidebar.classList.add('active');
    mainChat.classList.add('hidden-on-mobile');
}
