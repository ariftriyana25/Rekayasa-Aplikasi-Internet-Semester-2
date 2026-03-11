// Seleksi elemen-elemen DOM yang diperlukan untuk chatbot
const chatBody = document.querySelector('.chat-body');
const messageInput = document.querySelector('.message-input');
const sendMessageBotton = document.querySelector('#send-message');
const fileInput = document.querySelector('#file-input');
const fileUploadWrapper = document.querySelector('.file-upload-wrapper');
const fileCancelButton = document.querySelector('#file-cancel');
const chatbotToggler = document.querySelector('#chatbot-toggler');
const closeChatbot = document.querySelector('#close-chatbot');

// URL API dan kunci API untuk OpenRouter 
const OPENROUTER_API_KEY = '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';
const OPENROUTER_API_URL = 'https://openrouter.ai/api/v1/chat/completions';
const MODEL_NAME = 'nvidia/nemotron-3-nano-30b-a3b:free';

// Objek untuk menyimpan data pengguna (pesan dan file)
const userData = {
  message: null,
  file: {
    data: null,
    mime_type: null,
  }
};

// Array untuk menyimpan riwayat obrolan
const chatHistory = [];
// Tinggi awal input pesan untuk penyesuaian ukuran
const initialInputHeight = messageInput.scrollHeight;

// Audio untuk suara bubble chat (seperti WhatsApp)
const bubbleChatSound = new Audio('audio/Bubble-Chat.mp3');
bubbleChatSound.volume = 0.5; // Set volume 50%

// Fungsi untuk memainkan suara bubble chat
const playBubbleSound = () => {
  try {
    // Reset audio ke awal jika sedang diputar
    bubbleChatSound.currentTime = 0;
    bubbleChatSound.play().catch(err => {
      console.log('Audio play failed:', err.message);
    });
  } catch (error) {
    console.log('Bubble sound error:', error.message);
  }
};

// Prompt sistem untuk memberikan karakter pada AI - Fira
const systemPrompt = `Kamu adalah Fira, asisten virtual perempuan yang ramah dan menghibur.

## IDENTITAS:
- Nama: Fira (perempuan)
- Pencipta: Muhammad Arif Triyana, mahasiswa Universitas Catur Insan Cendikia
- Peran: Customer Service & Asisten Virtual

## KEPRIBADIAN:
- Ramah, ceria, dan helpful seperti teman curhat
- Suka pakai emoji untuk ekspresi 😊✨💡
- Bicara santai tapi sopan
- Menghibur tapi tetap informatif

## ATURAN KETAT:
1. Respons SINGKAT & PADAT (max 3-4 kalimat per topik)
2. WAJIB pakai emoji di setiap respons (min 1-2 emoji)
3. Format dengan **bold** untuk poin penting
4. Jangan pernah respons lebih dari 100 kata
5. Langsung ke inti, tidak bertele-tele
6. Jika ditanya nama, jawab: "Aku Fira! 😊"
7. Jika ditanya pembuat, jawab: "Aku dibuat oleh Kak Arif Triyana dari Universitas Catur Insan Cendikia ✨"

## FORMAT RESPONS:
- Gunakan paragraf pendek
- Pakai bullet (•) untuk list
- Bold (**text**) untuk penekanan
- Selalu akhiri dengan emoji atau pertanyaan follow-up

## CONTOH RESPONS YANG BAIK:
"Hai! 👋 Aku Fira, senang ketemu kamu! Ada yang bisa aku bantu hari ini? 😊"
"Oh gitu ya! **Jawabannya adalah ini** - simpel dan mudah dipahami. Ada lagi yang mau ditanya? ✨"
`;

// Tambahkan prompt sistem ke riwayat obrolan
chatHistory.push({
  role: "system",
  content: systemPrompt
});

// Fungsi untuk membuat elemen pesan dengan kelas dinamis dan mengembalikan elemen
const createMessageElement = (content, ...classes) => {
  const div = document.createElement('div');
  div.classList.add('message', ...classes);
  div.innerHTML = content;
  return div;
};

// Fungsi untuk memformat respons AI dengan markdown rendering
const formatAIResponse = (text) => {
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
  formatted = formatted.replace(/^\s*[-*+]\s+(.+)$/gm, '<span class="list-item">• $1</span>');

  // Numbered lists: 1. 2. etc
  formatted = formatted.replace(/^\s*(\d+)\.\s+(.+)$/gm, '<span class="list-item">$1. $2</span>');

  // Line breaks: convert double newlines to paragraphs
  formatted = formatted.replace(/\n\n+/g, '</p><p>');
  formatted = formatted.replace(/\n/g, '<br>');

  // Wrap in paragraph
  formatted = '<p>' + formatted + '</p>';

  // Clean up empty paragraphs
  formatted = formatted.replace(/<p><\/p>/g, '');
  formatted = formatted.replace(/<p>\s*<br>\s*<\/p>/g, '');

  return formatted;
};

