<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Kode Editor – UCIC</title>
  <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
  <meta name="description" content="Interactive web code editor supporting HTML, CSS, and JavaScript with live preview and simple validation tests inside the browser." />
  
    <!-- Optimasi koneksi ke CDN (agar load lebih cepat) -->
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
  <!-- Menghubungkan file CSS eksternal -->
  <link rel="stylesheet" href="/Website/public/css/editor.css" />
  <!-- Font Awesome untuk icon -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body>

  <!-- =================== HEADER =================== -->
  <header>
    <div class="container row">

      <!-- Bagian kiri header: logo dan judul -->
      <div class="brand">
        
        <div class="logo">
          <img src="/Website/public/images/LOGO-2.png" alt="">
        </div>

        <div class="title">Kode Editor – Pemrograman Internet UCIC</div>
      
      </div>

      <!-- Bagian kanan header: tombol aksi -->
      <div class="row">
        <button class="btn secondary" id="saveBtn" title="Save work locally"><span>Menyimpan</span></button>
        <button class="btn secondary" id="loadBtn" title="Load work file"><span>Masukan File</span></button>
        <input id="openFile" type="file" accept="application/json" hidden>
        <!-- Tombol toggle chatbot AI -->
        <button class="btn ai-toggle" id="toggleAI">
          <i class="fas fa-robot"></i>
          <span>AI Assistant</span>
        </button>
      </div>

    </div>
  </header>

  <!-- =================== MAIN CONTENT =================== -->
  <main>


    <!-- === PANEL KIRI: Penugasan dan Tes Validasi === -->
    <aside class="card panel stack">
      <h2>Tugas / Penugasan</h2>

      <!-- Area input teks untuk deskripsi tugas -->
      <textarea id="assignment" class="text" placeholder="Tulis deskripsi tugas di sini..."></textarea>

      <div class="stack">
        <label for="testArea">Tes validasi (hanya JavaScript – opsional)</label>
        <textarea id="testArea" class="text" placeholder="Tulis tes sederhana untuk ditambahkan setelah kode mahasiswa CIC untuk memeriksa solusinya."></textarea>
      </div>

      <!-- Petunjuk penggunaan shortcut -->
      <div class="muted">
        Catatan: <span class="kbd">Ctrl</span> + <span class="kbd">S</span> untuk menyimpan,
        <span class="kbd">Ctrl</span> + <span class="kbd">Enter</span> untuk menjalankan.
      </div>

    </aside>

    <!-- === BAGIAN TENGAH: Editor dan Preview === -->
    <section class="stack" id="web-only">
      <div id="webEditors" class="stack card panel">
        <div class="row">
          <h2>HTML / CSS / JS</h2>

          <!-- Tombol menjalankan kode dan membuka preview -->
          <div class="row">
            <button class="btn ok" id="runWeb">Jalan Keun</button>
            <button class="btn secondary" id="openPreview">Buka preview di window</button>
            <!-- Tombol bantuan AI untuk editor aktif -->
            <button class="btn ai-help" id="aiHelp">
              <i class="fas fa-magic"></i>
              <span>Bantuan AI</span>
            </button>
          </div>
        </div>

        <!-- Tab navigasi antar editor -->
        <div class="tabs" id="webTabs" role="tablist" aria-label="Web editors">
          <button class="tab active" role="tab" aria-selected="true" tabindex="0" data-pane="html">HTML</button>
          <button class="tab" role="tab" aria-selected="false" tabindex="-1" data-pane="css">CSS</button>
          <button class="tab" role="tab" aria-selected="false" tabindex="-1" data-pane="js">JavaScript</button>
        </div>

        <!-- Editor Ace untuk masing-masing bahasa -->
        <div class="editor-wrap" data-pane="html"><div id="ed_html" class="editor"></div></div>
        <div class="editor-wrap" data-pane="css" hidden><div id="ed_css" class="editor"></div></div>
        <div class="editor-wrap" data-pane="js" hidden><div id="ed_js" class="editor"></div></div>

        <!-- Iframe untuk menampilkan hasil output -->
        <div class="stack">
          <h3>Hasil Tampilan Kode Kamu</h3>
          <iframe id="preview" class="preview" sandbox="allow-scripts allow-same-origin allow-modals"></iframe>
          <!-- sandbox mencegah script berbahaya berjalan di luar iframe -->
        </div>
        </div>
      </div>
    </section>

    <!-- === PANEL KANAN: Output dan Log === -->
    <aside class="card panel stack">
      <h2>Output</h2>
      <div id="output" class="out" aria-live="polite"></div>
      <div class="row">
        <button class="btn warn" id="runTests">Jalankan</button>
        <button class="btn err" id="clearOut">Hapus</button>
      </div>
      <h3>Catatan</h3>
      <ul class="muted" style="margin:0 0 8px 0; padding-inline-start:18px">
        <li>Segala sesuatunya berjalan di dalam browser dan dalam sandbox.</li>
        <li>Anda dapat menyimpan pekerjaan sebagai file JSON dan memulihkannya.</li>
      </ul>
    </aside>

  </main>

  <!-- =================== AI CHATBOT OVERLAY =================== -->
  <div class="ai-chatbot-overlay" id="aiChatbot">
    <div class="ai-chatbot-container card">
      <!-- Header Chatbot -->
      <div class="ai-chatbot-header row">
        <div class="row">
          <div class="ai-icon">
            <i class="fas fa-robot"></i>
          </div>
          <div>
            <h3 style="margin:0">AI Code Assistant</h3>
            <div class="muted" style="font-size:12px">Seperti GitHub Copilot untuk membantu pemrograman</div>
          </div>
        </div>
        <button class="btn secondary ai-close" id="closeAI">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Model Selection -->
      <div class="ai-model-selector stack">
        <label>Pilih Model AI:</label>
        <div class="row model-buttons">
          <button class="model-btn active" data-model="nvidia/nemotron-3-nano-30b-a3b:free">
            <span>Nemotron 3</span>
          </button>
          <button class="model-btn" data-model="z-ai/glm-4.5-air:free">
            <span>GLM 4.5 Air</span>
          </button>
          <button class="model-btn" data-model="openai/gpt-oss-20b:free">
            <span>Open AI OS</span>
          </button>
          <button class="model-btn" data-model="google/gemma-3-27b-it:free">
            <span>Gemma 3</span>
          </button>
          <button class="model-btn" data-model="meta-llama/llama-3.3-70b-instruct:free">
            <span>Llama 3.3</span>
          </button>
        </div>
      </div>

      <!-- Chat Messages -->
      <div class="ai-chat-messages" id="aiMessages">
        <div class="ai-message ai-system">
          <div class="ai-avatar">
            <i class="fas fa-robot"></i>
          </div>
          <div class="ai-content">
            <div class="ai-name">AI Assistant</div>
            <div class="ai-text">Halo! Saya AI Assistant yang akan membantu Anda dalam pemrograman. Saya bisa membantu:
              - Memperbaiki bug dalam kode
              - Menjelaskan konsep pemrograman
              - Membuat kode baru sesuai permintaan
              - Optimasi kode yang sudah ada
              Pilih model AI di atas dan mulai bertanya!
            </div>
          </div>
        </div>
      </div>

      <!-- Chat Input -->
      <div class="ai-chat-input stack">
        <div class="row">
          <textarea 
            id="aiInput" 
            class="text ai-input" 
            placeholder="Tanyakan tentang kode Anda atau minta bantuan pemrograman... (Enter untuk kirim, Shift+Enter untuk baris baru)"
            rows="2"
          ></textarea>
          <button class="btn ok ai-send" id="sendAI">
            <i class="fas fa-paper-plane"></i>
          </button>
        </div>
        <div class="row ai-quick-actions">
          <button class="btn secondary ai-quick" data-prompt="Perbaiki bug dalam kode saya">
            <i class="fas fa-bug"></i>
            <span>Perbaiki Bug</span>
          </button>
          <button class="btn secondary ai-quick" data-prompt="Optimalkan kode ini untuk performa">
            <i class="fas fa-tachometer-alt"></i>
            <span>Optimasi</span>
          </button>
          <button class="btn secondary ai-quick" data-prompt="Jelaskan kode ini">
            <i class="fas fa-question-circle"></i>
            <span>Jelaskan</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- =================== FOOTER =================== -->
  <div class="footer">© 2025 Muhammad Arif Triyana — All rights reserved</div>

  <!-- =================== SCRIPT =================== -->
  <!-- Library eksternal Ace Editor untuk editor kode -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.43.2/ace.js"
    crossorigin="anonymous"
    referrerpolicy="no-referrer">
  </script>
  <script>
    if (typeof ace === 'undefined') {
      var s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/ace-builds@1.43.2/src-min/ace.js';
      document.head.appendChild(s);
    }
  </script>
  
  <!-- Highlight.js untuk syntax highlighting -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/styles/atom-one-dark.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/highlight.min.js"></script>
  
  <!-- File JavaScript utama yang mengatur logika editor -->
  <script src="/Website/public/js/editor.js"></script>
</body>
</html>