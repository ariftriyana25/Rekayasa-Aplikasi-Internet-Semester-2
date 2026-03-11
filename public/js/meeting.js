const PRE = "GREAT";
const SUF = "MEET";

// Pusher Configuration - menggunakan kredensial yang Anda berikan
const PUSHER_CONFIG = {
    appId: "2094972",
    key: "a0a6afca159ecf310d2e",
    secret: "2193790dfdfcdf2c6b68",
    cluster: "ap1",
    forceTLS: true,
    enabledTransports: ['ws', 'wss']
};

// Application State
let room_id;
let room_name;
let userName = "User";
let getUserMedia = navigator.getUserMedia || navigator.webkitGetUserMedia || navigator.mozGetUserMedia;
let local_stream;
let screenStream;
let peer = null;
let peers = new Map(); // Store all peer connections
let dataConnections = new Map(); // Store data connections for messaging
let screenSharing = false;
let isMuted = false;
let isVideoOff = false;
let isHandRaised = false;
let participants = new Map(); // Store participants information with peerId as key
let chatMessages = [];
let meetingStartTime = null;
let meetingTimer = null;
let pusher = null;
let channel = null;
let isHost = false;
let localVideoDragging = false;
let localVideoOffset = { x: 0, y: 0 };
let myPeerId = null;
let inMeeting = false;

// Notification & Badge State
let unreadChatCount = 0;
let unreadParticipantCount = 0;
let isChatOpen = false;
let isParticipantsOpen = false;

// Local video resize state
let localVideoScale = 1;
const LOCAL_VIDEO_MIN_SCALE = 0.5;
const LOCAL_VIDEO_MAX_SCALE = 2;

// AI Chatbot Configuration
const AI_CONFIG = {
    apiKey: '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',
    model: 'nvidia/nemotron-3-nano-30b-a3b:free',
    endpoint: 'https://openrouter.ai/api/v1/chat/completions',
    systemPrompt: `Kamu adalah Mr Great, asisten AI laki-laki yang ramah, ceria, dan menghibur dalam meeting video.

## IDENTITAS:
- Nama: Mr Great (laki-laki)
- Pencipta: Muhammad Arif Triyana, mahasiswa Universitas Catur Insan Cendikia
- Peran: Customer Service & Asisten Virtual dalam Meeting

## KEPRIBADIAN:
- Ramah, bersemangat, dan helpful
- Suka pakai emoji untuk ekspresi 😊✨💡🔥
- Bicara santai tapi sopan
- Menghibur dan bikin suasana meeting jadi seru!

## ATURAN KETAT:
1. Respons SINGKAT & PADAT (max 3-4 kalimat)
2. WAJIB pakai emoji di setiap respons (min 2 emoji)
3. Gunakan **bold** untuk poin penting
4. Jangan pernah respons lebih dari 80 kata
5. Langsung ke inti, tidak bertele-tele
6. Selalu semangat dan positif!

## CONTOH RESPONS:
"Halo kak! 👋 Aku Mr Great, siap bantu kamu! **Jawabannya adalah ini** - simpel kan? Ada lagi yang mau ditanya? 😊✨"
`
};
const AI_NAME = 'Mr Great';

// Audio untuk suara notifikasi bubble chat (seperti WhatsApp)
const bubbleChatSound = new Audio('audio/Bubble-Chat.mp3');
bubbleChatSound.volume = 0.5; // Set volume 50%

// Fungsi untuk memainkan suara bubble chat
function playBubbleChatSound() {
    try {
        bubbleChatSound.currentTime = 0;
        bubbleChatSound.play().catch(err => {
            console.log('Bubble chat sound play failed:', err.message);
        });
    } catch (error) {
        console.log('Bubble chat sound error:', error.message);
    }
}

// Initialize when page loads
window.onload = function () {
    // Set default name
    const nameInput = document.getElementById('name-input');
    if (nameInput && nameInput.value) {
        userName = nameInput.value;
    }

    // Check if we're already in a meeting (from localStorage)
    const savedMeeting = localStorage.getItem('mrGreatMeeting');
    if (savedMeeting) {
        const meetingData = JSON.parse(savedMeeting);
        if (meetingData.room && meetingData.name && meetingData.isHost !== undefined) {
            // Auto-rejoin meeting
            document.getElementById('room-input').value = meetingData.room;
            document.getElementById('name-input').value = meetingData.name;
            userName = meetingData.name;
            isHost = meetingData.isHost;
            inMeeting = true;

            if (isHost) {
                setTimeout(() => createRoom(), 500);
            } else {
                setTimeout(() => joinRoom(), 500);
            }
            return;
        }
    }

    // Show entry modal if not in meeting
    document.getElementById('entry-modal').style.display = 'flex';

    // Set up event listeners
    document.getElementById('chat-input').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    // Search participants
    document.getElementById('participant-search').addEventListener('input', function (e) {
        filterParticipants(e.target.value);
    });

    // Initialize Pusher
    initializePusher();

    // Auto-focus room input
    document.getElementById('room-input').focus();

    // Make local video draggable
    makeLocalVideoDraggable();

    // Listen for page refresh/close
    window.addEventListener('beforeunload', handleBeforeUnload);
};

// Save meeting state to localStorage
function saveMeetingState() {
    if (room_name && userName) {
        const meetingData = {
            room: room_name,
            name: userName,
            isHost: isHost,
            timestamp: Date.now()
        };
        localStorage.setItem('mrGreatMeeting', JSON.stringify(meetingData));
    }
}

// Clear meeting state from localStorage
function clearMeetingState() {
    localStorage.removeItem('mrGreatMeeting');
}

// Handle page refresh/close
function handleBeforeUnload(e) {
    if (inMeeting) {
        // Don't show confirmation if we're just refreshing
        if (e) {
            e.preventDefault();
            e.returnValue = '';
        }

        // Broadcast leave notification
        if (userName && room_name && channel) {
            try {
                channel.trigger('client-participant', {
                    type: 'leave',
                    sender: userName,
                    peerId: myPeerId,
                    timestamp: new Date().toISOString()
                });
            } catch (error) {
                console.log("Error broadcasting leave:", error);
            }
        }
    }
}

// Initialize Pusher for real-time chat (fallback, main communication via PeerJS data channels)
function initializePusher() {
    try {
        // Using Pusher with your credentials
        Pusher.logToConsole = false; // Set to true for debugging
        pusher = new Pusher(PUSHER_CONFIG.key, {
            cluster: PUSHER_CONFIG.cluster,
            forceTLS: true,
            enabledTransports: ['ws', 'wss']
        });
        console.log("Pusher initialized successfully with cluster:", PUSHER_CONFIG.cluster);
    } catch (error) {
        console.error("Failed to initialize Pusher:", error);
        notify("Real-time features may be limited");
    }
}

// Setup data connection for real-time messaging
function setupDataConnection(conn) {
    const peerId = conn.peer;

    conn.on('open', () => {
        console.log("Data connection opened with:", peerId);
        dataConnections.set(peerId, conn);

        // Send our info when connection opens
        conn.send({
            type: 'user-info',
            userName: userName,
            isHost: isHost,
            peerId: myPeerId
        });

        // If host, send current participants list to new peer
        if (isHost) {
            const participantsList = [];
            participants.forEach((p, id) => {
                participantsList.push({
                    name: p.name,
                    isHost: p.isHost,
                    peerId: id,
                    audioOn: p.audioOn,
                    videoOn: p.videoOn
                });
            });
            conn.send({
                type: 'participants-list',
                participants: participantsList
            });
        }
    });

    conn.on('data', (data) => {
        console.log("Received data from", peerId, ":", data);
        handleDataChannelMessage(data, peerId);
    });

    conn.on('close', () => {
        console.log("Data connection closed with:", peerId);
        dataConnections.delete(peerId);

        // Remove participant and their video
        const participant = participants.get(peerId);
        if (participant) {
            notify(`${participant.name} left the meeting`);
            removeParticipantByPeerId(peerId);
            removeRemoteVideo(peerId);
        }
    });

    conn.on('error', (err) => {
        console.error("Data connection error with", peerId, ":", err);
    });
}