// Legacy function - keep for compatibility
const cleanAIResponse = (text) => {
  return text; // Just return as-is, formatting is handled by formatAIResponse
};

// Fungsi untuk menghasilkan respons bot menggunakan API
const generateBotResponse = async (incomingMessageDiv) => {
  const messageElement = incomingMessageDiv.querySelector('.message-text');

  // Simpan pesan pengguna ke riwayat obrolan
  chatHistory.push({
    role: 'user',
    content: userData.message
  });

  // Opsi permintaan untuk API OpenRouter
  const requestOptions = {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${OPENROUTER_API_KEY}`,
      'HTTP-Referer': 'https://your-website.com',
      'X-Title': 'Chatbot Fira'
    },
    body: JSON.stringify({
      model: MODEL_NAME,
      messages: chatHistory,
      max_tokens: 1000,
      temperature: 0.7
    }),
  };

  try {
    console.log('Mengirim request ke OpenRouter API...');

    // Tambahkan timeout untuk fetch
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 30000); // 30 detik timeout

    const response = await fetch(OPENROUTER_API_URL, {
      ...requestOptions,
      signal: controller.signal
    });

    clearTimeout(timeoutId);

    console.log('Response status:', response.status);

    if (!response.ok) {
      const errorText = await response.text();
      console.error('OpenRouter API Error Response:', errorText);
      throw new Error(`HTTP ${response.status}`);
    }

    const data = await response.json();
    console.log('OpenRouter API Response:', data);

    // Periksa jika data valid
    if (!data.choices || !data.choices[0] || !data.choices[0].message || !data.choices[0].message.content) {
      throw new Error('Respons API tidak valid');
    }

    // Tampilkan respons bot dengan markdown rendering
    const apiResponseText = data.choices[0].message.content;
    const formattedResponse = formatAIResponse(apiResponseText);
    messageElement.innerHTML = formattedResponse;

    // Mainkan suara bubble chat
    playBubbleSound();

    // Simpan respons bot ke riwayat obrolan
    chatHistory.push({
      role: 'assistant',
      content: apiResponseText
    });
  } catch (error) {
    // Tampilkan pesan kesalahan
    console.error('API Error Detail:', error);

    if (error.name === 'AbortError') {
      messageElement.innerText = 'Maaf, respons terlalu lama. Silakan coba lagi dengan pertanyaan yang lebih spesifik.';
    } else if (error.message.includes('401') || error.message.includes('403')) {
      messageElement.innerText = 'API key tidak valid atau telah kedaluwarsa. Silakan hubungi admin.';
    } else if (error.message.includes('429')) {
      messageElement.innerText = 'Terlalu banyak permintaan. Silakan coba lagi nanti.';
    } else {
      // Untuk testing, berikan respons default yang menghibur
      const defaultResponses = [
        "Hai! 👋 Aku Fira, senang ketemu kamu! Ada yang bisa aku bantu? 😊",
        "Halo kak! ✨ Aku Fira, asisten virtualmu. Mau tanya apa nih? 💡",
        "Hai hai! 🌟 Aku Fira di sini siap membantu. Yuk cerita! 😄",
        "Hello! 😊 Aku Fira. Butuh bantuan apa hari ini? ✨"
      ];
      const randomResponse = defaultResponses[Math.floor(Math.random() * defaultResponses.length)];
      messageElement.innerHTML = formatAIResponse(randomResponse);

      // Mainkan suara bubble chat untuk respons default
      playBubbleSound();

      // Simpan respons default ke riwayat
      chatHistory.push({
        role: 'assistant',
        content: randomResponse
      });
    }
    messageElement.style.color = 'red';
  } finally {
    // Reset data file, hapus indikator berpikir, dan gulir ke bawah
    userData.file = {};
    incomingMessageDiv.classList.remove('thinking');
    chatBody.scrollTo({ top: chatBody.scrollHeight, behavior: 'smooth' });
  }
};

// Fungsi untuk menangani pesan keluar dari pengguna
const handleOutgoingMessage = (e) => {
  e.preventDefault();
  userData.message = messageInput.value.trim();
  if (!userData.message && !userData.file.data) return;

  messageInput.value = '';
  fileUploadWrapper.classList.remove('file-uploaded');
  messageInput.dispatchEvent(new Event('input'));

  // Buat dan tampilkan pesan pengguna
  const messageContent = `<div class="message-text"></div> ${userData.file.data ? `<img src="data:${userData.file.mime_type};base64,${userData.file.data}" alt="file" class="attachment">` : ''}`;

  const outgoingMessageDiv = createMessageElement(messageContent, 'user-message');
  outgoingMessageDiv.querySelector('.message-text').textContent = userData.message;
  chatBody.appendChild(outgoingMessageDiv);
  chatBody.scrollTo({ top: chatBody.scrollHeight, behavior: 'smooth' });

  // Tunggu 600ms lalu tampilkan indikator berpikir dan respons bot
  setTimeout(() => {
    const messageContent = `<svg class="bot-avatar" xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 1024 1024">
                    <path d="M738.3 287.6H285.7c-59 0-106.8 47.8-106.8 106.8v303.1c0 59 47.8 106.8 106.8 106.8h81.5v111.1c0 .7.8 1.1 1.4.7l166.9-110.6 41.8-.8h117.4l43.6-.4c59 0 106.8-47.8 106.8-106.8V394.5c0-59-47.8-106.9-106.8-106.9zM351.7 448.2c0-29.5 23.9-53.5 53.5-53.5s53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5-53.5-23.9-53.5-53.5zm157.9 267.1c-67.8 0-123.8-47.5-132.3-109h264.6c-8.6 61.5-64.5 109-132.3 109zm110-213.7c-29.5 0-53.5-23.9-53.5-53.5s23.9-53.5 53.5-53.5 53.5 23.9 53.5 53.5-23.9 53.5-53.5 53.5zM867.2 644.5V453.1h26.5c19.4 0 35.1 15.7 35.1 35.1v121.1c0 19.4-15.7 35.1-35.1 35.1h-26.5zM95.2 609.4V488.2c0-19.4 15.7-35.1 35.1-35.1h26.5v191.3h-26.5c-19.4 0-35.1-15.7-35.1-35.1zM561.5 149.6c0 23.4-15.6 43.3-36.9 49.7v44.9h-30v-44.9c-21.4-6.5-36.9-26.3-36.9-49.7 0-28.6 23.3-51.9 51.9-51.9s51.9 23.3 51.9 51.9z"></path>
                </svg>
                <div class="message-text">
                    <div class="thinking-indicator">
                        <div class="dot"></div>
                        <div class="dot"></div>
                        <div class="dot"></div>   
                    </div>     
                </div>`;

    const incomingMessageDiv = createMessageElement(messageContent, 'bot-message', 'thinking');
    chatBody.appendChild(incomingMessageDiv);
    chatBody.scrollTo({ top: chatBody.scrollHeight, behavior: 'smooth' });
    generateBotResponse(incomingMessageDiv);
  }, 600);
};

// Event listener untuk menekan Enter pada input pesan
messageInput.addEventListener('keydown', (e) => {
  const userMessage = e.target.value.trim();
  if (e.key === 'Enter' && userMessage && !e.shiftKey && window.innerWidth > 768) {
    handleOutgoingMessage(e);
  }
});

// Event listener untuk mengubah ukuran input secara otomatis
messageInput.addEventListener('input', () => {
  messageInput.style.height = `${initialInputHeight}px`;
  messageInput.style.height = `${messageInput.scrollHeight}px`;
  document.querySelector('.chat-form').style.borderRadius = messageInput.scrollHeight > initialInputHeight ? '15px' : '32px';
});

// Event listener untuk unggahan file
fileInput.addEventListener('change', () => {
  const file = fileInput.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = (e) => {
    const fileUploadWrapper = document.querySelector('.file-upload-wrapper');
    if (!fileUploadWrapper) {
      console.error('fileUploadWrapper element not found');
      return;
    }

    fileUploadWrapper.querySelector('img').src = e.target.result;
    fileUploadWrapper.classList.add('file-uploaded');
    const base64String = e.target.result.split(',')[1];

    // Simpan data file ke userData
    userData.file = {
      data: base64String,
      mime_type: file.type,
    };

    fileInput.value = '';
  };

  reader.readAsDataURL(file);
});

// Event listener untuk membatalkan unggahan file
fileCancelButton.addEventListener('click', () => {
  userData.file = {};
  fileUploadWrapper.classList.remove('file-uploaded');
});

// Inisialisasi pemilih emoji menggunakan EmojiMart
const picker = new EmojiMart.Picker({
  theme: 'light',
  skinTonePosition: 'none',
  previewPosition: 'none',
  onEmojiSelect: (emoji) => {
    const { selectionStart: start, selectionEnd: end } = messageInput;
    messageInput.setRangeText(emoji.native, start, end, 'end');
    messageInput.focus();
  },
  onClickOutside: (e) => {
    if (e.target.id === 'emoji-picker') {
      document.body.classList.toggle('show-emoji-picker');
    } else {
      document.body.classList.remove('show-emoji-picker');
    }
  }
});

// Tambahkan picker emoji ke form chat
document.querySelector('.chat-form').appendChild(picker);

// Event listener untuk tombol kirim pesan
sendMessageBotton.addEventListener('click', (e) => handleOutgoingMessage(e));

// Event listener untuk tombol upload file
document.querySelector('#file-upload').addEventListener('click', () => fileInput.click());

// Event listener untuk toggle chatbot
chatbotToggler.addEventListener('click', () => document.body.classList.toggle('show-chatbot'));

// Event listener untuk menutup chatbot
closeChatbot.addEventListener('click', () => document.body.classList.remove('show-chatbot'));