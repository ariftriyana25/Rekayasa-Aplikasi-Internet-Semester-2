<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuis Sobat Catur Insan Cendikia</title>
    <link rel="shortcut icon" href="/Website/public/images/UCIC L.png">
    <!--linking boxicons untuk icons-->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!--linking google fonts untuk icons-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link rel="stylesheet" href="/Website/public/css/quiz.css">

</head>
<body>
    <!--QUiz Configuration Container-->
    <div class="config-container">
        <h2 class="config-title">KUIS DULU YUK !!! 😉</h2>

        <div class="config-option">
            <h4 class="option-title">Pilih Kategori</h4>
            <div class="category-options">
                <button class="category-option active">HTML</button>
                <button class="category-option">CSS</button>
                <button class="category-option">JavaScript</button>
                <button class="category-option">PHP</button>
            </div>
        </div>

        <div class="config-option">
            <h4 class="option-title">Jumlah Pertanyaan</h4>
            <div class="question-options">
                <button class="question-option active">5</button>
                <button class="question-option">10</button>
                <button class="question-option">15</button>
                <button class="question-option">20</button>
                <button class="question-option">25</button>
            </div>
        </div>

        <button class="start-quiz-btn">Mulai Kuis</button>
    </div>

    <!--Quiz Container-->
    <div class="quiz-container">
        <header class="quiz-header">
            <h2 class="quiz-title">Kuis Sobat Catur Insan Cendikia😍</h2>
            <div class="quiz-timer">
                <span class="material-symbols-rounded">timer</span>
                <p class="time-duration">15s</p>
            </div>
        </header>

        <div class="quiz-content">
            <h1 class="question-text"></h1>
            <ul class="answer-options"></ul>
        </div>

        <div class="quiz-footer">
            <p class="question-status"></p>
            <button class="next-question-btn">
                Next
                <span class="material-symbols-rounded">arrow_right_alt</span>
            </button>
        </div>
    </div>

    <!--Result COntainer-->
    <div class="result-container">
        <img src="/Website/public/images/quiz-over.png" class="result-img">
        <h2 class="result-title"> Yey, Kuis selesai! 👏🥳</h2>
        <p class="result-message"></p>
        <button class="try-again-btn">Coba Lagi</button>
    </div>

    <script src="/Website/public/js/questions.js"></script>
    <script src="/Website/public/js/script.js"></script>
</body>
</html>