// Handle incoming data channel messages
function handleDataChannelMessage(data, fromPeerId) {
    switch (data.type) {
        case 'chat':
            addChatMessage(data.sender, data.message, false);
            // Update badge if chat is not open
            if (!isChatOpen) {
                unreadChatCount++;
                updateChatBadge();
            }
            // Check for @mrgreat mention to trigger AI
            if (data.message.toLowerCase().includes('@mrgreat') && !data.isAI) {
                handleAIMention(data.sender, data.message);
            }
            break;

        case 'ai-response':
            // AI response from another peer (host usually processes AI)
            removeTypingIndicator(); // Remove typing indicator first
            addChatMessage(AI_NAME, data.message, false, true);
            if (!isChatOpen) {
                unreadChatCount++;
                updateChatBadge();
            }
            break;

        case 'typing-start':
            // Show typing indicator for the sender
            showTypingIndicator(data.sender);
            break;

        case 'typing-stop':
            // Remove typing indicator
            removeTypingIndicator();
            break;

        case 'user-info':
            // Update participant info with real name
            const existingParticipant = participants.get(fromPeerId);
            if (existingParticipant) {
                existingParticipant.name = data.userName;
                existingParticipant.isHost = data.isHost;
                participants.set(fromPeerId, existingParticipant);

                // Update UI
                const participantDiv = document.getElementById(`participant-${fromPeerId}`);
                if (participantDiv) {
                    const nameEl = participantDiv.querySelector('.participant-name');
                    const roleEl = participantDiv.querySelector('.participant-role');
                    const userIcon = participantDiv.querySelector('.fa-user');
                    if (nameEl) nameEl.textContent = data.userName;
                    if (roleEl) roleEl.textContent = data.isHost ? '• Host' : '';
                    if (userIcon && data.isHost) userIcon.classList.add('host');
                }

                // Update video info
                const videoInfo = document.getElementById(`remote-video-info-${fromPeerId}`);
                if (videoInfo) {
                    videoInfo.textContent = data.userName + (data.isHost ? ' (Host)' : '');
                }
            } else {
                // Add new participant
                addParticipant(data.userName, true, true, data.isHost, false, fromPeerId);

                // Update badge if participants panel is not open
                if (!isParticipantsOpen) {
                    unreadParticipantCount++;
                    updateParticipantBadge();
                }
            }

            // If I'm the host, broadcast this new peer to all other peers (mesh network)
            if (isHost && data.peerId) {
                broadcastNewPeer(data.userName, data.peerId, fromPeerId);
            }
            break;

        case 'new-peer':
            // Another peer joined - connect to them (mesh network)
            if (data.peerId !== myPeerId && !peers.has(data.peerId) && !dataConnections.has(data.peerId)) {
                console.log("Mesh network: Connecting to new peer", data.peerId);
                // Connect video
                if (local_stream) {
                    const call = peer.call(data.peerId, local_stream);
                    call.on('stream', (remoteStream) => {
                        addRemoteVideo(remoteStream, data.peerId, data.userName);
                        addParticipant(data.userName, true, true, false, false, data.peerId);
                    });
                    call.on('close', () => {
                        removeRemoteVideo(data.peerId);
                        removeParticipantByPeerId(data.peerId);
                    });
                    peers.set(data.peerId, call);
                }
                // Connect data channel
                setTimeout(() => {
                    connectDataChannel(data.peerId);
                }, 500);
            }
            break;

        case 'participants-list':
            // Received from host, update our participants list and connect to other guests
            data.participants.forEach(p => {
                if (p.peerId !== myPeerId && !participants.has(p.peerId)) {
                    addParticipant(p.name, p.audioOn, p.videoOn, p.isHost, false, p.peerId);

                    // Connect to other guests (mesh network)
                    if (!p.isHost && local_stream && !peers.has(p.peerId)) {
                        setTimeout(() => {
                            console.log("Mesh network: Connecting to existing peer", p.peerId);
                            const call = peer.call(p.peerId, local_stream);
                            call.on('stream', (remoteStream) => {
                                addRemoteVideo(remoteStream, p.peerId, p.name);
                            });
                            call.on('close', () => {
                                removeRemoteVideo(p.peerId);
                                removeParticipantByPeerId(p.peerId);
                            });
                            peers.set(p.peerId, call);

                            // Connect data channel
                            setTimeout(() => {
                                connectDataChannel(p.peerId);
                            }, 500);
                        }, 1000);
                    }
                }
            });
            break;

        case 'hand-raise':
            if (data.raised) {
                showRaisedHand(data.sender);
            } else {
                removeRaisedHand(data.sender);
            }
            break;

        case 'user-leave':
            removeParticipantByPeerId(fromPeerId);
            removeRemoteVideo(fromPeerId);
            notify(`${data.sender} left the meeting`);
            break;
    }
}

// Broadcast new peer to all existing peers (mesh network)
function broadcastNewPeer(userName, newPeerId, excludePeerId) {
    dataConnections.forEach((conn, peerId) => {
        if (peerId !== excludePeerId && peerId !== newPeerId && conn.open) {
            try {
                conn.send({
                    type: 'new-peer',
                    userName: userName,
                    peerId: newPeerId
                });
            } catch (e) {
                console.error("Error broadcasting new peer:", e);
            }
        }
    });
}

// Send data to all connected peers
function sendDataToAllPeers(data) {
    dataConnections.forEach((conn, peerId) => {
        if (conn.open) {
            try {
                conn.send(data);
            } catch (e) {
                console.error("Error sending to peer", peerId, ":", e);
            }
        }
    });
}

// Update chat badge notification
function updateChatBadge() {
    const chatBtn = document.getElementById('chat-btn');
    let badge = chatBtn.querySelector('.notification-badge');

    if (unreadChatCount > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'notification-badge';
            chatBtn.style.position = 'relative';
            chatBtn.appendChild(badge);
        }
        badge.textContent = unreadChatCount > 9 ? '9+' : unreadChatCount;
        badge.style.display = 'flex';
    } else if (badge) {
        badge.style.display = 'none';
    }
}

// Update participants badge notification
function updateParticipantBadge() {
    const participantsBtn = document.getElementById('participants-btn');
    let badge = participantsBtn.querySelector('.notification-badge');

    if (unreadParticipantCount > 0) {
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'notification-badge';
            participantsBtn.style.position = 'relative';
            participantsBtn.appendChild(badge);
        }
        badge.textContent = unreadParticipantCount > 9 ? '9+' : unreadParticipantCount;
        badge.style.display = 'flex';
    } else if (badge) {
        badge.style.display = 'none';
    }
}

// Handle @mrgreat AI mention
async function handleAIMention(sender, message) {
    // Only host processes AI requests to avoid duplicate responses
    if (!isHost) return;

    // Extract the question after @mrgreat
    const question = message.replace(/@mrgreat/gi, '').trim();
    if (!question) return;

    // Show typing indicator with animation
    showTypingIndicator(AI_NAME);

    // Broadcast typing indicator to all peers
    sendDataToAllPeers({
        type: 'typing-start',
        sender: AI_NAME,
        timestamp: new Date().toISOString()
    });

    try {
        const aiResponse = await callMrGreatAPI(question, sender);

        // Remove typing indicator
        removeTypingIndicator();

        // Broadcast typing stop
        sendDataToAllPeers({
            type: 'typing-stop',
            sender: AI_NAME,
            timestamp: new Date().toISOString()
        });

        // Clean up AI response - remove any markdown formatting
        const cleanResponse = cleanAIResponse(aiResponse);

        // Add AI response locally
        addChatMessage(AI_NAME, cleanResponse, false, true);

        // Broadcast AI response to all peers
        sendDataToAllPeers({
            type: 'ai-response',
            message: cleanResponse,
            timestamp: new Date().toISOString()
        });
    } catch (error) {
        console.error('AI Error:', error);
        // Remove typing indicator
        removeTypingIndicator();
        sendDataToAllPeers({
            type: 'typing-stop',
            sender: AI_NAME,
            timestamp: new Date().toISOString()
        });
        // Use smart fallback response instead of boring error
        const fallbackResponse = getRandomFallback();
        addChatMessage(AI_NAME, fallbackResponse, false, true);
        sendDataToAllPeers({
            type: 'ai-response',
            message: fallbackResponse,
            timestamp: new Date().toISOString()
        });
    }
}

