// ================== Utilities (Fungsi Bantuan) ==================
const $ = s => document.querySelector(s); // Seleksi satu elemen DOM
const $$ = s => Array.from(document.querySelectorAll(s)); // Seleksi semua elemen (NodeList -> Array)
const out = $('#output');  // Elemen area output log
const preview = $('#preview'); // Elemen iframe untuk preview hasil
const STORAGE_KEY = 'academy-codelab-web'; // Kunci penyimpanan localStorage

// API Configuration
const OPENROUTER_API_KEY = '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';
const OPENROUTER_API_URL = 'https://openrouter.ai/api/v1/chat/completions';

// Current AI Model - DEFAULT: Mistral Devstral
let currentModel = 'nvidia/nemotron-3-nano-30b-a3b:free';

// Fungsi untuk mengamankan teks HTML agar tag tidak dieksekusi
const escapeHtml = s =>
  String(s).replace(/[&<>"]/g, c => ({

    '&': '&amp;',

    '<': '&lt;',

    '>': '&gt;',

    '"': '&quot;'
  }[c]
  ));

// Fungsi menampilkan pesan log ke layar output
function log(msg, type = 'info') {
  const color = type === 'error' ? 'var(--err)' : type === 'warn' ? 'var(--warn)' : 'var(--brand)';

  const time = new Date().toLocaleTimeString();

  const line = document.createElement('div');

  line.innerHTML = `<span style="color:${color}">[${time}]</span> ${escapeHtml(msg)}`;

  out.appendChild(line); out.scrollTop = out.scrollHeight; // Scroll otomatis ke bawah
}


// Menghapus isi area output log
function clearOut() { out.innerHTML = ''; }

$('#clearOut')?.addEventListener('click', clearOut);


// ================== ACE Editors (HTML/CSS/JS) ==================
function makeEditor(id, mode) {
  // Membuat editor ACE dengan konfigurasi tertentu
  const ed = ace.edit(id, {
    theme: 'ace/theme/dracula', // Tema tampilan editor
    mode, tabSize: 2, useSoftTabs: true, showPrintMargin: false, wrap: true  // Mode syntax (html/css/javascript)
  });


  ed.session.setUseWrapMode(true); // Bungkus baris otomatis
  // Shortcut Ctrl+Enter untuk menjalankan kode
  ed.commands.addCommand({
    name: 'run', bindKey: { win: 'Ctrl-Enter', mac: 'Command-Enter' },
    exec() { runWeb(false); }
  });

  // Shortcut Ctrl+S untuk menyimpan proyek
  ed.commands.addCommand({
    name: 'save', bindKey: { win: 'Ctrl-S', mac: 'Command-S' },
    exec() { saveProject(); }
  });


  return ed;
}

// Membuat tiga editor ACE untuk HTML, CSS, dan JavaScript
const ed_html = makeEditor('ed_html', 'ace/mode/html');
const ed_css = makeEditor('ed_css', 'ace/mode/css');
const ed_js = makeEditor('ed_js', 'ace/mode/javascript');

// ================== Tabs (Navigasi antar editor) ==================
const TAB_ORDER = ['html', 'css', 'js']; // Urutan tab
// Objek pembungkus masing-masing editor
const wraps = Object.fromEntries($$('#webEditors .editor-wrap').map(w => [w.dataset.pane, w]));

// Objek referensi editor
const editors = { html: ed_html, css: ed_css, js: ed_js };
// Fungsi untuk mendapatkan tab aktif
function activePane() {
  const t = $('#webTabs .tab.active');
  return t ? t.dataset.pane : 'html';
}

// Fungsi untuk menampilkan tab tertentu
function showPane(name) {
  // Sembunyikan semua, tampilkan satu
  TAB_ORDER.forEach(k => { if (wraps[k]) wraps[k].hidden = (k !== name); });
  // Update status aktif pada tombol tab
  $$('#webTabs .tab').forEach(t => {
    const on = t.dataset.pane === name;
    t.classList.toggle('active', on);
    t.setAttribute('aria-selected', on);
    t.tabIndex = on ? 0 : -1;
  });

  // Fokuskan editor yang aktif
  requestAnimationFrame(() => {
    const ed = editors[name];
    if (ed && ed.resize) { ed.resize(true); ed.focus(); }
  });

}

// Klik tab → ubah tampilan editor
$('#webTabs')?.addEventListener('click', (e) => {
  const btn = e.target.closest('.tab'); if (!btn) return;
  showPane(btn.dataset.pane);
});

