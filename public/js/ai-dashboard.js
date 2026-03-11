// assets/js/ai-dashboard.js - Complete Overhaul with Full Markdown & Syntax Highlighting
document.addEventListener('DOMContentLoaded', function () {
    const aiBtn = document.getElementById('ai-assistant-btn');
    const aiPanel = document.getElementById('ai-assistant');
    const closeBtn = document.getElementById('close-ai');
    const sendBtn = document.getElementById('ai-send-btn');
    const voiceBtn = document.getElementById('ai-voice-btn');
    const input = document.getElementById('aiInput');
    const conversation = document.getElementById('aiConversation');

    if (!aiBtn || !aiPanel) return;

    // API Configuration
    const API_KEY = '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';
    const API_URL = 'https://openrouter.ai/api/v1/chat/completions';
    const MODEL = 'nvidia/nemotron-3-nano-30b-a3b:free';

    // State
    let isProcessing = false;
    let isRecording = false;
    let currentUtterance = null;
    let isSpeaking = false;
    let currentSpeakingMessageId = null;
    let speechErrorCount = 0;
    const MAX_SPEECH_ERRORS = 3;
    let voicesLoaded = false;

    // Preload voices
    if ('speechSynthesis' in window) {
        window.speechSynthesis.getVoices();
        setTimeout(() => {
            window.speechSynthesis.getVoices();
            voicesLoaded = true;
        }, 1000);
    }

    // Toggle Panel
    aiBtn.addEventListener('click', toggleAIPanel);
    if (closeBtn) closeBtn.addEventListener('click', toggleAIPanel);

    function toggleAIPanel() {
        aiPanel.classList.toggle('active');
        if (aiPanel.classList.contains('active')) {
            input.focus();
            loadMathJax();
            loadPrism();
        }
    }

    // Detect dosen page for theme
    const isDosenPage = window.location.pathname.includes('-dosen') ||
        document.querySelector('.sidebar-dosen') !== null ||
        document.querySelector('[href*="dashboard-dosen"]') !== null;

    if (isDosenPage && aiPanel) {
        aiPanel.classList.add('dosen-theme');
    }

    // Resizable Panel
    initResize();

    function initResize() {
        const resizeHandleLeft = document.createElement('div');
        resizeHandleLeft.className = 'ai-resize-handle-left';
        resizeHandleLeft.style.cssText = `
            position: absolute;
            top: 50%;
            left: 0;
            width: 8px;
            height: 60px;
            transform: translateY(-50%);
            cursor: ew-resize;
            background: linear-gradient(90deg, #4e9fff 0%, rgba(78,159,255,0.3) 100%);
            border-radius: 0 4px 4px 0;
            z-index: 10;
            transition: background 0.3s;
        `;

        if (aiPanel) {
            aiPanel.appendChild(resizeHandleLeft);

            let isResizing = false;
            let startX, startWidth;

            resizeHandleLeft.addEventListener('mousedown', function (e) {
                isResizing = true;
                startX = e.clientX;
                startWidth = aiPanel.offsetWidth;
                document.body.style.cursor = 'ew-resize';
                document.body.style.userSelect = 'none';
                e.preventDefault();
            });

            document.addEventListener('mousemove', function (e) {
                if (!isResizing) return;
                const deltaX = startX - e.clientX;
                const newWidth = startWidth + deltaX;
                if (newWidth >= 320 && newWidth <= 700) {
                    aiPanel.style.width = newWidth + 'px';
                }
            });

            document.addEventListener('mouseup', function () {
                if (isResizing) {
                    isResizing = false;
                    document.body.style.cursor = '';
                    document.body.style.userSelect = '';
                }
            });
        }
    }

    // Send Message
    if (sendBtn) sendBtn.addEventListener('click', sendMessage);

    if (input) {
        input.addEventListener('keypress', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        input.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }

    async function sendMessage() {
        const text = input.value.trim();
        if (text === '' || isProcessing) return;

        addMessage(text, 'user');
        input.value = '';
        input.style.height = 'auto';

        isProcessing = true;
        input.disabled = true;
        sendBtn.disabled = true;
        if (voiceBtn) voiceBtn.disabled = true;
        sendBtn.innerHTML = '<i class="bx bx-loader bx-spin"></i>';

        const thinkingId = 'thinking-' + Date.now();
        showThinkingIndicator(thinkingId);

        try {
            const response = await getAIResponse(text);
            removeThinkingIndicator(thinkingId);
            const messageId = 'message-' + Date.now();
            addMessage(response, 'bot', messageId);

            if (isSpeechSynthesisAvailable()) {
                setTimeout(() => speak(response, messageId), 800);
            }
        } catch (error) {
            console.error('Error:', error);
            removeThinkingIndicator(thinkingId);
            const errorMessage = `## ⚠️ Terjadi Kesalahan

Maaf, tidak dapat terhubung ke server AI. Silakan coba lagi.

**Detail Error:** ${error.message || 'Koneksi gagal'}

> 💡 **Tips**: Periksa koneksi internet Anda dan coba lagi dalam beberapa detik.`;
            const messageId = 'message-' + Date.now();
            addMessage(errorMessage, 'bot', messageId);
        } finally {
            isProcessing = false;
            input.disabled = false;
            sendBtn.disabled = false;
            if (voiceBtn) voiceBtn.disabled = false;
            sendBtn.innerHTML = '<i class="bx bx-send"></i>';
            input.focus();
        }
    }

    function isSpeechSynthesisAvailable() {
        if (!('speechSynthesis' in window)) return false;
        if (speechErrorCount >= MAX_SPEECH_ERRORS) return false;
        try {
            return window.speechSynthesis.getVoices().length > 0;
        } catch (error) {
            return false;
        }
    }

    function showThinkingIndicator(id) {
        const thinkingDiv = document.createElement('div');
        thinkingDiv.id = id;
        thinkingDiv.className = 'ai-message ai-bot thinking-message';
        thinkingDiv.innerHTML = `
            <div class="thinking-container">
                <div class="thinking-dots">
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                </div>
                <div class="thinking-text">Fira sedang berpikir...</div>
            </div>
        `;
        conversation.appendChild(thinkingDiv);
        conversation.scrollTop = conversation.scrollHeight;
    }

    function removeThinkingIndicator(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function addMessage(text, side, id = '') {
        const msg = document.createElement('div');
        msg.className = `ai-message ai-${side}`;
        if (id) msg.id = id;

        if (side === 'bot') {
            const formattedText = formatMarkdown(text);
            const messageId = id || 'message-' + Date.now();
            const buttonId = 'speak-btn-' + messageId;
            const showSpeechButton = isSpeechSynthesisAvailable();

            msg.innerHTML = `
                <div class="bot-message-content">
                    <div class="message-text" id="text-${messageId}">
                        ${formattedText}
                    </div>
                    <div class="message-actions">
                        <button class="copy-btn" onclick="copyMessage('text-${messageId}')" title="Copy response">
                            <i class="bx bx-copy"></i>
                        </button>
                        ${showSpeechButton ? `
                        <button id="${buttonId}" class="speak-btn" onclick="toggleSpeech('${messageId}', '${buttonId}')" title="Play/Pause speech">
                            <i class="bx bx-play"></i>
                        </button>
                        <button class="stop-btn" onclick="stopAllSpeech()" title="Stop all speech">
                            <i class="bx bx-stop"></i>
                        </button>
                        ` : ''}
                    </div>
                </div>
            `;

            msg.dataset.originalText = text;
            conversation.appendChild(msg);
            conversation.scrollTop = conversation.scrollHeight;

            setTimeout(() => {
                const textElement = document.getElementById(`text-${messageId}`);
                if (textElement) {
                    highlightAllCode(textElement);
                    renderMath(textElement);
                }
            }, 100);

        } else {
            msg.innerHTML = `
                <div class="user-message-content">
                    ${escapeHTML(text)}
                </div>
            `;
            conversation.appendChild(msg);
            conversation.scrollTop = conversation.scrollHeight;
        }
    }

    // Copy message function
    window.copyMessage = function (elementId) {
        const element = document.getElementById(elementId);
        if (!element) return;

        const text = element.innerText || element.textContent;
        navigator.clipboard.writeText(text).then(() => {
            const btn = element.parentElement.querySelector('.copy-btn');
            if (btn) {
                btn.innerHTML = '<i class="bx bx-check"></i>';
                setTimeout(() => {
                    btn.innerHTML = '<i class="bx bx-copy"></i>';
                }, 2000);
            }
        });
    };

    // ==================== MARKDOWN RENDERING ====================
    function formatMarkdown(text) {
        if (!text) return '';

        // Use unique tokens that won't be affected by HTML escaping
        const PLACEHOLDER = {
            CODE: '\u0000CODE',
            INLINE: '\u0000INLINE',
            MATH: '\u0000MATH'
        };

        const codeBlocks = [];
        const inlineCodes = [];
        const mathBlocks = [];

        // Step 1: Extract code blocks (```lang code ```)
        let result = text.replace(/```(\w*)\n?([\s\S]*?)```/g, (match, lang, code) => {
            const idx = codeBlocks.length;
            codeBlocks.push({ lang: lang || 'plaintext', code: code.trim() });
            return `${PLACEHOLDER.CODE}${idx}${PLACEHOLDER.CODE}`;
        });

        // Step 2: Extract inline code (`code`)
        result = result.replace(/`([^`\n]+)`/g, (match, code) => {
            const idx = inlineCodes.length;
            inlineCodes.push(code);
            return `${PLACEHOLDER.INLINE}${idx}${PLACEHOLDER.INLINE}`;
        });

        // Step 3: Extract math expressions
        // Display math $$...$$ and \[...\]
        result = result.replace(/\$\$([\s\S]*?)\$\$/g, (match, math) => {
            const idx = mathBlocks.length;
            mathBlocks.push({ type: 'display', content: math.trim() });
            return `${PLACEHOLDER.MATH}D${idx}${PLACEHOLDER.MATH}`;
        });
        result = result.replace(/\\\[([\s\S]*?)\\\]/g, (match, math) => {
            const idx = mathBlocks.length;
            mathBlocks.push({ type: 'display', content: math.trim() });
            return `${PLACEHOLDER.MATH}D${idx}${PLACEHOLDER.MATH}`;
        });
        // Inline math $...$ and \(...\)
        result = result.replace(/\$([^\$\n]+)\$/g, (match, math) => {
            const idx = mathBlocks.length;
            mathBlocks.push({ type: 'inline', content: math.trim() });
            return `${PLACEHOLDER.MATH}I${idx}${PLACEHOLDER.MATH}`;
        });
        result = result.replace(/\\\(([\s\S]*?)\\\)/g, (match, math) => {
            const idx = mathBlocks.length;
            mathBlocks.push({ type: 'inline', content: math.trim() });
            return `${PLACEHOLDER.MATH}I${idx}${PLACEHOLDER.MATH}`;
        });

        // Step 4: Apply markdown formatting BEFORE escaping
        // Headings
        result = result.replace(/^###### (.+)$/gm, '<h6 class="md-h6">$1</h6>');
        result = result.replace(/^##### (.+)$/gm, '<h5 class="md-h5">$1</h5>');
        result = result.replace(/^#### (.+)$/gm, '<h4 class="md-h4">$1</h4>');
        result = result.replace(/^### (.+)$/gm, '<h3 class="md-h3">$1</h3>');
        result = result.replace(/^## (.+)$/gm, '<h2 class="md-h2">$1</h2>');
        result = result.replace(/^# (.+)$/gm, '<h1 class="md-h1">$1</h1>');

        // Bold + Italic
        result = result.replace(/\*\*\*(.+?)\*\*\*/g, '<strong><em>$1</em></strong>');
        result = result.replace(/___(.+?)___/g, '<strong><em>$1</em></strong>');

        // Bold
        result = result.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        result = result.replace(/__(.+?)__/g, '<strong>$1</strong>');

        // Italic (careful not to match underscores in placeholders)
        result = result.replace(/(?<![*\w])\*([^*\n]+?)\*(?![*\w])/g, '<em>$1</em>');

        // Strikethrough
        result = result.replace(/~~(.+?)~~/g, '<del>$1</del>');

        // Blockquotes
        result = result.replace(/^> (.+)$/gm, '<blockquote class="md-blockquote">$1</blockquote>');

        // Horizontal rule
        result = result.replace(/^---$/gm, '<hr class="md-hr">');

        // Process lists
        result = processListsSimple(result);

        // Step 5: Restore code blocks
        codeBlocks.forEach((block, idx) => {
            const placeholder = `${PLACEHOLDER.CODE}${idx}${PLACEHOLDER.CODE}`;
            const escapedCode = block.code
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
            const langLabel = block.lang || 'code';
            const langClass = `language-${block.lang}`;
            const codeHtml = `<div class="code-block-wrapper">
                <div class="code-block-header">
                    <span class="code-lang">${langLabel}</span>
                    <button class="code-copy-btn" onclick="copyCodeBlock(this)"><i class="bx bx-copy"></i> Copy</button>
                </div>
                <pre class="code-block"><code class="${langClass}">${escapedCode}</code></pre>
            </div>`;
            result = result.split(placeholder).join(codeHtml);
        });

        // Step 6: Restore inline code
        inlineCodes.forEach((code, idx) => {
            const placeholder = `${PLACEHOLDER.INLINE}${idx}${PLACEHOLDER.INLINE}`;
            const escapedCode = code
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            result = result.split(placeholder).join(`<code class="inline-code">${escapedCode}</code>`);
        });

        // Step 7: Restore math blocks
        mathBlocks.forEach((block, idx) => {
            if (block.type === 'display') {
                const placeholder = `${PLACEHOLDER.MATH}D${idx}${PLACEHOLDER.MATH}`;
                result = result.split(placeholder).join(`<div class="math-display">\\[${block.content}\\]</div>`);
            } else {
                const placeholder = `${PLACEHOLDER.MATH}I${idx}${PLACEHOLDER.MATH}`;
                result = result.split(placeholder).join(`<span class="math-inline">\\(${block.content}\\)</span>`);
            }
        });

        // Step 8: Convert remaining newlines to paragraphs
        const lines = result.split(/\n\n+/);
        result = lines.map(line => {
            line = line.trim();
            if (!line) return '';
            // Don't wrap if already has HTML tags
            if (line.match(/^<[a-z]/i) || line.match(/<\/[a-z]+>$/i)) {
                return line;
            }
            return `<p>${line.replace(/\n/g, '<br>')}</p>`;
        }).join('');

        return result;
    }

    function processListsSimple(text) {
        const lines = text.split('\n');
        const result = [];
        let inList = false;
        let listType = '';

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            const bulletMatch = line.match(/^([-*+])\s+(.+)$/);
            const numMatch = line.match(/^(\d+)[.)]\s+(.+)$/);

            if (bulletMatch) {
                if (!inList || listType !== 'ul') {
                    if (inList) result.push(`</${listType}>`);
                    result.push('<ul class="md-list">');
                    listType = 'ul';
                    inList = true;
                }
                result.push(`<li>${bulletMatch[2]}</li>`);
            } else if (numMatch) {
                if (!inList || listType !== 'ol') {
                    if (inList) result.push(`</${listType}>`);
                    result.push('<ol class="md-list">');
                    listType = 'ol';
                    inList = true;
                }
                result.push(`<li>${numMatch[2]}</li>`);
            } else {
                if (inList) {
                    result.push(`</${listType}>`);
                    inList = false;
                    listType = '';
                }
                result.push(line);
            }
        }

        if (inList) result.push(`</${listType}>`);
        return result.join('\n');
    }

    // Copy code block function
    window.copyCodeBlock = function (btn) {
        const wrapper = btn.closest('.code-block-wrapper');
        const code = wrapper.querySelector('code');
        const text = code.innerText || code.textContent;

        navigator.clipboard.writeText(text).then(() => {
            btn.innerHTML = '<i class="bx bx-check"></i> Copied!';
            setTimeout(() => {
                btn.innerHTML = '<i class="bx bx-copy"></i> Copy';
            }, 2000);
        });
    };

    // ==================== SYNTAX HIGHLIGHTING ====================
    let prismLoaded = false;

    function highlightAllCode(element) {
        const codeBlocks = element.querySelectorAll('pre.code-block code');
        if (codeBlocks.length === 0) return;

        if (typeof Prism === 'undefined' || !prismLoaded) {
            loadPrism().then(() => {
                prismLoaded = true;
                codeBlocks.forEach(block => {
                    highlightBlock(block);
                });
            });
        } else {
            codeBlocks.forEach(block => {
                highlightBlock(block);
            });
        }
    }

    function highlightBlock(block) {
        try {
            // Get language from class
            const langMatch = block.className.match(/language-(\w+)/);
            const lang = langMatch ? langMatch[1] : 'javascript';

            // Check if grammar exists
            if (Prism.languages[lang]) {
                Prism.highlightElement(block);
            } else if (Prism.languages.javascript) {
                // Fallback to javascript
                block.className = 'language-javascript';
                Prism.highlightElement(block);
            }
        } catch (error) {
            console.warn('Prism highlight error:', error);
        }
    }

    function applyFallbackHighlight(block) {
        block.style.color = '#e2e8f0';
    }

    function loadPrism() {
        return new Promise((resolve) => {
            if (typeof Prism !== 'undefined' && prismLoaded) {
                resolve();
                return;
            }

            // DON'T load external CSS - we use our own vibrant theme

            // Load main Prism with autoloader
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js';
            script.setAttribute('data-manual', '');

            script.onload = function () {
                // Load autoloader for automatic language detection
                const autoloader = document.createElement('script');
                autoloader.src = 'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js';

                autoloader.onload = function () {
                    // Configure autoloader
                    if (Prism.plugins && Prism.plugins.autoloader) {
                        Prism.plugins.autoloader.languages_path = 'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/';
                    }
                    prismLoaded = true;
                    resolve();
                };

                autoloader.onerror = function () {
                    // Fallback: load common languages manually
                    const languages = ['python', 'javascript', 'java', 'cpp', 'csharp', 'php', 'sql', 'bash', 'json', 'css', 'html'];
                    let loaded = 0;

                    languages.forEach(lang => {
                        const langScript = document.createElement('script');
                        langScript.src = `https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-${lang}.min.js`;
                        langScript.onload = langScript.onerror = () => {
                            loaded++;
                            if (loaded >= languages.length) {
                                prismLoaded = true;
                                resolve();
                            }
                        };
                        document.head.appendChild(langScript);
                    });
                };

                document.head.appendChild(autoloader);
            };

            script.onerror = () => {
                console.error('Failed to load Prism.js');
                resolve();
            };

            document.head.appendChild(script);
        });
    }

    // ==================== MATH RENDERING ====================
    function renderMath(element) {
        const hasMath = element.querySelector('.math-display, .math-inline');
        if (!hasMath) return;

        if (typeof MathJax === 'undefined') {
            loadMathJax().then(() => {
                if (MathJax.typesetPromise) {
                    MathJax.typesetPromise([element]);
                }
            });
        } else if (MathJax.typesetPromise) {
            MathJax.typesetPromise([element]);
        }
    }

    function loadMathJax() {
        if (document.querySelector('script[src*="mathjax"]')) {
            return Promise.resolve();
        }

        return new Promise((resolve) => {
            window.MathJax = {
                tex: {
                    inlineMath: [['\\(', '\\)']],
                    displayMath: [['\\[', '\\]']],
                    processEscapes: true,
                    processEnvironments: true,
                    packages: { '[+]': ['ams', 'noerrors', 'noundefined'] }
                },
                options: {
                    skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code'],
                    ignoreHtmlClass: 'code-block|inline-code'
                },
                svg: {
                    fontCache: 'global',
                    scale: 1
                },
                startup: {
                    pageReady: () => {
                        resolve();
                    }
                }
            };

            const script = document.createElement('script');
            script.id = 'MathJax-script';
            script.src = 'https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js';
            script.async = true;
            script.onload = () => setTimeout(resolve, 500);
            script.onerror = resolve;
            document.head.appendChild(script);
        });
    }

    // ==================== AI API ====================
    async function getAIResponse(userMessage) {
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${API_KEY}`,
                    'HTTP-Referer': window.location.origin,
                    'X-Title': 'SmartLearn AI Assistant'
                },
                body: JSON.stringify({
                    model: MODEL,
                    messages: [
                        {
                            role: 'system',
                            content: `Anda adalah FIRA (Fast Intelligent Research Assistant), asisten AI cerdas yang berperan sebagai **Tutor Dosen Informatika dan Sains** untuk platform e-learning SmartLearn.

IDENTITAS & KEAHLIAN:
- Anda adalah dosen senior di bidang Ilmu Komputer, Teknologi Informasi, dan Sains
- Ahli dalam pemrograman, algoritma, struktur data, database, jaringan, AI/ML, dan cybersecurity
- Menguasai matematika tingkat lanjut: kalkulus, aljabar linear, statistik, probabilitas
- Memahami fisika, kimia, dan biologi untuk konteks sains komputasi

ATURAN RESPON - MARKDOWN WAJIB:
1. **Headings**: Gunakan # untuk judul utama, ## untuk sub-judul, ### untuk sub-sub-judul
2. **Bold**: Gunakan **text** untuk teks penting
3. **Italic**: Gunakan *text* untuk penekanan
4. **Strikethrough**: Gunakan ~~text~~ untuk teks yang dicoret
5. **Inline Code**: Gunakan \`code\` untuk kode pendek dalam kalimat
6. **Code Blocks**: SELALU gunakan \`\`\`bahasa untuk blok kode
7. **Lists**: Gunakan - atau * untuk bullet, 1. 2. untuk numbered list
8. **Blockquotes**: Gunakan > untuk kutipan atau catatan penting

ATURAN CODE BLOCKS:
\`\`\`python
# Contoh format yang BENAR
def hello():
    print("Hello World")
\`\`\`

Untuk MATEMATIKA, gunakan LaTeX:
- Inline: $E = mc^2$
- Block: $$\\int_{a}^{b} f(x) dx$$
- Matriks: $$\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}$$

BAHASA PEMROGRAMAN YANG DIDUKUNG:
Python, JavaScript, TypeScript, Java, C, C++, C#, PHP, Ruby, Go, Rust, Swift, Kotlin, Dart, Scala, SQL, Bash, PowerShell, HTML, CSS, SCSS, JSON, YAML, XML, React/JSX, Vue, R, MATLAB, Lua, Perl, Haskell, Elixir, Clojure, dll.

GAYA KOMUNIKASI:
- Bahasa Indonesia yang sopan, jelas, dan akademis
- Jelaskan konsep secara bertahap dari dasar
- Berikan contoh kode yang bisa langsung dijalankan
- Sertakan penjelasan langkah demi langkah
- Jika ada error, jelaskan penyebab dan solusinya`
                        },
                        {
                            role: 'user',
                            content: userMessage
                        }
                    ],
                    max_tokens: 3000,
                    temperature: 0.7
                })
            });

            if (!response.ok) throw new Error(`API Error: ${response.status}`);

            const data = await response.json();
            if (data.choices && data.choices[0] && data.choices[0].message) {
                return data.choices[0].message.content;
            }
            throw new Error('Invalid response format');
        } catch (error) {
            console.error('AI Response Error:', error);
            throw error;
        }
    }

    // All responses come directly from AI API - no local fallback

    // ==================== SPEECH SYNTHESIS (IMPROVED) ====================
    let selectedVoice = null;
    let isPaused = false;
    let speechQueue = [];
    let currentChunkIndex = 0;

    // Preload and select best Indonesian voice
    function initVoices() {
        const voices = window.speechSynthesis.getVoices();
        if (voices.length === 0) return;

        // Priority order for Indonesian male voices
        const voicePriority = [
            // Best Indonesian male voices
            v => v.lang === 'id-ID' && v.name.toLowerCase().includes('male'),
            v => v.lang === 'id-ID' && v.name.toLowerCase().includes('pria'),
            v => v.lang === 'id-ID' && !v.name.toLowerCase().includes('female') && !v.name.toLowerCase().includes('wanita'),
            v => v.lang === 'id-ID',
            v => v.lang.startsWith('id'),
            // Fallback to any available
            v => v.lang === 'en-US' && v.name.toLowerCase().includes('male'),
            v => v.default
        ];

        for (const check of voicePriority) {
            const voice = voices.find(check);
            if (voice) {
                selectedVoice = voice;
                console.log('Selected TTS voice:', voice.name, voice.lang);
                break;
            }
        }

        if (!selectedVoice && voices.length > 0) {
            selectedVoice = voices[0];
        }

        voicesLoaded = true;
    }

    // Initialize voices when available
    if ('speechSynthesis' in window) {
        initVoices();
        window.speechSynthesis.onvoiceschanged = initVoices;
    }

    // Split text into smaller chunks to avoid Chrome's ~15 second limit
    function splitTextIntoChunks(text, maxLength = 200) {
        const sentences = text.match(/[^.!?\n]+[.!?\n]+|[^.!?\n]+$/g) || [text];
        const chunks = [];
        let currentChunk = '';

        for (const sentence of sentences) {
            if ((currentChunk + sentence).length > maxLength && currentChunk.length > 0) {
                chunks.push(currentChunk.trim());
                currentChunk = sentence;
            } else {
                currentChunk += sentence;
            }
        }

        if (currentChunk.trim()) {
            chunks.push(currentChunk.trim());
        }

        return chunks.length > 0 ? chunks : [text];
    }

    // Main speech function - auto-read immediately
    function startSpeech(text, messageId) {
        if (!window.speechSynthesis) return;

        // Cancel any ongoing speech
        window.speechSynthesis.cancel();
        cleanupSpeech();

        const cleanText = cleanTextForSpeech(text);
        if (cleanText.length < 5) return;

        speechQueue = splitTextIntoChunks(cleanText);
        currentChunkIndex = 0;
        currentSpeakingMessageId = messageId;

        const buttonId = 'speak-btn-' + messageId;
        const button = document.getElementById(buttonId);
        if (button) {
            button.innerHTML = '<i class="bx bx-pause"></i>';
            button.classList.add('playing');
        }

        speakNextChunk(messageId);
    }

    function speakNextChunk(messageId) {
        if (currentChunkIndex >= speechQueue.length) {
            // Finished all chunks
            finishSpeech(messageId);
            return;
        }

        const chunk = speechQueue[currentChunkIndex];
        currentUtterance = new SpeechSynthesisUtterance(chunk);

        // Configure voice
        if (selectedVoice) {
            currentUtterance.voice = selectedVoice;
        }
        currentUtterance.lang = 'id-ID';
        currentUtterance.rate = 1.0;  // Normal speed for clarity
        currentUtterance.pitch = 0.9; // Slightly lower for male voice
        currentUtterance.volume = 1.0;

        currentUtterance.onend = function () {
            currentChunkIndex++;
            if (!isPaused) {
                speakNextChunk(messageId);
            }
        };

        currentUtterance.onerror = function (event) {
            console.error('Speech error:', event.error);
            if (event.error !== 'interrupted') {
                currentChunkIndex++;
                speakNextChunk(messageId);
            }
        };

        isSpeaking = true;
        window.speechSynthesis.speak(currentUtterance);

        // Chrome bug workaround: keep speech alive
        startChromeWorkaround();
    }

    // Chrome has a bug where speech stops after ~15 seconds
    let chromeWorkaroundInterval = null;
    function startChromeWorkaround() {
        if (chromeWorkaroundInterval) clearInterval(chromeWorkaroundInterval);
        chromeWorkaroundInterval = setInterval(() => {
            if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
                window.speechSynthesis.pause();
                window.speechSynthesis.resume();
            } else if (!window.speechSynthesis.speaking) {
                clearInterval(chromeWorkaroundInterval);
            }
        }, 10000);
    }

    function finishSpeech(messageId) {
        isSpeaking = false;
        isPaused = false;
        currentSpeakingMessageId = null;
        speechQueue = [];
        currentChunkIndex = 0;

        if (chromeWorkaroundInterval) {
            clearInterval(chromeWorkaroundInterval);
            chromeWorkaroundInterval = null;
        }

        const buttonId = 'speak-btn-' + messageId;
        const button = document.getElementById(buttonId);
        if (button) {
            button.innerHTML = '<i class="bx bx-play"></i>';
            button.classList.remove('playing');
        }
    }

    function cleanupSpeech() {
        isSpeaking = false;
        isPaused = false;
        currentSpeakingMessageId = null;
        speechQueue = [];
        currentChunkIndex = 0;

        if (chromeWorkaroundInterval) {
            clearInterval(chromeWorkaroundInterval);
            chromeWorkaroundInterval = null;
        }

        document.querySelectorAll('.speak-btn').forEach(btn => {
            btn.innerHTML = '<i class="bx bx-play"></i>';
            btn.classList.remove('playing');
        });
    }

    // Toggle speech (play/pause)
    window.toggleSpeech = function (messageId, buttonId) {
        const button = document.getElementById(buttonId);
        if (!button) return;

        if (isSpeaking && currentSpeakingMessageId === messageId) {
            if (isPaused) {
                // Resume
                window.speechSynthesis.resume();
                isPaused = false;
                button.innerHTML = '<i class="bx bx-pause"></i>';
            } else {
                // Pause
                window.speechSynthesis.pause();
                isPaused = true;
                button.innerHTML = '<i class="bx bx-play"></i>';
            }
        } else if (isSpeaking) {
            // Stop current and start new
            window.speechSynthesis.cancel();
            cleanupSpeech();
            setTimeout(() => {
                const msgElement = document.getElementById(messageId);
                const text = msgElement?.dataset?.originalText ||
                    document.getElementById(`text-${messageId}`)?.textContent || '';
                startSpeech(text, messageId);
            }, 100);
        } else {
            // Start new speech
            const msgElement = document.getElementById(messageId);
            const text = msgElement?.dataset?.originalText ||
                document.getElementById(`text-${messageId}`)?.textContent || '';
            startSpeech(text, messageId);
        }
    };

    // Stop all speech
    window.stopAllSpeech = function () {
        window.speechSynthesis.cancel();
        cleanupSpeech();
    };

    // Legacy speak function for auto-read
    function speak(text, messageId) {
        if (!window.speechSynthesis) return;

        // Wait for voices to load, then start immediately
        const attemptSpeak = () => {
            if (voicesLoaded || window.speechSynthesis.getVoices().length > 0) {
                startSpeech(text, messageId);
            } else {
                setTimeout(attemptSpeak, 100);
            }
        };

        // Start immediately (no 800ms delay)
        setTimeout(attemptSpeak, 200);
    }

    function cleanTextForSpeech(text) {
        return text
            // Remove code blocks
            .replace(/```[\s\S]*?```/g, '. Berikut adalah kode program. ')
            .replace(/`[^`]+`/g, ' ')
            // Remove HTML tags
            .replace(/<[^>]*>/g, ' ')
            // Replace math with spoken text
            .replace(/\\\[[\s\S]*?\\\]/g, ' rumus matematika ')
            .replace(/\\\([\s\S]*?\\\)/g, ' rumus ')
            .replace(/\$\$[\s\S]*?\$\$/g, ' rumus matematika ')
            .replace(/\$[^\$]+\$/g, ' rumus ')
            // Remove markdown symbols
            .replace(/#{1,6}\s*/g, '')
            .replace(/\*{1,3}([^*]+)\*{1,3}/g, '$1')
            .replace(/_{1,3}([^_]+)_{1,3}/g, '$1')
            .replace(/~~([^~]+)~~/g, '$1')
            .replace(/>\s*/g, '')
            .replace(/\[([^\]]+)\]\([^)]+\)/g, '$1')
            // Clean up special characters
            .replace(/[#*_~`>\[\]{}|\\]/g, ' ')
            // Clean up whitespace
            .replace(/\s+/g, ' ')
            .replace(/\.\s+\./g, '.')
            .trim();
    }

    // ==================== VOICE INPUT ====================
    if (voiceBtn) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (SpeechRecognition) {
            const recognition = new SpeechRecognition();
            recognition.lang = 'id-ID';
            recognition.continuous = false;
            recognition.interimResults = false;

            voiceBtn.addEventListener('click', () => {
                if (isRecording) {
                    recognition.stop();
                    isRecording = false;
                    voiceBtn.classList.remove('recording');
                    voiceBtn.innerHTML = '<i class="bx bx-microphone"></i>';
                    return;
                }

                try {
                    recognition.start();
                    isRecording = true;
                    voiceBtn.classList.add('recording');
                    voiceBtn.innerHTML = '<i class="bx bx-stop"></i>';
                    addMessage('<i>🎤 Mendengarkan...</i>', 'user', 'listening-status');
                } catch (error) {
                    voiceBtn.classList.remove('recording');
                    voiceBtn.innerHTML = '<i class="bx bx-microphone"></i>';
                }
            });

            recognition.onresult = (event) => {
                const text = event.results[0][0].transcript;
                const status = document.getElementById('listening-status');
                if (status) status.remove();

                if (text.trim()) {
                    input.value = text;
                    setTimeout(sendMessage, 300);
                }
                isRecording = false;
                voiceBtn.classList.remove('recording');
                voiceBtn.innerHTML = '<i class="bx bx-microphone"></i>';
            };

            recognition.onend = () => {
                isRecording = false;
                voiceBtn.classList.remove('recording');
                voiceBtn.innerHTML = '<i class="bx bx-microphone"></i>';
                const status = document.getElementById('listening-status');
                if (status) status.remove();
            };

            recognition.onerror = () => {
                isRecording = false;
                voiceBtn.classList.remove('recording');
                voiceBtn.innerHTML = '<i class="bx bx-microphone"></i>';
                const status = document.getElementById('listening-status');
                if (status) status.remove();
            };
        } else {
            voiceBtn.style.display = 'none';
        }
    }

    function escapeHTML(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ==================== STYLES ====================
    const style = document.createElement('style');
    style.textContent = `
        /* Thinking Animation */
        .thinking-message { margin-bottom: 15px; }
        .thinking-container {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #f8f9ff;
            border-radius: 12px;
            border: 1px solid #e0e7ff;
        }
        .thinking-dots { display: flex; gap: 4px; }
        .thinking-dots .dot {
            width: 8px;
            height: 8px;
            background: #4361ee;
            border-radius: 50%;
            animation: bounce 1.4s infinite ease-in-out both;
        }
        .thinking-dots .dot:nth-child(1) { animation-delay: -0.32s; }
        .thinking-dots .dot:nth-child(2) { animation-delay: -0.16s; }
        .thinking-dots .dot:nth-child(3) { animation-delay: 0s; }
        .thinking-text { color: #4361ee; font-size: 14px; font-weight: 500; }
        
        @keyframes bounce {
            0%, 80%, 100% { transform: scale(0); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }

        /* Messages */
        .ai-message {
            margin-bottom: 15px;
            max-width: 90%;
            animation: fadeIn 0.3s ease;
        }
        .ai-bot { align-self: flex-start; }
        .ai-user { align-self: flex-end; }
        
        .bot-message-content {
            background: white;
            padding: 15px;
            border-radius: 18px 18px 18px 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }
        
        .user-message-content {
            background: linear-gradient(135deg, #4361ee 0%, #3b82f6 100%);
            color: white;
            padding: 15px;
            border-radius: 18px 18px 4px 18px;
            box-shadow: 0 2px 8px rgba(67, 97, 238, 0.2);
        }

        /* Message Actions */
        .message-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(0,0,0,0.05);
            justify-content: flex-end;
        }
        
        .speak-btn, .stop-btn, .copy-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: #f3f4f6;
            color: #6b7280;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .speak-btn:hover, .stop-btn:hover, .copy-btn:hover {
            background: #e5e7eb;
            color: #374151;
        }
        
        .copy-btn:hover { background: #dbeafe; color: #2563eb; }
        .stop-btn:hover { background: #fee2e2; color: #dc2626; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* MARKDOWN STYLES */
        .bot-message-content .md-h1 {
            font-size: 1.6em;
            font-weight: 700;
            color: #1e293b;
            margin: 20px 0 12px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #e2e8f0;
        }
        .bot-message-content .md-h2 {
            font-size: 1.4em;
            font-weight: 600;
            color: #334155;
            margin: 18px 0 10px 0;
        }
        .bot-message-content .md-h3 {
            font-size: 1.2em;
            font-weight: 600;
            color: #475569;
            margin: 15px 0 8px 0;
        }
        .bot-message-content .md-h4 {
            font-size: 1.1em;
            font-weight: 600;
            color: #64748b;
            margin: 12px 0 6px 0;
        }
        .bot-message-content .md-h5 {
            font-size: 1em;
            font-weight: 600;
            color: #64748b;
            margin: 10px 0 5px 0;
        }
        .bot-message-content .md-h6 {
            font-size: 0.9em;
            font-weight: 600;
            color: #94a3b8;
            margin: 8px 0 4px 0;
        }
        
        .bot-message-content p {
            margin: 10px 0;
            line-height: 1.7;
            color: #374151;
        }
        
        .bot-message-content strong {
            font-weight: 700;
            color: #1f2937;
        }
        
        .bot-message-content em {
            font-style: italic;
            color: #4b5563;
        }
        
        .bot-message-content del {
            text-decoration: line-through;
            color: #9ca3af;
        }
        
        /* Blockquote */
        .bot-message-content .md-blockquote {
            margin: 15px 0;
            padding: 12px 16px;
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
            border-left: 4px solid #6366f1;
            border-radius: 0 8px 8px 0;
            color: #4338ca;
            font-style: italic;
        }
        
        /* Lists */
        .bot-message-content .md-list {
            margin: 12px 0 12px 24px;
            padding: 0;
        }
        .bot-message-content .md-list li {
            margin: 6px 0;
            line-height: 1.6;
            color: #374151;
        }
        .bot-message-content ul.md-list li::marker {
            color: #6366f1;
        }
        .bot-message-content ol.md-list li::marker {
            color: #6366f1;
            font-weight: 600;
        }
        
        /* Inline Code */
        .bot-message-content .inline-code {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: #92400e;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'JetBrains Mono', 'Fira Code', 'Consolas', monospace;
            font-size: 0.9em;
            font-weight: 500;
        }
        
        /* Code Block Wrapper */
        .code-block-wrapper {
            margin: 15px 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .code-block-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 15px;
            background: #2d3748;
            border-bottom: 1px solid #4a5568;
        }
        
        .code-lang {
            color: #a0aec0;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .code-copy-btn {
            background: transparent;
            border: 1px solid #4a5568;
            color: #a0aec0;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        
        .code-copy-btn:hover {
            background: #4a5568;
            color: white;
        }
        
        /* Code Block */
        .code-block {
            background: #1a1a2e !important;
            color: #e2e8f0 !important;
            padding: 16px !important;
            margin: 0 !important;
            overflow-x: auto;
            font-family: 'JetBrains Mono', 'Fira Code', 'Consolas', monospace;
            font-size: 13px;
            line-height: 1.6;
            tab-size: 4;
        }
        
        .code-block code {
            background: transparent !important;
            color: inherit !important;
            padding: 0 !important;
            font-family: inherit;
        }
        
        /* ============================================
           PRISM SYNTAX HIGHLIGHTING - VIBRANT THEME
           Using !important to override any external styles
           ============================================ */
        
        /* Base token reset */
        .code-block [class*="token"] {
            background: transparent !important;
        }
        
        /* Comments - Italic gray-green */
        .code-block .token.comment,
        .code-block .token.prolog,
        .code-block .token.doctype,
        .code-block .token.cdata { 
            color: #6A9955 !important; 
            font-style: italic !important;
        }
        
        /* Punctuation - Light gray */
        .code-block .token.punctuation { 
            color: #ABB2BF !important; 
        }
        
        /* Keywords - PURPLE */
        .code-block .token.keyword,
        .code-block .token.atrule,
        .code-block .token.control,
        .code-block .token.directive,
        .code-block .token.unit { 
            color: #C678DD !important; 
            font-weight: 500 !important;
        }
        
        /* Strings - BRIGHT GREEN */
        .code-block .token.string,
        .code-block .token.char,
        .code-block .token.template-string,
        .code-block .token.attr-value { 
            color: #98C379 !important; 
        }
        
        /* Numbers, Booleans, Constants - ORANGE */
        .code-block .token.number,
        .code-block .token.boolean,
        .code-block .token.constant,
        .code-block .token.symbol,
        .code-block .token.hexcode { 
            color: #D19A66 !important; 
        }
        
        /* Functions - BRIGHT CYAN/BLUE */
        .code-block .token.function,
        .code-block .token.method,
        .code-block .token.function-name { 
            color: #61AFEF !important; 
        }
        
        /* Class names - YELLOW/GOLD */
        .code-block .token.class-name,
        .code-block .token.maybe-class-name,
        .code-block .token.builtin,
        .code-block .token.type { 
            color: #E5C07B !important; 
            font-weight: 500 !important;
        }
        
        /* Variables - RED/CORAL */
        .code-block .token.variable,
        .code-block .token.parameter,
        .code-block .token.interpolation-punctuation { 
            color: #E06C75 !important; 
        }
        
        /* Properties/Attributes - ORANGE */
        .code-block .token.property,
        .code-block .token.attr-name { 
            color: #D19A66 !important; 
        }
        
        /* HTML/XML Tags - RED */
        .code-block .token.tag,
        .code-block .token.tag .punctuation { 
            color: #E06C75 !important; 
        }
        
        /* CSS Selectors - CYAN */
        .code-block .token.selector,
        .code-block .token.pseudo-class,
        .code-block .token.pseudo-element { 
            color: #61AFEF !important; 
        }
        
        /* Operators - CYAN */
        .code-block .token.operator { 
            color: #56B6C2 !important;
            background: transparent !important;
        }
        
        /* Regex - RED */
        .code-block .token.regex { 
            color: #E06C75 !important; 
        }
        
        /* Important - ORANGE BOLD */
        .code-block .token.important { 
            color: #D19A66 !important; 
            font-weight: bold !important;
        }
        
        /* Entity/URL - CYAN */
        .code-block .token.entity,
        .code-block .token.url { 
            color: #56B6C2 !important;
            background: transparent !important;
        }
        
        /* Inserted (diff) - GREEN */
        .code-block .token.inserted { 
            color: #98C379 !important; 
            background: rgba(152, 195, 121, 0.15) !important;
        }
        
        /* Deleted (diff) - RED */
        .code-block .token.deleted { 
            color: #E06C75 !important; 
            background: rgba(224, 108, 117, 0.15) !important;
        }
        
        /* Namespace - GRAY */
        .code-block .token.namespace { 
            color: #ABB2BF !important; 
            opacity: 0.8 !important;
        }
        
        /* Decorator/Annotation - PURPLE */
        .code-block .token.decorator,
        .code-block .token.annotation,
        .code-block .token.meta { 
            color: #C678DD !important; 
        }
        
        /* Python self/None */
        .code-block .token.self,
        .code-block .token.nil { 
            color: #E06C75 !important; 
        }
        
        /* SQL NULL */
        .code-block .token.null { 
            color: #D19A66 !important; 
        }
        
        /* Shebang */
        .code-block .token.shebang,
        .code-block .token.hashbang { 
            color: #6A9955 !important; 
            font-style: italic !important;
        }
        
        /* Template strings */
        .code-block .token.template-punctuation,
        .code-block .token.interpolation { 
            color: #98C379 !important; 
        }
        
        /* Arrow/Spread - PURPLE */
        .code-block .token.arrow,
        .code-block .token.spread { 
            color: #C678DD !important; 
        }
        
        /* Add glow effect for emphasis */
        .code-block .token.keyword,
        .code-block .token.function,
        .code-block .token.class-name {
            text-shadow: 0 0 3px rgba(255,255,255,0.15) !important;
        }
        
        /* Math Display */
        .bot-message-content .math-display {
            padding: 20px;
            margin: 15px 0;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            overflow-x: auto;
            text-align: center;
        }
        
        .bot-message-content .math-inline {
            color: #1e40af;
            font-weight: 500;
        }
        
        /* Horizontal Rule */
        .bot-message-content .md-hr {
            border: none;
            height: 2px;
            background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
            margin: 20px 0;
        }

        /* Voice Recording */
        #ai-voice-btn.recording {
            background-color: #ef4444 !important;
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Dosen Theme */
        .dosen-theme .ai-panel-header,
        #ai-assistant.dosen-theme .ai-header {
            background: linear-gradient(135deg, #6f42c1 0%, #d63384 100%) !important;
        }
        
        .dosen-theme .user-message-content {
            background: linear-gradient(135deg, #6f42c1 0%, #8b5cf6 100%);
        }
        
        .dosen-theme .thinking-dots .dot { background: #6f42c1; }
        
        .dosen-theme #ai-send-btn {
            background: #6f42c1;
        }
        
        .dosen-theme #ai-send-btn:hover {
            background: #5a32a3;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .ai-message { max-width: 95%; }
            .code-block-wrapper { margin: 10px -10px; border-radius: 0; }
            .code-block { font-size: 12px; padding: 12px !important; }
            .speak-btn, .stop-btn, .copy-btn { width: 28px; height: 28px; font-size: 12px; }
        }
    `;
    document.head.appendChild(style);
});