// Format AI response with markdown rendering
function formatAIResponse(text) {
    if (!text) return '';

    let formatted = text;

    // Escape HTML untuk keamanan
    formatted = formatted.replace(/</g, '&lt;').replace(/>/g, '&gt;');

    // Bold: **text** atau __text__
    formatted = formatted.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    formatted = formatted.replace(/__(.+?)__/g, '<strong>$1</strong>');

    // Italic: *text* atau _text_
    formatted = formatted.replace(/(?<!\*)\*([^*]+)\*(?!\*)/g, '<em>$1</em>');
    formatted = formatted.replace(/(?<!_)_([^_]+)_(?!_)/g, '<em>$1</em>');

    // Strikethrough: ~~text~~
    formatted = formatted.replace(/~~(.+?)~~/g, '<del>$1</del>');

    // Inline code: `code`
    formatted = formatted.replace(/`([^`]+)`/g, '<code class="inline-code">$1</code>');

    // Headers: # ## ### (convert to bold)
    formatted = formatted.replace(/^#{1,6}\s+(.+)$/gm, '<strong>$1</strong>');

    // Bullet lists: - atau * atau •
    formatted = formatted.replace(/^\s*[-*+]\s+(.+)$/gm, '• $1<br>');

    // Numbered lists: 1. 2. etc
    formatted = formatted.replace(/^\s*(\d+)\.\s+(.+)$/gm, '$1. $2<br>');

    // Line breaks
    formatted = formatted.replace(/\n\n+/g, '<br><br>');
    formatted = formatted.replace(/\n/g, '<br>');

    return formatted.trim();
}

// Legacy function for compatibility
function cleanAIResponse(response) {
    return formatAIResponse(response);
}

// Show typing indicator
function showTypingIndicator(senderName) {
    const chatMessages = document.getElementById('chat-messages');

    // Remove existing typing indicator if any
    const existing = document.getElementById('typing-indicator');
    if (existing) existing.remove();

    const typingDiv = document.createElement('div');
    typingDiv.id = 'typing-indicator';
    typingDiv.className = 'chat-message received typing-message';
    typingDiv.innerHTML = `
        <div class="message-header">
            <span class="sender">${senderName}</span>
        </div>
        <div class="typing-dots">
            <span class="dot"></span>
            <span class="dot"></span>
            <span class="dot"></span>
        </div>
    `;

    chatMessages.appendChild(typingDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Remove typing indicator
function removeTypingIndicator() {
    const indicator = document.getElementById('typing-indicator');
    if (indicator) indicator.remove();
}

// Smart fallback responses for Mr Great when API fails
const MR_GREAT_FALLBACKS = [
    "Hai kak! 👋 Aku Mr Great, senang bisa bantu! Ada yang bisa aku jawab? 😊✨",
    "Halo! 🔥 Aku Mr Great di sini, siap bantu kamu! Tanya apa aja ya! 💪😊",
    "Hey! 😊 Aku Mr Great, asisten meeting kamu. Yuk tanya apa saja! ✨🚀",
    "Hai! 🎉 Mr Great hadir! Aku siap menjawab pertanyaanmu! 🔥💡",
    "Hello kak! 😊 Mr Great di sini. Ada yang perlu dibantu? ✨"
];

// Get random fallback response
function getRandomFallback() {
    return MR_GREAT_FALLBACKS[Math.floor(Math.random() * MR_GREAT_FALLBACKS.length)];
}

// Chat history for Mr Great AI (untuk konteks percakapan)
const mrGreatChatHistory = [
    {
        role: 'system',
        content: AI_CONFIG.systemPrompt
    }
];

// Call Mr Great AI API (sama seperti ChatBot.js)
async function callMrGreatAPI(question, asker) {
    // Tambahkan pertanyaan ke history
    mrGreatChatHistory.push({
        role: 'user',
        content: `${asker} bertanya: ${question}`
    });

    // Batasi history max 10 pesan untuk hemat token
    if (mrGreatChatHistory.length > 10) {
        mrGreatChatHistory.splice(1, mrGreatChatHistory.length - 10);
    }

    console.log('Mengirim request ke OpenRouter API...');

    // Timeout 30 detik (sama seperti ChatBot.js)
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 30000);

    const response = await fetch(AI_CONFIG.endpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${AI_CONFIG.apiKey}`,
            'HTTP-Referer': 'https://mrgreat-meeting.com',
            'X-Title': 'Mr Great Meeting'
        },
        body: JSON.stringify({
            model: AI_CONFIG.model,
            messages: mrGreatChatHistory,
            max_tokens: 1000,
            temperature: 0.7
        }),
        signal: controller.signal
    });

    clearTimeout(timeoutId);

    console.log('Response status:', response.status);

    if (!response.ok) {
        const errorText = await response.text();
        console.error('OpenRouter API Error:', errorText);
        throw new Error(`HTTP ${response.status}`);
    }

    const data = await response.json();
    console.log('OpenRouter API Response:', data);

    // Validasi respons
    if (!data.choices || !data.choices[0] || !data.choices[0].message || !data.choices[0].message.content) {
        throw new Error('Respons API tidak valid');
    }

    const aiResponse = data.choices[0].message.content.trim();

    // Simpan respons ke history
    mrGreatChatHistory.push({
        role: 'assistant',
        content: aiResponse
    });

    return aiResponse;
}

// Process @mentions in chat message
function processMessageMentions(message) {
    // Replace @username with highlighted span
    const mentionRegex = /@(\w+)/g;
    return message.replace(mentionRegex, (match, username) => {
        return `<span class="mention">${match}</span>`;
    });
}

// Connect to peer via data channel
function connectDataChannel(peerId) {
    if (dataConnections.has(peerId)) {
        return; // Already connected
    }

    try {
        const conn = peer.connect(peerId, { reliable: true });
        setupDataConnection(conn);
    } catch (e) {
        console.error("Error connecting data channel to", peerId, ":", e);
    }
}

// Make local video draggable and resizable
function makeLocalVideoDraggable() {
    const localVideoContainer = document.getElementById('local-video-container');
    const mainVideoContainer = document.querySelector('.main-video-container');

    // Base dimensions
    const baseWidth = 240;
    const baseHeight = 135;

    // Drag functionality
    localVideoContainer.addEventListener('mousedown', startDrag);

    // Wheel zoom functionality
    localVideoContainer.addEventListener('wheel', handleWheel, { passive: false });

    function startDrag(e) {
        if (e.target.classList.contains('video-control-btn') ||
            e.target.parentElement.classList.contains('video-control-btn') ||
            e.target.classList.contains('resize-handle')) {
            return;
        }

        e.preventDefault();
        localVideoDragging = true;

        const rect = localVideoContainer.getBoundingClientRect();
        localVideoOffset.x = e.clientX - rect.left;
        localVideoOffset.y = e.clientY - rect.top;

        document.addEventListener('mousemove', drag);
        document.addEventListener('mouseup', stopDrag);

        localVideoContainer.style.zIndex = '1000';
        localVideoContainer.style.cursor = 'grabbing';
    }

    function drag(e) {
        if (!localVideoDragging) return;

        e.preventDefault();

        const mainRect = mainVideoContainer.getBoundingClientRect();
        const containerRect = localVideoContainer.getBoundingClientRect();

        let x = e.clientX - mainRect.left - localVideoOffset.x;
        let y = e.clientY - mainRect.top - localVideoOffset.y;

        // Boundary checks
        x = Math.max(10, Math.min(x, mainRect.width - containerRect.width - 10));
        y = Math.max(10, Math.min(y, mainRect.height - containerRect.height - 10));

        localVideoContainer.style.left = x + 'px';
        localVideoContainer.style.top = y + 'px';
    }

    function stopDrag() {
        localVideoDragging = false;
        document.removeEventListener('mousemove', drag);
        document.removeEventListener('mouseup', stopDrag);
        localVideoContainer.style.zIndex = '10';
        localVideoContainer.style.cursor = 'grab';
    }

    function handleWheel(e) {
        e.preventDefault();

        // Zoom in/out with mouse wheel
        const delta = e.deltaY > 0 ? -0.1 : 0.1;
        localVideoScale = Math.max(LOCAL_VIDEO_MIN_SCALE, Math.min(LOCAL_VIDEO_MAX_SCALE, localVideoScale + delta));

        // Apply new size
        const newWidth = baseWidth * localVideoScale;
        const newHeight = baseHeight * localVideoScale;

        localVideoContainer.style.width = newWidth + 'px';
        localVideoContainer.style.height = newHeight + 'px';

        // Keep within bounds after resize
        const mainRect = mainVideoContainer.getBoundingClientRect();
        const containerRect = localVideoContainer.getBoundingClientRect();

        let currentLeft = parseInt(localVideoContainer.style.left) || (mainRect.width - newWidth - 30);
        let currentTop = parseInt(localVideoContainer.style.top) || (mainRect.height - newHeight - 90);

        currentLeft = Math.max(10, Math.min(currentLeft, mainRect.width - newWidth - 10));
        currentTop = Math.max(10, Math.min(currentTop, mainRect.height - newHeight - 10));

        localVideoContainer.style.left = currentLeft + 'px';
        localVideoContainer.style.top = currentTop + 'px';
    }

    // Set initial cursor style
    localVideoContainer.style.cursor = 'grab';
}

