<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mr Great Meeting</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="/Website/public/css/meeting.css">
    <link rel="icon" href="/Website/public/images/UCIC L.png">
</head>

<body>
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <h1 class="title"><img src="/Website/public/images/UCIC L.png" alt="Logo" class="logo-image"> Mr Great Meeting</h1>
            <div class="meeting-info" id="meeting-info" style="display: none;">
                <span id="meeting-id-display">Meeting ID: Not connected</span>
                <span id="participant-count">Participants: 0</span>
                <span id="meeting-time">00:00</span>
            </div>
        </div>
        <div class="header-right">
            <button class="header-btn" onclick="copyMeetingLink()">
                <i class="fas fa-link"></i> Copy Link
            </button>
            <button class="header-btn end-btn" onclick="leaveMeeting()">
                <i class="fas fa-phone-slash"></i> End Call
            </button>
        </div>
    </header>

    <!-- Main Container -->
    <div class="container">
        <!-- Meeting Area -->
        <div class="meet-area">
            <!-- Notification Area -->
            <div id="notification" class="notification-hidden"></div>

            <!-- Main Video Container -->
            <div class="main-video-container">
                <!-- Video Grid for Multiple Participants -->
                <div class="video-grid" id="video-grid">
                    <!-- Remote videos will be added here dynamically -->
                </div>

                <!-- Local Video (draggable) -->
                <div class="video-container local-video-container" id="local-video-container">
                    <video id="local-video" class="local-video" autoplay playsinline muted></video>
                    <div class="video-info" id="local-video-info">You</div>
                    <div class="video-status-indicator">
                        <i class="fas fa-microphone-slash local-mute-indicator hidden"></i>
                    </div>
                    <div class="video-controls">
                        <button class="video-control-btn" onclick="toggleMute()" id="mute-btn">
                            <i class="fas fa-microphone"></i>
                        </button>
                        <button class="video-control-btn" onclick="toggleVideo()" id="video-btn">
                            <i class="fas fa-video"></i>
                        </button>
                    </div>
                </div>

                <!-- Raised Hands Section -->
                <div class="raised-hands-section hidden" id="raised-hands-section">
                    <h3><i class="fas fa-hand-paper"></i> RAISED HANDS</h3>
                    <div class="raised-hands-list" id="raised-hands-list">
                        <!-- Raised hands will appear here -->
                    </div>
                </div>
            </div>

            <!-- Meeting Controls -->
            <div class="meet-controls-bar">
                <button class="control-btn" onclick="toggleMute()" id="mute-control-btn">
                    <div class="control-icon">
                        <i class="fas fa-microphone"></i>
                    </div>
                    <span>Mute</span>
                </button>
                <button class="control-btn" onclick="toggleVideo()" id="video-control-btn">
                    <div class="control-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <span>Video</span>
                </button>
                <button class="control-btn" onclick="startScreenShare()" id="screen-share-btn">
                    <div class="control-icon">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <span>Share</span>
                </button>
                <button class="control-btn" onclick="toggleParticipants()" id="participants-btn">
                    <div class="control-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span>People</span>
                </button>
                <button class="control-btn" onclick="toggleChat()" id="chat-btn">
                    <div class="control-icon">
                        <i class="fas fa-comment"></i>
                    </div>
                    <span>Chat</span>
                </button>
                <button class="control-btn raise-hand-btn" onclick="toggleRaiseHand()" id="raise-hand-btn">
                    <div class="control-icon">
                        <i class="fas fa-hand-paper"></i>
                    </div>
                    <span>Raise</span>
                </button>
                <button class="control-btn end-call" onclick="leaveMeeting()">
                    <div class="control-icon">
                        <i class="fas fa-phone-slash"></i>
                    </div>
                    <span>Leave</span>
                </button>
            </div>
        </div>

        <!-- Sidebar for Chat and Participants -->
        <div class="sidebar hidden" id="sidebar">
            <div class="sidebar-header">
                <h3 id="sidebar-title">Chat</h3>
                <button class="close-sidebar" onclick="closeSidebar()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="sidebar-tabs">
                <button class="sidebar-tab active" id="chat-tab" onclick="showChat()">
                    <i class="fas fa-comment"></i> Chat
                </button>
                <button class="sidebar-tab" id="participants-tab" onclick="showParticipants()">
                    <i class="fas fa-users"></i> Participants <span class="badge" id="participants-count">0</span>
                </button>
            </div>

            <!-- Chat Section -->
            <div class="sidebar-content" id="chat-section">
                <div class="chat-messages" id="chat-messages">
                    <div class="system-message">
                        Selamat datang di Mr Great Meeting! 💬<br>
                        Mulai chat dengan peserta lain.<br>
                        Ketik <strong>@mrgreat</strong> untuk bertanya ke AI assistant.
                    </div>
                </div>
                <div class="chat-input-container">
                    <input type="text" id="chat-input" class="chat-input" placeholder="Type a message...">
                    <button class="chat-send-btn" onclick="sendMessage()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>

            <!-- Participants Section -->
            <div class="sidebar-content hidden" id="participants-section">
                <div class="participants-header">
                    <div class="participants-search">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search participants..." id="participant-search">
                    </div>
                </div>
                <div class="participants-list" id="participants-list">
                    <!-- Participants will be added here dynamically -->
                </div>
            </div>
        </div>
    </div>

    <!-- Entry Modal -->
    <div class="entry-modal" id="entry-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><img src="/Website/public/images/UCIC L.png" alt="Logo" class="logo-image"> Mr Great Meeting</h2>
                <p>Professional video conferencing solution</p>
            </div>
            <div class="modal-body">
                <div class="input-group">
                    <label for="room-input"><i class="fas fa-door-closed"></i> Meeting ID</label>
                    <input id="room-input" class="room-input" placeholder="Enter meeting ID or create new">
                </div>
                <div class="input-group">
                    <label for="name-input"><i class="fas fa-user"></i> Your Name</label>
                    <input id="name-input" class="room-input" placeholder="Enter your name" value="User">
                </div>
                <div class="button-group">
                    <button class="primary-btn" onclick="createRoom()">
                        <i class="fas fa-plus-circle"></i> New Meeting
                    </button>
                    <button class="secondary-btn" onclick="joinRoom()">
                        <i class="fas fa-sign-in-alt"></i> Join Meeting
                    </button>
                </div>
                <div class="modal-footer">
                    <p>Secure & encrypted meeting</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Pusher Library -->
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <!-- PeerJS Library -->
    <script src="https://unpkg.com/peerjs@1.4.7/dist/peerjs.min.js"></script>
    <!-- Main Script -->
    <script src="/Website/public/js/meeting.js"></script>
</body>

</html>