// Navigasi antar tab dengan panah kiri/kanan
$('#webTabs')?.addEventListener('keydown', (e) => {
  const idx = TAB_ORDER.indexOf(activePane());
  if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
    const delta = e.key === 'ArrowLeft' ? -1 : 1;
    showPane(TAB_ORDER[(idx + delta + TAB_ORDER.length) % TAB_ORDER.length]);
    e.preventDefault();
  }
});

showPane('html'); // Default tab saat awal

// ================== Preview (Menjalankan kode) ==================
function buildWebSrcdoc(withTests = false) {
  const html = ed_html.getValue();
  const css = ed_css.getValue();
  const js = ed_js.getValue();
  const tests = ($('#testArea')?.value || '').trim();
  // Bangun struktur HTML lengkap untuk iframe
  return `<!doctype html>
  
  <html lang="en" dir="ltr">
  


<head>

<meta charset="utf-8">

<meta name="viewport" content="width=device-width,initial-scale=1">


<style>${css}\n</style></head>

<body>${html}

<script>

try{

${js}

${withTests && tests ? `\n/* tests */\n${tests}` : ''}

}catch(e){console.error(e)}<\/script>

</body>

</html>`;
}

// Menjalankan hasil ke iframe preview
function runWeb(withTests = false) {
  preview.srcdoc = buildWebSrcdoc(withTests);
  log(withTests ? 'Run with tests.' : 'Web preview updated.');
}

// Tombol aksi preview
$('#runWeb')?.addEventListener('click', () => runWeb(false));


$('#runTests')?.addEventListener('click', () => runWeb(true));

// Tombol membuka hasil di tab baru
$('#openPreview')?.addEventListener('click', () => {

  const src = buildWebSrcdoc(false);

  const w = window.open('about:blank');

  w.document.open(); w.document.write(src); w.document.close();
});

// ================== Save / Load (Penyimpanan lokal) ==================
function projectJSON() {
  // Bentuk data proyek yang akan disimpan
  return {
    version: 1,
    kind: 'web-only',
    assignment: $('#assignment')?.value || '',
    test: $('#testArea')?.value || '',
    html: ed_html.getValue(),
    css: ed_css.getValue(),
    js: ed_js.getValue()
  };
}

// Memuat proyek dari file JSON
function loadProject(obj) {

  try {

    if ($('#assignment')) $('#assignment').value = obj.assignment || '';

    if ($('#testArea')) $('#testArea').value = obj.test || '';

    ed_html.setValue(obj.html || '', -1);

    ed_css.setValue(obj.css || '', -1);

    ed_js.setValue(obj.js || '', -1);

    log('Web project loaded.');

  } catch (e) { log('Unable to load project: ' + e, 'error'); }

}

// Mengisi editor dengan contoh default
function setDefaultContent() {
  ed_html.setValue(`<!-- Welcome card -->
<section class="card" style="max-width:520px;margin:24px auto;padding:18px;text-align:center">
  <h1>Welcome to the Academy</h1>
  <p>This example runs locally in the browser.</p>
  <button id="btn">Try me</button>
</section>`, -1);

  ed_css.setValue(`body{font-family:system-ui;background:#f7fafc;margin:0}
h1{color:#0f172a}
#btn{padding:.75rem 1rem;border:0;border-radius:10px;background:#60a5fa;color:#08111f;font-weight:700}`, -1);

  ed_js.setValue(`document.getElementById('btn').addEventListener('click',()=>alert('Well done!'));
console.log('Hello from JavaScript!');`, -1);
}