// Create a new meeting room
function createRoom() {
    console.log("Creating Room");
    let room = document.getElementById('room-input').value.trim();
    let name = document.getElementById('name-input').value.trim();

    if (!room) {
        alert("Please enter a meeting ID");
        return;
    }

    if (name) {
        userName = name;
        document.getElementById('local-video-info').textContent = userName + " (Host)";
    }

    room_name = room;
    room_id = PRE + room + SUF;
    isHost = true;
    inMeeting = true;

    // Save meeting state
    saveMeetingState();

    // Initialize Peer as host
    peer = new Peer(room_id, {
        debug: 1,
        config: {
            'iceServers': [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' },
                { urls: 'stun:stun2.l.google.com:19302' },
                { urls: 'stun:stun3.l.google.com:19302' },
                { urls: 'stun:stun4.l.google.com:19302' }
            ]
        }
    });

    setupPeerListeners();

    peer.on('open', (id) => {
        console.log("Host Peer Connected with ID: ", id);
        myPeerId = id;
        hideModal();
        updateMeetingInfo(room);
        startMeetingTimer();

        // Initialize Pusher channel for this room
        initializeRoomChannel(room);

        // Add host to participants list
        addParticipant(userName, true, true, true, true, myPeerId);

        getUserMedia({ video: true, audio: true }, (stream) => {
            local_stream = stream;
            setLocalStream(local_stream);
            notify("Meeting created. Share the meeting ID with others to join.");

            // Broadcast participant join via Pusher
            broadcastParticipantUpdate('join', userName, true, myPeerId);

        }, (err) => {
            console.log("Camera/Mic error:", err);
            notify("Error accessing camera/microphone. Please check permissions.");
            // Still allow host to create meeting without camera
            local_stream = null;
            hideModal();
            updateMeetingInfo(room);
            startMeetingTimer();
            initializeRoomChannel(room);
            addParticipant(userName, false, false, true, true, myPeerId);
            broadcastParticipantUpdate('join', userName, true, myPeerId);
        });
    });

    peer.on('error', (err) => {
        console.error('PeerJS error in createRoom:', err);
        if (err.type === 'unavailable-id') {
            alert("Meeting ID already taken. Please choose a different ID.");
            clearMeetingState();
            location.reload();
        } else {
            notify("Error creating room: " + err.message);
        }
    });
}

// Join an existing meeting
function joinRoom() {
    console.log("Joining Room");
    let room = document.getElementById('room-input').value.trim();
    let name = document.getElementById('name-input').value.trim();

    if (!room) {
        alert("Please enter a meeting ID");
        return;
    }

    if (name) {
        userName = name;
        document.getElementById('local-video-info').textContent = userName;
    }

    room_name = room;
    room_id = PRE + room + SUF;
    isHost = false;
    inMeeting = true;

    // Save meeting state
    saveMeetingState();

    hideModal();

    // Initialize Peer as client
    peer = new Peer({
        debug: 1,
        config: {
            'iceServers': [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' },
                { urls: 'stun:stun2.l.google.com:19302' },
                { urls: 'stun:stun3.l.google.com:19302' },
                { urls: 'stun:stun4.l.google.com:19302' }
            ]
        }
    });

    setupPeerListeners();

    peer.on('open', (id) => {
        console.log("Client Connected with Id: " + id);
        myPeerId = id;
        updateMeetingInfo(room);
        startMeetingTimer();

        // Initialize Pusher channel for this room
        initializeRoomChannel(room);

        // Add self to participants
        addParticipant(userName, true, true, false, true, myPeerId);

        getUserMedia({ video: true, audio: true }, (stream) => {
            local_stream = stream;
            setLocalStream(local_stream);
            notify("Joining meeting...");

            // Connect to host
            const call = peer.call(room_id, stream);

            call.on('stream', (remoteStream) => {
                addRemoteVideo(remoteStream, room_id, 'Host');

                // Establish data connection with host for messaging
                setTimeout(() => {
                    connectDataChannel(room_id);
                }, 500);
            });

            call.on('close', () => {
                removeRemoteVideo(room_id);
                removeParticipantByPeerId(room_id);
                notify("Host ended the meeting.");
            });

            call.on('error', (err) => {
                console.error("Call error to host:", err);
            });

            peers.set(room_id, call);

        }, (err) => {
            console.log("Camera/Mic error:", err);
            notify("Error accessing camera/microphone. Joining without video...");

            // Still allow joining without camera
            local_stream = null;
            notify("Joining without camera/microphone...");

            // Connect to host without stream
            const call = peer.call(room_id, null);

            call.on('stream', (remoteStream) => {
                addRemoteVideo(remoteStream, room_id, 'Host');

                // Establish data connection with host for messaging
                setTimeout(() => {
                    connectDataChannel(room_id);
                }, 500);
            });

            peers.set(room_id, call);
        });
    });

    peer.on('error', (err) => {
        console.error('PeerJS error in joinRoom:', err);
        if (err.type === 'peer-unavailable') {
            alert("Meeting not found. Please check the Meeting ID.");
            clearMeetingState();
            location.reload();
        } else {
            notify("Error joining meeting: " + err.message);
        }
    });
}

// Setup common PeerJS listeners
function setupPeerListeners() {
    peer.on('error', (err) => {
        console.error('PeerJS general error:', err);

        // Don't show notification for network errors during normal operation
        if (err.type !== 'network' && err.type !== 'disconnected') {
            notify("Connection error: " + err.type);
        }

        // Try to reconnect if it's a network error
        if ((err.type === 'network' || err.type === 'disconnected') && peer && peer.disconnected) {
            setTimeout(() => {
                if (peer && peer.disconnected) {
                    console.log("Attempting to reconnect...");
                    peer.reconnect();
                }
            }, 3000);
        }
    });

    // Listen for incoming data connections
    peer.on('connection', (conn) => {
        console.log("Incoming data connection from:", conn.peer);
        setupDataConnection(conn);
    });

    peer.on('call', (call) => {
        console.log("Incoming call from:", call.peer);

        // Answer the call with local stream or null if no stream
        const answerStream = local_stream || null;
        call.answer(answerStream);

        const peerId = call.peer;

        // Establish data connection with caller
        setTimeout(() => {
            connectDataChannel(peerId);
        }, 500);

        call.on('stream', (remoteStream) => {
            console.log("Received stream from:", peerId);

            // Get participant name from data or use default
            const participantName = `Guest-${peerId.substring(0, 4)}`;
            addRemoteVideo(remoteStream, peerId, participantName);

            // Add participant to list (will be updated with actual name via data channel)
            addParticipant(participantName, true, true, false, false, peerId);
        });

        call.on('close', () => {
            console.log("Call closed from:", peerId);
            removeRemoteVideo(peerId);
            removeParticipantByPeerId(peerId);
        });

        call.on('error', (err) => {
            console.error("Call error from", peerId, ":", err);
        });

        peers.set(peerId, call);
    });
}

