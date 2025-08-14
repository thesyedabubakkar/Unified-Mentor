const express = require('express');
const http = require('http');
const WebSocket = require('ws');

const app = express();
const server = http.createServer(app);
const wss = new WebSocket.Server({ server });

const PORT = process.env.PORT || 3000;

// Serve static files from the current directory
app.use(express.static(__dirname));

// Store active users and their WebSocket connections
const onlineUsers = new Map(); // Map<username, WebSocket>
// Store user details (username, room) associated with each WebSocket
const userDetails = new Map(); // Map<WebSocket, { username: string, room: string }>
// Store chat rooms and their messages
const chatRooms = new Map(); // Map<string, Array<{ username: string, message: string, timestamp: string, type: string }>>

function broadcastOnlineUsers() {
    const usersList = Array.from(onlineUsers.keys());
    wss.clients.forEach(client => {
        if (client.readyState === WebSocket.OPEN && userDetails.has(client)) {
            client.send(JSON.stringify({ type: 'users_list', users: usersList }));
        }
    });
}

wss.on('connection', ws => {
    console.log('Client connected');

    ws.on('message', message => {
        const data = JSON.parse(message);

        switch (data.type) {
            case 'auth':
                // Handle user authentication (username selection)
                if (data.username && !onlineUsers.has(data.username)) {
                    onlineUsers.set(data.username, ws);
                    userDetails.set(ws, { username: data.username, room: '' });
                    ws.send(JSON.stringify({ type: 'auth_success', username: data.username }));
                    console.log(`User ${data.username} authenticated.`);
                    // Send current chat rooms to the new user
                    ws.send(JSON.stringify({ type: 'room_list', rooms: Array.from(chatRooms.keys()) }));
                    broadcastOnlineUsers(); // Notify all clients about new user
                } else {
                    ws.send(JSON.stringify({ type: 'auth_error', message: 'Username already taken or invalid.' }));
                }
                break;

            case 'create_room':
                const creator = userDetails.get(ws);
                if (creator && data.roomName && !chatRooms.has(data.roomName)) {
                    chatRooms.set(data.roomName, []);
                    // Notify all authenticated users about the new room
                    wss.clients.forEach(client => {
                        if (client.readyState === WebSocket.OPEN && userDetails.has(client)) {
                            client.send(JSON.stringify({ type: 'room_list', rooms: Array.from(chatRooms.keys()) }));
                        }
                    });
                    console.log(`Room ${data.roomName} created by ${creator.username}.`);
                } else {
                    ws.send(JSON.stringify({ type: 'room_error', message: 'Room already exists or invalid name.' }));
                }
                break;

            case 'join_room':
                const user = userDetails.get(ws);
                if (user && data.roomName && chatRooms.has(data.roomName)) {
                    user.room = data.roomName;
                    ws.send(JSON.stringify({ type: 'join_success', room: data.roomName }));
                    // Send chat history for the joined room
                    ws.send(JSON.stringify({ type: 'chat_history', messages: chatRooms.get(data.roomName) }));
                    // Notify others in the room about the new user
                    wss.clients.forEach(client => {
                        if (client !== ws && client.readyState === WebSocket.OPEN && userDetails.get(client)?.room === data.roomName) {
                            client.send(JSON.stringify({ type: 'user_joined', username: user.username }));
                        }
                    });
                    console.log(`${user.username} joined room ${data.roomName}.`);
                } else {
                    ws.send(JSON.stringify({ type: 'room_error', message: 'Room does not exist or not authenticated.' }));
                }
                break;

            case 'message':
                const sender = userDetails.get(ws);
                if (sender && sender.room && data.text) {
                    const timestamp = new Date().toLocaleTimeString();
                    const message = { username: sender.username, message: data.text, timestamp: timestamp, type: 'room_message' };
                    chatRooms.get(sender.room).push(message);

                    // Broadcast message to all clients in the same room
                    wss.clients.forEach(client => {
                        if (client.readyState === WebSocket.OPEN && userDetails.get(client)?.room === sender.room) {
                            client.send(JSON.stringify({ type: 'message', ...message }));
                        }
                    });
                    console.log(`Message from ${sender.username} in ${sender.room}: ${data.text}`);
                } else {
                    ws.send(JSON.stringify({ type: 'message_error', message: 'Not in a room or empty message.' }));
                }
                break;

            case 'private_message':
                const privateSender = userDetails.get(ws);
                const targetUserWs = onlineUsers.get(data.targetUsername);

                if (privateSender && data.targetUsername && data.text && targetUserWs && targetUserWs.readyState === WebSocket.OPEN) {
                    const timestamp = new Date().toLocaleTimeString();
                    const privateMsg = { 
                        username: privateSender.username, 
                        message: data.text, 
                        timestamp: timestamp, 
                        type: 'private_message',
                        targetUsername: data.targetUsername // Include target for client-side handling
                    };
                    // Send to sender (for their own chat history view)
                    ws.send(JSON.stringify({ type: 'private_message', ...privateMsg, fromSelf: true }));
                    // Send to recipient
                    targetUserWs.send(JSON.stringify({ type: 'private_message', ...privateMsg }));
                    console.log(`Private message from ${privateSender.username} to ${data.targetUsername}: ${data.text}`);
                } else {
                    ws.send(JSON.stringify({ type: 'private_message_error', message: `User ${data.targetUsername} is not online or message is empty.` }));
                }
                break;
        }
    });

    ws.on('close', () => {
        const user = userDetails.get(ws);
        if (user) {
            console.log(`Client ${user.username} disconnected`);
            // Remove from online users and user details maps
            onlineUsers.delete(user.username);
            userDetails.delete(ws);

            // Notify others in the room about the user leaving
            if (user.room) {
                wss.clients.forEach(client => {
                    if (client !== ws && client.readyState === WebSocket.OPEN && userDetails.get(client)?.room === user.room) {
                        client.send(JSON.stringify({ type: 'user_left', username: user.username }));
                    }
                });
            }
            broadcastOnlineUsers(); // Notify all clients about user leaving
        }
    });

    ws.on('error', error => {
        console.error('WebSocket error:', error);
    });
});

server.listen(PORT, () => {
    console.log(`Server listening on port ${PORT}`);
});