// Menyimpan proyek ke localStorage + unduh file JSON
function saveProject() {
  try {
    const data = JSON.stringify(projectJSON(), null, 2);
    localStorage.setItem(STORAGE_KEY, data);
    const blob = new Blob([data], { type: 'application/json' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'academy-web.json';
    a.click();
    log('Saved locally and downloaded JSON file.');
  } catch (e) { log('Unable to save: ' + e, 'error'); }
}

// Event tombol untuk menyimpan & memuat file
$('#saveBtn')?.addEventListener('click', saveProject);
$('#loadBtn')?.addEventListener('click', () => $('#openFile').click());
$('#openFile')?.addEventListener('change', async (e) => {
  const f = e.target.files?.[0]; if (!f) return;
  try { const obj = JSON.parse(await f.text()); loadProject(obj); }
  catch (err) { log('Invalid project file', 'error'); }
});

// ================== Tambahan: Normalisasi Data ==================
function normalizeProject(raw) {
  if (!raw || typeof raw !== 'object') throw new Error('Not an object');

  // Mengambil data HTML/CSS/JS dari format lama atau baru
  const html = typeof raw.html === 'string' ? raw.html : (raw.web && raw.web.html) || '';
  const css = typeof raw.css === 'string' ? raw.css : (raw.web && raw.web.css) || '';
  const js = typeof raw.js === 'string' ? raw.js : (raw.web && raw.web.js) || '';

  return {
    version: 1,
    kind: 'web-only',
    assignment: typeof raw.assignment === 'string' ? raw.assignment : (raw.task || ''),
    test: typeof raw.test === 'string' ? raw.test : (raw.tests || ''),
    html, css, js
  };
}

// Fungsi aman untuk mengisi elemen form (jika elemen tidak ada, tampilkan warning)
function safeSetValue(id, val) {
  const el = document.getElementById(id);
  if (el) { el.value = val; }
  else { log(`Warning: #${id} not found; skipped setting value`, 'warn'); }
}

// Versi baru loadProject (pakai normalisasi)
function loadProject(raw) {
  const proj = normalizeProject(raw);
  safeSetValue('assignment', proj.assignment);
  safeSetValue('testArea', proj.test);
  if (typeof ed_html?.setValue === 'function') ed_html.setValue(proj.html, -1);
  if (typeof ed_css?.setValue === 'function') ed_css.setValue(proj.css, -1);
  if (typeof ed_js?.setValue === 'function') ed_js.setValue(proj.js, -1);
  log('Project loaded.');
}

// ================== AI CHATBOT FUNCTIONS ==================
function showAIChatbot() {
  const chatbot = $('#aiChatbot');
  chatbot.style.display = 'flex';
  document.body.style.overflow = 'hidden';

  // Focus input setelah animasi
  setTimeout(() => {
    const input = $('#aiInput');
    if (input) input.focus();
  }, 300);
}

function hideAIChatbot() {
  const chatbot = $('#aiChatbot');
  chatbot.style.display = 'none';
  document.body.style.overflow = 'auto';
}

function addMessage(content, isUser = false, isSystem = false) {
  const messagesContainer = $('#aiMessages');
  const messageDiv = document.createElement('div');
  messageDiv.className = `ai-message ${isUser ? 'ai-user' : isSystem ? 'ai-system' : 'ai-assistant'}`;

  const avatar = isUser ? 'fas fa-user' : 'fas fa-robot';
  const name = isUser ? 'Anda' : 'Mr Great';

  messageDiv.innerHTML = `
    <div class="ai-avatar">
      <i class="${avatar}"></i>
    </div>
    <div class="ai-content">
      <div class="ai-name">${name}</div>
      <div class="ai-text">${content}</div>
    </div>
  `;

  messagesContainer.appendChild(messageDiv);
  messagesContainer.scrollTop = messagesContainer.scrollHeight;

  return messageDiv;
}

function addTypingIndicator() {
  const messagesContainer = $('#aiMessages');
  const typingDiv = document.createElement('div');
  typingDiv.className = 'ai-message ai-assistant';
  typingDiv.id = 'typingIndicator';

  typingDiv.innerHTML = `
    <div class="ai-avatar">
      <i class="fas fa-robot"></i>
    </div>
    <div class="ai-content">
      <div class="ai-name">Mr Great</div>
      <div class="typing-indicator">
        <div class="typing-dot"></div>
        <div class="typing-dot"></div>
        <div class="typing-dot"></div>
      </div>
    </div>
  `;

  messagesContainer.appendChild(typingDiv);
  messagesContainer.scrollTop = messagesContainer.scrollHeight;

  return typingDiv;
}

function removeTypingIndicator() {
  const typingIndicator = $('#typingIndicator');
  if (typingIndicator) {
    typingIndicator.remove();
  }
}

function formatAIResponse(text) {
  if (!text) return '';

  // Check if there's an incomplete code block
  const codeBlockCount = (text.match(/```/g) || []).length;
  const hasIncompleteCodeBlock = codeBlockCount % 2 !== 0;

  // Store code blocks with unique placeholders
  const codeBlocks = [];
  let formatted = text;

  // Extract COMPLETE code blocks (opening AND closing ```)
  formatted = formatted.replace(/```(\w+)?\n([\s\S]*?)```/g, (match, lang, code) => {
    const idx = codeBlocks.length;
    codeBlocks.push({ lang: lang || 'plaintext', code: code, complete: true });
    return `\n__CODEBLOCK_${idx}__\n`;
  });

  // Handle incomplete code block (still streaming)
  if (hasIncompleteCodeBlock) {
    formatted = formatted.replace(/```(\w+)?\n?([\s\S]*)$/g, (match, lang, code) => {
      const idx = codeBlocks.length;
      codeBlocks.push({ lang: lang || 'plaintext', code: code || '', complete: false });
      return `\n__CODEBLOCK_${idx}__\n`;
    });
  }

  // Store inline code
  const inlineCodes = [];
  formatted = formatted.replace(/`([^`\n]+)`/g, (match, code) => {
    const idx = inlineCodes.length;
    inlineCodes.push(code);
    return `__INLINE_${idx}__`;
  });

  // Process markdown formatting
  formatted = formatted.replace(/^#{1,6}\s+(.+)$/gm, '<h4>$1</h4>');
  formatted = formatted.replace(/\*\*\*(.*?)\*\*\*/g, '<strong><em>$1</em></strong>');
  formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
  formatted = formatted.replace(/(?<!\*)\*([^*]+)\*(?!\*)/g, '<em>$1</em>');
  formatted = formatted.replace(/~~(.*?)~~/g, '<del>$1</del>');

  // Process text into paragraphs and lists (code blocks stay as placeholders)
  const lines = formatted.split('\n');
  let result = [];
  let inList = false;
  let listType = '';
  let paragraphBuffer = [];

  function flushParagraph() {
    if (paragraphBuffer.length > 0) {
      const content = paragraphBuffer.join(' ').trim();
      if (content) {
        result.push(`<p>${content}</p>`);
      }
      paragraphBuffer = [];
    }
  }

  for (const line of lines) {
    const trimmed = line.trim();

    if (!trimmed) {
      if (inList) {
        result.push(`</${listType}>`);
        inList = false;
      }
      flushParagraph();
      continue;
    }

    // Check if it's a code block placeholder - add directly
    if (trimmed.match(/^__CODEBLOCK_\d+__$/)) {
      if (inList) {
        result.push(`</${listType}>`);
        inList = false;
      }
      flushParagraph();
      result.push(trimmed);
      continue;
    }

    // Check for bullet lists
    const bulletMatch = trimmed.match(/^[-*•]\s+(.+)$/);
    if (bulletMatch) {
      flushParagraph();
      if (!inList || listType !== 'ul') {
        if (inList) result.push(`</${listType}>`);
        result.push('<ul class="ai-list">');
        listType = 'ul';
        inList = true;
      }
      result.push(`<li>${bulletMatch[1]}</li>`);
      continue;
    }

    // Check for numbered lists
    const numMatch = trimmed.match(/^(\d+)[.)]\s+(.+)$/);
    if (numMatch) {
      flushParagraph();
      if (!inList || listType !== 'ol') {
        if (inList) result.push(`</${listType}>`);
        result.push('<ol class="ai-list">');
        listType = 'ol';
        inList = true;
      }
      result.push(`<li>${numMatch[2]}</li>`);
      continue;
    }

    // Regular text - close list if open
    if (inList) {
      result.push(`</${listType}>`);
      inList = false;
    }

    // Check if it's already HTML
    if (trimmed.startsWith('<') && trimmed.endsWith('>')) {
      flushParagraph();
      result.push(trimmed);
    } else {
      paragraphBuffer.push(trimmed);
    }
  }

  // Close remaining list
  if (inList) result.push(`</${listType}>`);
  flushParagraph();

  // Join result
  let output = result.join('');

  // Restore inline codes
  inlineCodes.forEach((code, idx) => {
    output = output.replace(`__INLINE_${idx}__`, `<code class="inline-code">${escapeHtml(code)}</code>`);
  });

  // Restore code blocks AT THE END (this is the key fix!)
  codeBlocks.forEach((block, idx) => {
    const escapedCode = escapeHtml(block.code);
    let codeHtml;

    if (block.complete) {
      codeHtml = `<div class="code-block complete" data-lang="${block.lang}"><div class="code-header"><span class="code-lang-label">${block.lang.toUpperCase()}</span><div class="code-actions"><button class="copy-code-btn" onclick="copyCodeOnly(this)" title="Salin kode"><i class="far fa-copy"></i> Salin Kode</button><button class="insert-code-btn" onclick="insertCodeToEditor(this)" title="Masukkan ke editor"><i class="fas fa-file-import"></i> Pakai</button></div></div><pre class="code-content"><code class="language-${block.lang}">${escapedCode}</code></pre></div>`;
    } else {
      codeHtml = `<div class="code-block pending" data-lang="${block.lang}"><div class="code-header"><span class="code-lang-label">${block.lang.toUpperCase()}</span><span class="loading-indicator"><i class="fas fa-spinner fa-spin"></i> Memuat...</span></div><pre class="code-content"><code class="language-${block.lang}">${escapedCode}</code></pre></div>`;
    }

    output = output.replace(`__CODEBLOCK_${idx}__`, codeHtml);
  });

  return output;
}

// Copy hanya kode saja (bukan formatting)
function copyCodeOnly(button) {
  const codeBlock = button.closest('.code-block');
  const codeElement = codeBlock.querySelector('code');
  // Get raw text content only
  const codeText = codeElement.textContent || codeElement.innerText;

  navigator.clipboard.writeText(codeText).then(() => {
    const originalHtml = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check"></i> Tersalin!';
    button.classList.add('copied');

    setTimeout(() => {
      button.innerHTML = originalHtml;
      button.classList.remove('copied');
    }, 2000);
  }).catch(err => {
    console.error('Copy failed:', err);
    // Fallback untuk browser lama
    const textarea = document.createElement('textarea');
    textarea.value = codeText;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
      document.execCommand('copy');
      button.innerHTML = '<i class="fas fa-check"></i> Tersalin!';
      setTimeout(() => {
        button.innerHTML = '<i class="far fa-copy"></i> Salin Kode';
      }, 2000);
    } catch (e) {
      button.innerHTML = '<i class="fas fa-times"></i> Gagal';
    }
    document.body.removeChild(textarea);
  });
}

// Insert code ke editor yang aktif
function insertCodeToEditor(button) {
  const codeBlock = button.closest('.code-block');
  const codeElement = codeBlock.querySelector('code');
  const codeText = codeElement.textContent || codeElement.innerText;
  const lang = codeBlock.dataset.lang || 'javascript';

  // Determine which editor to insert to based on language
  let targetPane = 'js';
  if (lang === 'html' || lang === 'markup') targetPane = 'html';
  else if (lang === 'css' || lang === 'scss' || lang === 'less') targetPane = 'css';

  const editor = editors[targetPane];
  if (editor) {
    // Replace entire content or insert at cursor
    const currentContent = editor.getValue().trim();
    if (currentContent === '' || confirm('Ganti seluruh kode di editor dengan kode ini?')) {
      editor.setValue(codeText, -1);
    } else {
      const cursor = editor.getCursorPosition();
      editor.session.insert(cursor, '\n' + codeText + '\n');
    }

    // Switch to that tab and focus
    showPane(targetPane);
    editor.focus();

    // Show feedback
    const originalHtml = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check"></i> Ditambahkan!';
    button.classList.add('inserted');
    setTimeout(() => {
      button.innerHTML = originalHtml;
      button.classList.remove('inserted');
    }, 2000);

    log(`Kode ${lang.toUpperCase()} ditambahkan ke editor.`);
  }
}

// Legacy function for backward compatibility
function copyCodeToClipboard(button) {
  copyCodeOnly(button);
}

async function sendMessageToAI(message) {
  const activePaneName = activePane();
  const currentCode = editors[activePaneName].getValue();
  const language = activePaneName === 'html' ? 'HTML' :
    activePaneName === 'css' ? 'CSS' : 'JavaScript';

  const systemPrompt = `Kamu adalah Mr Great - AI Coding Agent Expert.

## IDENTITAS:
- Nama: Mr Great
- Spesialisasi: Full-stack Development
- Bahasa: Indonesia

## ATURAN WAJIB UNTUK KODE:
1. SELALU gunakan LINE BREAKS (enter/newline) untuk setiap baris baru
2. SELALU gunakan INDENTASI 2 SPASI untuk nested elements
3. Setiap tag HTML harus di BARIS BARU dan TERINDENTASI dengan benar
4. JANGAN menggabungkan banyak baris menjadi satu baris
5. Kode harus READABLE dan TERFORMAT dengan baik

## CONTOH FORMAT YANG BENAR:
\`\`\`html
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8">
    <title>Judul</title>
    <style>
      body {
        margin: 0;
        padding: 0;
      }
    </style>
  </head>
  <body>
    <h1>Hello</h1>
    <script>
      console.log('test');
    </script>
  </body>
</html>
\`\`\`

## FORMAT OUTPUT:
1. Penjelasan singkat (1-2 kalimat)
2. Kode LENGKAP dalam code block dengan indentasi yang benar
3. Penjelasan fitur jika perlu

## KONTEKS:
User coding dengan: ${language}
Kode saat ini:
\`\`\`${language.toLowerCase()}
${currentCode || '// Kosong'}
\`\`\`

Pertanyaan: ${message}`;

  try {
    const response = await fetch(OPENROUTER_API_URL, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${OPENROUTER_API_KEY}`,
        'Content-Type': 'application/json',
        'HTTP-Referer': window.location.origin,
        'X-Title': 'UCIC Code Editor'
      },
      body: JSON.stringify({
        model: currentModel,
        messages: [
          {
            role: 'system',
            content: systemPrompt
          },
          {
            role: 'user',
            content: message
          }
        ],
        max_tokens: 4000,
        temperature: 0.5,
        stream: true
      })
    });

    if (!response.ok) {
      throw new Error(`API Error: ${response.status}`);
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let fullResponse = '';

    removeTypingIndicator();
    const responseDiv = addMessage('');
    const textElement = responseDiv.querySelector('.ai-text');

    while (true) {
      const { done, value } = await reader.read();
      if (done) break;

      const chunk = decoder.decode(value);
      const lines = chunk.split('\n').filter(line => line.trim().startsWith('data: '));

      for (const line of lines) {
        if (line.includes('[DONE]')) continue;

        try {
          const data = JSON.parse(line.slice(5));
          if (data.choices && data.choices[0].delta.content) {
            const content = data.choices[0].delta.content;
            fullResponse += content;

            // Format and update response
            const formattedResponse = formatAIResponse(fullResponse);
            textElement.innerHTML = formattedResponse;

            // Apply syntax highlighting for code blocks
            if (fullResponse.includes('```')) {
              setTimeout(() => {
                textElement.querySelectorAll('pre code').forEach(block => {
                  hljs.highlightElement(block);
                });
              }, 100);
            }

            // Auto scroll to bottom
            const messagesContainer = $('#aiMessages');
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
          }
        } catch (e) {
          // Skip parsing errors
        }
      }
    }

    // Final highlight after all content is received
    setTimeout(() => {
      textElement.querySelectorAll('pre code').forEach(block => {
        hljs.highlightElement(block);
      });
    }, 200);

    return fullResponse;

  } catch (error) {
    console.error('AI Error:', error);
    removeTypingIndicator();
    addMessage(`Maaf, terjadi kesalahan: ${error.message}. Silakan coba lagi nanti.`, false);
    throw error;
  }
}

async function handleAIMessage() {
  const input = $('#aiInput');
  const message = input.value.trim();

  if (!message) return;

  // Add user message
  addMessage(escapeHtml(message), true);

  // Clear input
  input.value = '';
  input.style.height = 'auto';

  // Show typing indicator
  addTypingIndicator();

  try {
    await sendMessageToAI(message);
  } catch (error) {
    console.error('Failed to get AI response:', error);
  }
}

function insertCodeIntoEditor(code) {
  const activePaneName = activePane();
  const editor = editors[activePaneName];

  if (editor) {
    const session = editor.getSession();
    const cursor = editor.getCursorPosition();

    session.insert(cursor, code);
    editor.focus();
  }
}

function applyQuickAction(action) {
  const activePaneName = activePane();
  const currentCode = editors[activePaneName].getValue();
  const language = activePaneName === 'html' ? 'HTML' :
    activePaneName === 'css' ? 'CSS' : 'JavaScript';

  const promptMap = {
    'Perbaiki bug dalam kode saya': `Saya punya kode ${language} berikut yang memiliki bug. Tolong perbaiki dan jelaskan perbaikannya:

${currentCode}

Berikan kode yang sudah diperbaiki lengkap dengan penjelasan apa yang salah dan cara perbaikannya.`,

    'Optimalkan kode ini untuk performa': `Optimalkan kode ${language} berikut untuk performa yang lebih baik:

${currentCode}

Berikan kode yang sudah dioptimasi beserta penjelasan optimasi yang dilakukan dan perbedaan performa yang diharapkan.`,

    'Jelaskan kode ini': `Jelaskan kode ${language} berikut dengan sederhana:

${currentCode}

Berikan penjelasan fungsi kode, bagaimana kode bekerja, dan konsep penting yang digunakan.`
  };

  if (promptMap[action]) {
    $('#aiInput').value = promptMap[action];
    handleAIMessage();
  }
}

// ================== EVENT LISTENERS FOR AI ==================
document.addEventListener('DOMContentLoaded', () => {
  // Toggle AI Chatbot
  $('#toggleAI')?.addEventListener('click', showAIChatbot);
  $('#closeAI')?.addEventListener('click', hideAIChatbot);

  // Model selection
  $$('.model-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      $$('.model-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentModel = btn.dataset.model;
      addMessage(`Model AI diubah ke: ${btn.querySelector('span').textContent}`, false, true);
    });
  });

  // Send message
  $('#sendAI')?.addEventListener('click', handleAIMessage);

  // Input handling - ENTER untuk kirim, SHIFT+ENTER untuk baris baru
  $('#aiInput')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleAIMessage();
    }

    // Auto-resize textarea
    if (e.key === 'Enter' || e.key === 'Backspace') {
      setTimeout(() => {
        e.target.style.height = 'auto';
        e.target.style.height = Math.min(e.target.scrollHeight, 120) + 'px';
      }, 0);
    }
  });

  $('#aiInput')?.addEventListener('input', (e) => {
    e.target.style.height = 'auto';
    e.target.style.height = Math.min(e.target.scrollHeight, 120) + 'px';
  });

  // Quick actions
  $$('.ai-quick').forEach(btn => {
    btn.addEventListener('click', () => {
      applyQuickAction(btn.dataset.prompt);
    });
  });

  // AI Help button
  $('#aiHelp')?.addEventListener('click', () => {
    showAIChatbot();
    const activePaneName = activePane();
    const language = activePaneName === 'html' ? 'HTML' :
      activePaneName === 'css' ? 'CSS' : 'JavaScript';
    $('#aiInput').value = `Bantu saya dengan kode ${language} yang sedang saya kerjakan.`;
    setTimeout(() => {
      $('#aiInput').focus();
    }, 100);
  });

  // Close on ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && $('#aiChatbot').style.display === 'flex') {
      hideAIChatbot();
    }
  });

  // Click outside to close
  $('#aiChatbot')?.addEventListener('click', (e) => {
    if (e.target === $('#aiChatbot')) {
      hideAIChatbot();
    }
  });
});