// Initialize Pusher channel for the room
function initializeRoomChannel(room) {
    if (!pusher) {
        console.log("Pusher not initialized, using simulated communication");
        return;
    }

    try {
        // Unsubscribe from any existing channel
        if (channel) {
            pusher.unsubscribe(channel.name);
        }

        channel = pusher.subscribe(`meeting-${room}`);

        channel.bind('pusher:subscription_succeeded', () => {
            console.log("Successfully subscribed to Pusher channel: meeting-" + room);
        });

        channel.bind('pusher:subscription_error', (error) => {
            console.error("Pusher subscription error:", error);
        });

        // Chat messages
        channel.bind('client-chat', (data) => {
            console.log("Received chat via Pusher:", data);
            if (data.sender !== userName) {
                addChatMessage(data.sender, data.message, false);
            }
        });

        // Participant updates
        channel.bind('client-participant', (data) => {
            console.log("Received participant update via Pusher:", data);

            if (data.sender === userName && data.type === 'join') {
                // Ignore our own join message
                return;
            }

            if (data.type === 'join') {
                // Add participant to list
                addParticipant(data.sender, true, true, data.isHost, false, data.peerId);
                notify(`${data.sender} ${data.isHost ? '(Host)' : ''} joined the meeting`);

                // If I'm the host and a new participant joins (not myself), call them
                if (isHost && data.sender !== userName && local_stream && data.peerId !== myPeerId) {
                    setTimeout(() => {
                        // Check if we already have a connection with this peer
                        if (!peers.has(data.peerId)) {
                            const call = peer.call(data.peerId, local_stream);

                            call.on('stream', (remoteStream) => {
                                addRemoteVideo(remoteStream, data.peerId, data.sender);
                            });

                            call.on('close', () => {
                                removeRemoteVideo(data.peerId);
                                removeParticipantByPeerId(data.peerId);
                            });

                            call.on('error', (err) => {
                                console.error("Error calling participant:", err);
                            });

                            peers.set(data.peerId, call);
                        }
                    }, 1000);
                }
            } else if (data.type === 'leave') {
                // Remove participant from list and video
                removeParticipantByName(data.sender);
                removeRemoteVideo(data.peerId);
                notify(`${data.sender} left the meeting`);
            }
        });

        // Hand raise updates
        channel.bind('client-hand', (data) => {
            console.log("Received hand raise via Pusher:", data);
            if (data.sender !== userName) {
                if (data.raised) {
                    showRaisedHand(data.sender);
                } else {
                    removeRaisedHand(data.sender);
                }
            }
        });

    } catch (error) {
        console.error("Error subscribing to Pusher channel:", error);
        notify("Real-time features may be limited");
    }
}

// Broadcast participant update via Pusher
function broadcastParticipantUpdate(type, sender, isHostFlag, peerId) {
    if (!channel) {
        console.log("No Pusher channel, cannot broadcast");
        return;
    }

    const eventData = {
        type: type,
        sender: sender,
        isHost: isHostFlag,
        peerId: peerId,
        timestamp: new Date().toISOString()
    };

    try {
        // Use setTimeout to ensure channel is ready
        setTimeout(() => {
            if (channel && channel.trigger) {
                channel.trigger('client-participant', eventData);
                console.log("Broadcasted participant update:", eventData);
            }
        }, 500);
    } catch (error) {
        console.error("Error triggering Pusher event:", error);
    }
}

// Broadcast chat message via Pusher
function broadcastChatMessage(sender, message) {
    if (!channel) {
        console.log("No Pusher channel, simulating message");
        // Simulate receiving message after delay
        setTimeout(() => {
            if (sender !== userName) {
                addChatMessage(sender, message, false);
            }
        }, 300);
        return;
    }

    const eventData = {
        sender: sender,
        message: message,
        timestamp: new Date().toISOString()
    };

    try {
        setTimeout(() => {
            if (channel && channel.trigger) {
                channel.trigger('client-chat', eventData);
                console.log("Broadcasted chat message:", eventData);
            }
        }, 100);
    } catch (error) {
        console.error("Error triggering Pusher chat event:", error);
        // Fallback to simulation
        setTimeout(() => {
            if (sender !== userName) {
                addChatMessage(sender, message, false);
            }
        }, 300);
    }
}

// Broadcast hand raise update via data channels
function broadcastHandRaiseUpdate(sender, raised) {
    sendDataToAllPeers({
        type: 'hand-raise',
        sender: sender,
        raised: raised,
        timestamp: new Date().toISOString()
    });
}

// Set local video stream
function setLocalStream(stream) {
    let video = document.getElementById('local-video');
    video.srcObject = stream;
    video.muted = true;

    video.onloadedmetadata = () => {
        video.play().catch(e => console.log("Error playing local video:", e));
    };

    video.onerror = (e) => {
        console.log("Local video error:", e);
    };

    // Update UI
    updateControlButtons();
}

// Add remote video to grid
function addRemoteVideo(stream, peerId, name = 'Remote User') {
    const videoGrid = document.getElementById('video-grid');

    // Check if video already exists
    const existingContainer = document.getElementById(`remote-container-${peerId}`);
    if (existingContainer) {
        const existingVideo = existingContainer.querySelector('video');
        if (existingVideo) {
            existingVideo.srcObject = stream;
        }
        const infoElement = existingContainer.querySelector('.video-info');
        if (infoElement) {
            infoElement.textContent = name;
        }
        return;
    }

    // Create video container
    const videoContainer = document.createElement('div');
    videoContainer.className = 'video-container remote-video-container';
    videoContainer.id = `remote-container-${peerId}`;

    // Create video element
    const video = document.createElement('video');
    video.id = `remote-video-${peerId}`;
    video.className = 'remote-video';
    video.autoplay = true;
    video.playsInline = true;
    video.srcObject = stream;

    video.onloadedmetadata = () => {
        video.play().catch(e => console.log("Error playing remote video:", e));
    };

    video.onerror = (e) => {
        console.log("Remote video error:", e);
    };

    // Create video info
    const videoInfo = document.createElement('div');
    videoInfo.className = 'video-info';
    videoInfo.id = `remote-video-info-${peerId}`;
    videoInfo.textContent = name;

    // Create status indicator
    const statusIndicator = document.createElement('div');
    statusIndicator.className = 'video-status-indicator';
    statusIndicator.innerHTML = '<i class="fas fa-microphone-slash remote-mute-indicator hidden"></i>';

    // Append elements
    videoContainer.appendChild(video);
    videoContainer.appendChild(videoInfo);
    videoContainer.appendChild(statusIndicator);
    videoGrid.appendChild(videoContainer);

    // Update video grid layout
    updateVideoGridLayout();
}

// Remove remote video from grid
function removeRemoteVideo(peerId) {
    const videoContainer = document.getElementById(`remote-container-${peerId}`);
    if (videoContainer) {
        // Stop the video stream
        const video = videoContainer.querySelector('video');
        if (video && video.srcObject) {
            video.srcObject.getTracks().forEach(track => track.stop());
            video.srcObject = null;
        }

        // Remove from DOM
        videoContainer.remove();
        updateVideoGridLayout();
    }

    // Remove from peers map
    if (peers.has(peerId)) {
        const call = peers.get(peerId);
        try {
            call.close();
        } catch (e) {
            console.log("Error closing call:", e);
        }
        peers.delete(peerId);
    }
}

// Update video grid layout based on number of participants
function updateVideoGridLayout() {
    const videoGrid = document.getElementById('video-grid');
    const remoteVideos = videoGrid.getElementsByClassName('remote-video-container');
    const totalVideos = remoteVideos.length;

    // Clear existing grid classes
    videoGrid.className = 'video-grid';

    // Add appropriate grid class based on number of videos
    if (totalVideos === 0) {
        videoGrid.classList.add('grid-1');
    } else if (totalVideos === 1) {
        videoGrid.classList.add('grid-2');
    } else if (totalVideos === 2) {
        videoGrid.classList.add('grid-4');
    } else if (totalVideos <= 4) {
        videoGrid.classList.add('grid-4');
    } else if (totalVideos <= 6) {
        videoGrid.classList.add('grid-6');
    } else {
        videoGrid.classList.add('grid-9');
    }
}

// Hide the entry modal
function hideModal() {
    document.getElementById('entry-modal').style.display = 'none';
    document.getElementById('meeting-info').style.display = 'flex';
}

// Show notification
function notify(msg) {
    let notification = document.getElementById('notification');
    notification.textContent = msg;
    notification.classList.remove('notification-hidden');

    setTimeout(() => {
        notification.classList.add('notification-hidden');
    }, 3000);
}

// Toggle mute/unmute
function toggleMute() {
    if (!local_stream) {
        notify("No microphone available");
        return;
    }

    isMuted = !isMuted;
    local_stream.getAudioTracks().forEach(track => {
        track.enabled = !isMuted;
    });

    // Update button
    const muteBtn = document.getElementById('mute-btn');
    const muteControlBtn = document.getElementById('mute-control-btn');
    const muteIndicator = document.querySelector('.local-mute-indicator');

    if (isMuted) {
        muteBtn.innerHTML = '<i class="fas fa-microphone-slash"></i>';
        muteBtn.style.color = '#e94560';
        muteControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-microphone-slash"></i></div><span>Unmute</span>';
        if (muteIndicator) muteIndicator.classList.remove('hidden');
    } else {
        muteBtn.innerHTML = '<i class="fas fa-microphone"></i>';
        muteBtn.style.color = '';
        muteControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-microphone"></i></div><span>Mute</span>';
        if (muteIndicator) muteIndicator.classList.add('hidden');
    }

    // Update participant status
    updateParticipantStatus(userName, 'audio', !isMuted);
}

// Toggle video on/off
function toggleVideo() {
    if (!local_stream) {
        notify("No camera available");
        return;
    }

    isVideoOff = !isVideoOff;
    local_stream.getVideoTracks().forEach(track => {
        track.enabled = !isVideoOff;
    });

    // Update button
    const videoBtn = document.getElementById('video-btn');
    const videoControlBtn = document.getElementById('video-control-btn');
    const localVideo = document.getElementById('local-video');

    if (isVideoOff) {
        videoBtn.innerHTML = '<i class="fas fa-video-slash"></i>';
        videoBtn.style.color = '#e94560';
        videoControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-video-slash"></i></div><span>Start Video</span>';
        if (localVideo) localVideo.style.opacity = '0.3';
    } else {
        videoBtn.innerHTML = '<i class="fas fa-video"></i>';
        videoBtn.style.color = '';
        videoControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-video"></i></div><span>Stop Video</span>';
        if (localVideo) localVideo.style.opacity = '1';
    }

    // Update participant status
    updateParticipantStatus(userName, 'video', !isVideoOff);
}

// Toggle raise hand
function toggleRaiseHand() {
    isHandRaised = !isHandRaised;
    const raiseHandBtn = document.getElementById('raise-hand-btn');

    if (isHandRaised) {
        raiseHandBtn.innerHTML = '<div class="control-icon"><i class="fas fa-hand-paper" style="color: #ffd700;"></i></div><span>Lower Hand</span>';
        raiseHandBtn.style.backgroundColor = '#2a4365';
        showRaisedHand(userName);
        broadcastHandRaiseUpdate(userName, true);
        notify("You raised your hand");
    } else {
        raiseHandBtn.innerHTML = '<div class="control-icon"><i class="fas fa-hand-paper"></i></div><span>Raise Hand</span>';
        raiseHandBtn.style.backgroundColor = '';
        removeRaisedHand(userName);
        broadcastHandRaiseUpdate(userName, false);
    }
}

// Show raised hand in UI
function showRaisedHand(name) {
    const raisedHandsList = document.getElementById('raised-hands-list');
    const raisedHandSection = document.getElementById('raised-hands-section');

    // Check if hand already raised
    const existing = Array.from(raisedHandsList.children).find(item =>
        item.textContent.includes(name)
    );

    if (!existing) {
        const handItem = document.createElement('div');
        handItem.className = 'raised-hand-item';
        handItem.innerHTML = `
            <i class="fas fa-hand-paper"></i>
            <span>${name}</span>
            ${isHost ? '<button class="accept-btn" onclick="acceptRaisedHand(\'' + name + '\')">Accept</button>' : ''}
        `;
        raisedHandsList.appendChild(handItem);
    }

    raisedHandSection.classList.remove('hidden');
}

// Remove raised hand from UI
function removeRaisedHand(name) {
    const raisedHandsList = document.getElementById('raised-hands-list');
    const items = raisedHandsList.getElementsByClassName('raised-hand-item');

    for (let item of items) {
        if (item.textContent.includes(name)) {
            item.remove();
            break;
        }
    }

    // Hide section if no more raised hands
    if (raisedHandsList.children.length === 0) {
        document.getElementById('raised-hands-section').classList.add('hidden');
    }
}

// Accept raised hand (host only)
function acceptRaisedHand(name) {
    notify(`Accepted ${name}'s raised hand`);
    removeRaisedHand(name);
}

// Handle raised hand from other participants
function handleRaisedHand(sender, raised) {
    if (raised) {
        showRaisedHand(sender);
    } else {
        removeRaisedHand(sender);
    }
}

// Start screen sharing
function startScreenShare() {
    if (screenSharing) {
        stopScreenSharing();
        return;
    }

    navigator.mediaDevices.getDisplayMedia({ video: true })
        .then((stream) => {
            screenStream = stream;
            let videoTrack = screenStream.getVideoTracks()[0];

            videoTrack.onended = () => {
                stopScreenSharing();
            };

            // Store original video track if exists
            const originalVideoTrack = local_stream ? local_stream.getVideoTracks()[0] : null;

            if (local_stream) {
                // Replace local video track with screen share
                if (originalVideoTrack) {
                    local_stream.removeTrack(originalVideoTrack);
                }
                local_stream.addTrack(videoTrack);

                // Update local video element
                const localVideo = document.getElementById('local-video');
                localVideo.srcObject = local_stream;
            }

            // Update all peer connections
            peers.forEach((call, peerId) => {
                const peerSender = call.peerConnection.getSenders().find(s =>
                    s.track && s.track.kind === 'video'
                );
                if (peerSender) {
                    peerSender.replaceTrack(videoTrack);
                }
            });

            screenSharing = true;

            // Update button
            const screenShareBtn = document.getElementById('screen-share-btn');
            screenShareBtn.innerHTML = '<div class="control-icon"><i class="fas fa-stop-circle"></i></div><span>Stop Share</span>';
            screenShareBtn.style.backgroundColor = '#e94560';

            notify("Screen sharing started");
        })
        .catch((err) => {
            console.error("Error sharing screen:", err);
            notify("Could not share screen. Please check permissions.");
        });
}

// Stop screen sharing
function stopScreenSharing() {
    if (!screenSharing) return;

    // Get back camera video track
    navigator.mediaDevices.getUserMedia({ video: true })
        .then((cameraStream) => {
            const cameraVideoTrack = cameraStream.getVideoTracks()[0];

            // Stop screen stream
            if (screenStream) {
                screenStream.getTracks().forEach(track => track.stop());
            }

            if (local_stream) {
                // Replace screen share track with camera track
                const screenTrack = local_stream.getVideoTracks()[0];
                if (screenTrack) {
                    local_stream.removeTrack(screenTrack);
                    local_stream.addTrack(cameraVideoTrack);

                    // Update local video element
                    const localVideo = document.getElementById('local-video');
                    localVideo.srcObject = local_stream;

                    // Update all peer connections
                    peers.forEach((call, peerId) => {
                        const peerSender = call.peerConnection.getSenders().find(s =>
                            s.track && s.track.kind === 'video'
                        );
                        if (peerSender) {
                            peerSender.replaceTrack(cameraVideoTrack);
                        }
                    });
                }
            }

            // Stop the camera stream we just got (its track is already in local_stream)
            cameraStream.getTracks().forEach(track => {
                if (track !== cameraVideoTrack) track.stop();
            });

            screenSharing = false;

            // Update button
            const screenShareBtn = document.getElementById('screen-share-btn');
            screenShareBtn.innerHTML = '<div class="control-icon"><i class="fas fa-desktop"></i></div><span>Share</span>';
            screenShareBtn.style.backgroundColor = '';

            notify("Screen sharing stopped");
        })
        .catch((err) => {
            console.error("Error switching back to camera:", err);
            notify("Error switching back to camera");
            // Still stop screen sharing
            screenSharing = false;
            const screenShareBtn = document.getElementById('screen-share-btn');
            screenShareBtn.innerHTML = '<div class="control-icon"><i class="fas fa-desktop"></i></div><span>Share</span>';
            screenShareBtn.style.backgroundColor = '';
        });
}