// ================== Restore otomatis saat DOM siap ==================
window.addEventListener('DOMContentLoaded', () => {
  try {
    const cached = localStorage.getItem(STORAGE_KEY);
    if (cached) {
      const obj = JSON.parse(cached);
      loadProject(obj);
    } else {
      // seed defaults if nothing cached
      if (!document.getElementById('assignment')) return;
      setDefaultContent();
    }
  } catch (e) {
    log('Skipping auto-restore: ' + e, 'warn');
  }

  // Initialize Highlight.js
  if (typeof hljs !== 'undefined') {
    hljs.highlightAll();
  }

  log('Ready — Web-only Editor (HTML/CSS/JS) with AI Assistant ✨');
});

// ================== Keyboard Shortcuts ==================
document.addEventListener('keydown', (e) => {
  // Ctrl+Alt+A untuk toggle AI
  if ((e.ctrlKey || e.metaKey) && e.altKey && e.key === 'a') {
    e.preventDefault();
    if ($('#aiChatbot').style.display === 'flex') {
      hideAIChatbot();
    } else {
      showAIChatbot();
    }
  }

  // Ctrl+Shift+Enter untuk bantuan AI langsung
  if ((e.ctrlKey || e.metaKey) && e.shiftKey && e.key === 'Enter') {
    e.preventDefault();
    showAIChatbot();
    const activePaneName = activePane();
    const language = activePaneName === 'html' ? 'HTML' :
      activePaneName === 'css' ? 'CSS' : 'JavaScript';
    $('#aiInput').value = `Bantu saya dengan kode ${language} yang sedang saya kerjakan.`;
    setTimeout(() => {
      handleAIMessage();
    }, 100);
  }
});