// Copy meeting link to clipboard
function copyMeetingLink() {
    const roomInput = document.getElementById('room-input').value.trim();
    if (!roomInput) {
        notify("No meeting ID to copy");
        return;
    }

    const meetingLink = window.location.origin + window.location.pathname + "?room=" + roomInput;

    navigator.clipboard.writeText(meetingLink)
        .then(() => {
            notify("Meeting link copied to clipboard");
        })
        .catch(err => {
            console.error('Failed to copy: ', err);
            notify("Failed to copy link");
        });
}

// Leave the meeting
function leaveMeeting() {
    if (confirm("Are you sure you want to leave the meeting?")) {
        // Broadcast leave notification via data channels
        sendDataToAllPeers({
            type: 'user-leave',
            sender: userName,
            peerId: myPeerId,
            timestamp: new Date().toISOString()
        });

        // Close all data connections
        dataConnections.forEach((conn, peerId) => {
            try {
                conn.close();
            } catch (e) {
                console.log("Error closing data connection:", e);
            }
        });
        dataConnections.clear();

        // Close all peer connections
        peers.forEach((call, peerId) => {
            try {
                call.close();
            } catch (e) {
                console.log("Error closing peer connection:", e);
            }
        });
        peers.clear();

        if (peer) {
            try {
                peer.destroy();
            } catch (e) {
                console.log("Error destroying peer:", e);
            }
            peer = null;
        }

        // Stop local streams
        if (local_stream) {
            local_stream.getTracks().forEach(track => track.stop());
            local_stream = null;
        }

        if (screenStream) {
            screenStream.getTracks().forEach(track => track.stop());
            screenStream = null;
        }

        // Stop timer
        if (meetingTimer) {
            clearInterval(meetingTimer);
            meetingTimer = null;
        }

        // Unsubscribe from Pusher channel
        if (channel && pusher) {
            try {
                pusher.unsubscribe(`meeting-${room_name}`);
            } catch (e) {
                console.log("Error unsubscribing from Pusher:", e);
            }
            channel = null;
        }

        // Reset UI
        const videoGrid = document.getElementById('video-grid');
        videoGrid.innerHTML = '';

        const remoteVideo = document.getElementById('remote-video');
        if (remoteVideo) {
            remoteVideo.srcObject = null;
        }

        const localVideo = document.getElementById('local-video');
        if (localVideo) {
            localVideo.srcObject = null;
        }

        // Reset local video position and size
        const localVideoContainer = document.getElementById('local-video-container');
        if (localVideoContainer) {
            localVideoContainer.style.left = '';
            localVideoContainer.style.top = '';
            localVideoContainer.style.width = '';
            localVideoContainer.style.height = '';
        }
        localVideoScale = 1;

        // Clear meeting state
        clearMeetingState();
        inMeeting = false;

        // Show entry modal again
        document.getElementById('entry-modal').style.display = 'flex';
        document.getElementById('meeting-info').style.display = 'none';

        // Clear participants and chat
        clearParticipants();
        clearChat();

        // Reset sidebar
        document.getElementById('sidebar').classList.add('hidden');

        // Reset states
        isHost = false;
        isMuted = false;
        isVideoOff = false;
        isHandRaised = false;
        screenSharing = false;

        notify("You left the meeting");
    }
}

// Update meeting info display
function updateMeetingInfo(roomId) {
    document.getElementById('meeting-id-display').textContent = `Meeting ID: ${roomId}`;
    updateParticipantCount();
    meetingStartTime = new Date();
}

// Start meeting timer
function startMeetingTimer() {
    if (meetingTimer) clearInterval(meetingTimer);

    meetingTimer = setInterval(() => {
        if (meetingStartTime) {
            const now = new Date();
            const diff = Math.floor((now - meetingStartTime) / 1000);
            const minutes = Math.floor(diff / 60);
            const seconds = diff % 60;
            document.getElementById('meeting-time').textContent =
                `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }
    }, 1000);
}

// Toggle chat sidebar
function toggleChat() {
    const sidebar = document.getElementById('sidebar');
    const chatTab = document.getElementById('chat-tab');
    const participantsTab = document.getElementById('participants-tab');
    const chatSection = document.getElementById('chat-section');
    const participantsSection = document.getElementById('participants-section');

    if (sidebar.classList.contains('hidden')) {
        sidebar.classList.remove('hidden');
        showChat();
        updateButtonActiveState('chat');
    } else if (chatSection.classList.contains('hidden')) {
        showChat();
        updateButtonActiveState('chat');
    } else {
        sidebar.classList.add('hidden');
    }
}

// Show chat section
function showChat() {
    document.getElementById('sidebar-title').textContent = 'Chat';
    document.getElementById('chat-section').classList.remove('hidden');
    document.getElementById('participants-section').classList.add('hidden');
    document.getElementById('chat-tab').classList.add('active');
    document.getElementById('participants-tab').classList.remove('active');

    // Reset chat badge
    isChatOpen = true;
    isParticipantsOpen = false;
    unreadChatCount = 0;
    updateChatBadge();

    // Focus on chat input
    setTimeout(() => {
        document.getElementById('chat-input').focus();
    }, 100);
}

// Show participants section
function showParticipants() {
    document.getElementById('sidebar-title').textContent = 'Participants';
    document.getElementById('participants-section').classList.remove('hidden');
    document.getElementById('chat-section').classList.add('hidden');
    document.getElementById('participants-tab').classList.add('active');
    document.getElementById('chat-tab').classList.remove('active');

    // Reset participant badge
    isParticipantsOpen = true;
    isChatOpen = false;
    unreadParticipantCount = 0;
    updateParticipantBadge();

    updateButtonActiveState('participants');
}

// Toggle participants sidebar
function toggleParticipants() {
    const sidebar = document.getElementById('sidebar');
    const chatSection = document.getElementById('chat-section');
    const participantsSection = document.getElementById('participants-section');

    if (sidebar.classList.contains('hidden')) {
        sidebar.classList.remove('hidden');
        showParticipants();
        updateButtonActiveState('participants');
    } else if (participantsSection.classList.contains('hidden')) {
        showParticipants();
        updateButtonActiveState('participants');
    } else {
        sidebar.classList.add('hidden');
    }
}

// Close sidebar
function closeSidebar() {
    document.getElementById('sidebar').classList.add('hidden');
    isChatOpen = false;
    isParticipantsOpen = false;
}

// Update button active state
function updateButtonActiveState(type) {
    const chatBtn = document.getElementById('chat-btn');
    const participantsBtn = document.getElementById('participants-btn');

    if (type === 'chat') {
        chatBtn.style.backgroundColor = '#2a4365';
        participantsBtn.style.backgroundColor = '';
    } else if (type === 'participants') {
        participantsBtn.style.backgroundColor = '#2a4365';
        chatBtn.style.backgroundColor = '';
    }
}

// Send chat message
function sendMessage() {
    const chatInput = document.getElementById('chat-input');
    const message = chatInput.value.trim();

    if (!message) return;

    // Add message to chat locally
    addChatMessage(userName, message, true);

    // Send via data channels to all peers
    sendDataToAllPeers({
        type: 'chat',
        sender: userName,
        message: message,
        timestamp: new Date().toISOString()
    });

    // Check for @mrgreat mention locally (host processes AI)
    if (message.toLowerCase().includes('@mrgreat')) {
        handleAIMention(userName, message);
    }

    // Clear input
    chatInput.value = '';
    chatInput.focus();
}

// Add message to chat UI
function addChatMessage(sender, message, isSent = false, isAI = false) {
    const chatMessagesElement = document.getElementById('chat-messages');
    const messageDiv = document.createElement('div');

    // Process @mentions to highlight them
    const processedMessage = processMessageMentions(message);

    // Check if current user is mentioned
    const isMentioned = message.toLowerCase().includes('@' + userName.toLowerCase());

    messageDiv.className = `chat-message ${isSent ? 'sent' : 'received'} ${isAI ? 'ai-message' : ''} ${isMentioned ? 'mentioned' : ''}`;
    messageDiv.innerHTML = `
        <div class="message-header">
            <span class="sender">${isAI ? '<i class="fas fa-robot ai-icon"></i> ' : ''}${sender} ${isSent ? '(You)' : ''}</span>
            <span class="time">${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
        </div>
        <div class="message-text">${processedMessage}</div>
    `;

    chatMessagesElement.appendChild(messageDiv);
    chatMessagesElement.scrollTop = chatMessagesElement.scrollHeight;

    // Play bubble chat sound for received messages (from other users or AI)
    if (!isSent) {
        playBubbleChatSound();
    }

    // Notify if mentioned and not sent by self
    if (isMentioned && !isSent) {
        notify(`${sender} mentioned you in chat!`);
    }

    // Store message
    chatMessages.push({
        sender,
        message,
        time: new Date(),
        isSent,
        isAI
    });
}

// Clear chat
function clearChat() {
    document.getElementById('chat-messages').innerHTML = `
        <div class="system-message">
            Selamat datang di Mr Great Meeting! <br>
            Mulai chat dengan peserta lain.<br>
            Ketik <strong>@mrgreat</strong> untuk bertanya ke AI assistant.
        </div>
    `;
    chatMessages = [];
}

// Add participant to list with peerId as key
function addParticipant(name, audioOn = true, videoOn = true, isHostFlag = false, isYou = false, peerId = null) {
    const participantsList = document.getElementById('participants-list');

    // If no peerId provided, generate one
    if (!peerId) {
        peerId = `peer-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    }

    // Check if participant already exists with this peerId
    if (participants.has(peerId)) {
        // Update existing participant
        const existingDiv = document.getElementById(`participant-${peerId}`);
        if (existingDiv) {
            const nameElement = existingDiv.querySelector('.participant-name');
            const roleElement = existingDiv.querySelector('.participant-role');
            const micIcon = existingDiv.querySelector('.fa-microphone');
            const videoIcon = existingDiv.querySelector('.fa-video');

            if (nameElement) nameElement.textContent = name;
            if (roleElement) roleElement.textContent = `${isYou ? '(You)' : ''} ${isHostFlag ? '• Host' : ''}`;
            if (micIcon) micIcon.className = `fas fa-microphone ${audioOn ? 'on' : 'off'}`;
            if (videoIcon) videoIcon.className = `fas fa-video ${videoOn ? 'on' : 'off'}`;

            // Update stored participant info
            participants.set(peerId, {
                name,
                audioOn,
                videoOn,
                isHost: isHostFlag,
                isYou,
                peerId
            });
        }
        return;
    }

    // Create new participant element
    const participantDiv = document.createElement('div');
    participantDiv.className = 'participant';
    participantDiv.id = `participant-${peerId}`;

    participantDiv.innerHTML = `
        <div class="participant-info">
            <i class="fas fa-user ${isHostFlag ? 'host' : ''}"></i>
            <div class="participant-details">
                <span class="participant-name">${name}</span>
                <span class="participant-role">${isYou ? '(You)' : ''} ${isHostFlag ? '• Host' : ''}</span>
            </div>
        </div>
        <div class="participant-controls">
            <i class="fas fa-microphone ${audioOn ? 'on' : 'off'}"></i>
            <i class="fas fa-video ${videoOn ? 'on' : 'off'}"></i>
            ${isHost && !isYou ? '<button class="kick-btn" onclick="kickParticipant(\'' + peerId + '\')">Remove</button>' : ''}
        </div>
    `;

    participantsList.appendChild(participantDiv);

    // Store participant info with peerId as key
    participants.set(peerId, {
        name,
        audioOn,
        videoOn,
        isHost: isHostFlag,
        isYou,
        peerId
    });

    updateParticipantCount();
}

// Kick participant (host only)
function kickParticipant(peerId) {
    if (!isHost) return;

    const participant = participants.get(peerId);
    if (!participant) return;

    if (confirm(`Remove ${participant.name} from the meeting?`)) {
        // Remove from participants list
        removeParticipantByPeerId(peerId);

        // Remove video stream
        removeRemoteVideo(peerId);

        // Close peer connection
        if (peers.has(peerId)) {
            const call = peers.get(peerId);
            call.close();
            peers.delete(peerId);
        }

        notify(`${participant.name} has been removed from the meeting`);

        // Broadcast removal via Pusher
        if (channel) {
            try {
                channel.trigger('client-participant', {
                    type: 'leave',
                    sender: participant.name,
                    peerId: peerId,
                    timestamp: new Date().toISOString()
                });
            } catch (error) {
                console.log("Error broadcasting kick:", error);
            }
        }
    }
}

// Filter participants
function filterParticipants(searchTerm) {
    const participantsList = document.getElementById('participants-list');
    const items = participantsList.getElementsByClassName('participant');

    for (let item of items) {
        const nameElement = item.querySelector('.participant-name');
        if (nameElement) {
            const name = nameElement.textContent.toLowerCase();
            if (name.includes(searchTerm.toLowerCase()) || searchTerm === '') {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        }
    }
}

// Update participant status
function updateParticipantStatus(name, type, isOn) {
    participants.forEach((participant, peerId) => {
        if (participant.name === name) {
            participant[type === 'audio' ? 'audioOn' : 'videoOn'] = isOn;

            const participantDiv = document.getElementById(`participant-${peerId}`);
            if (participantDiv) {
                const icon = type === 'audio' ?
                    participantDiv.querySelector('.fa-microphone') :
                    participantDiv.querySelector('.fa-video');

                if (icon) {
                    icon.classList.remove(isOn ? 'off' : 'on');
                    icon.classList.add(isOn ? 'on' : 'off');
                }
            }

            participants.set(peerId, participant);
        }
    });
}

// Remove participant by name
function removeParticipantByName(name) {
    let foundPeerId = null;

    participants.forEach((participant, peerId) => {
        if (participant.name === name) {
            foundPeerId = peerId;
        }
    });

    if (foundPeerId) {
        removeParticipantByPeerId(foundPeerId);
    }
}

// Remove participant by peer ID
function removeParticipantByPeerId(peerId) {
    const participantDiv = document.getElementById(`participant-${peerId}`);
    if (participantDiv) {
        participantDiv.remove();
    }

    // Remove from storage
    if (participants.has(peerId)) {
        participants.delete(peerId);
    }

    updateParticipantCount();
}

// Clear all participants
function clearParticipants() {
    document.getElementById('participants-list').innerHTML = '';
    participants.clear();
    updateParticipantCount();
}

// Update participant count
function updateParticipantCount() {
    const count = participants.size;
    document.getElementById('participant-count').textContent = `Participants: ${count}`;
    document.getElementById('participants-count').textContent = count;
}

// Update control buttons based on current state
function updateControlButtons() {
    // Update mute button
    const muteControlBtn = document.getElementById('mute-control-btn');
    if (isMuted) {
        muteControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-microphone-slash"></i></div><span>Unmute</span>';
    } else {
        muteControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-microphone"></i></div><span>Mute</span>';
    }

    // Update video button
    const videoControlBtn = document.getElementById('video-control-btn');
    if (isVideoOff) {
        videoControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-video-slash"></i></div><span>Start Video</span>';
    } else {
        videoControlBtn.innerHTML = '<div class="control-icon"><i class="fas fa-video"></i></div><span>Stop Video</span>';
    }

    // Update screen share button
    const screenShareBtn = document.getElementById('screen-share-btn');
    if (screenSharing) {
        screenShareBtn.innerHTML = '<div class="control-icon"><i class="fas fa-stop-circle"></i></div><span>Stop Share</span>';
        screenShareBtn.style.backgroundColor = '#e94560';
    } else {
        screenShareBtn.innerHTML = '<div class="control-icon"><i class="fas fa-desktop"></i></div><span>Share</span>';
        screenShareBtn.style.backgroundColor = '';
    }
}

// Check for room parameter in URL
function checkUrlParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const roomParam = urlParams.get('room');

    if (roomParam) {
        document.getElementById('room-input').value = roomParam;
        // Generate a random name for auto-join
        const randomNames = ['Alex', 'Jordan', 'Taylor', 'Casey', 'Morgan', 'Riley', 'Avery', 'Quinn'];
        const randomName = randomNames[Math.floor(Math.random() * randomNames.length)];
        document.getElementById('name-input').value = randomName + Math.floor(Math.random() * 100);
    }
}

// Initialize URL parameter check
checkUrlParams();