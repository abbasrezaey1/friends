<?php

require_once __DIR__ . '/../config/db.php';

$nextCardNumber = 1;

try {
    $stmt = $conn->prepare("
        SELECT * FROM `300friends`
        ORDER BY n DESC
        LIMIT 1
    ");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $nextCardNumber = $row ? (int)$row['n'] + 1 : 1;
} catch (PDOException $e) {
    // keep default
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learn German</title>
    <link rel="stylesheet" href="/css/learn.css?v=3">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#111111">
    <link rel="icon" href="/img/home.png" type="image/png">
    <link rel="apple-touch-icon" href="/img/home.png">
</head>

<body class="bg-color">

    <input type="hidden" id="value_previous" value="">
    <input type="hidden" id="value_next" value="">

    <button type="button" id="addCardButton" class="add-card-button" aria-label="Add new card">
        +
    </button>

    <div id="cardImageWrap" class="card-bg is-hidden" aria-hidden="true">
        <img id="cardImage" class="card-bg__img" src="" alt="">
        <div class="card-bg__scrim"></div>
    </div>

    <main id="pageSlider" class="card-slider">

        <div class="content">

            <div id="cardArea">

                <div class="bw" id="name">
                    Was Machen Sie denn da?
                </div>

                <div id="meaning">
                    What do you do there?
                </div>

                <button type="button" id="replayButton" class="replay-button" aria-label="Replay audio">
                    <span class="replay-button__icon" aria-hidden="true">
<svg viewBox="0 0 320 320" width="43" height="43" role="presentation" focusable="false">
  <path
    fill="none"
    stroke="currentColor"
    stroke-width="20"
    stroke-linecap="round"
    stroke-linejoin="round"
    d="M48 165a115 115 0 1 0 25-72"
  />

  <path
    fill="none"
    stroke="currentColor"
    stroke-width="20"
    stroke-linecap="round"
    stroke-linejoin="round"
    d="M62 57 52 108 103 96"
  />

  <path
    fill="none"
    stroke="currentColor"
    stroke-width="20"
    stroke-linecap="round"
    stroke-linejoin="round"
    d="M131 121v78c0 12 13 19 23 12l62-39c9-6 9-19 0-25l-62-39c-10-7-23 0-23 13z"
  />
</svg>
                    </span>
                </button>

                <button id="likeButton" class="replay-button replay-button--heart" type="button" aria-label="Like">
                    <span class="replay-button__icon" aria-hidden="true">❤</span>
                </button>

            </div>

        </div>

    </main>

    <audio id="myAudio">
        <source id="voice" src="" type="audio/mp3">
    </audio>

    <input type="hidden" id="nextCardN" value="<?php echo (int)$nextCardNumber; ?>">

    <div id="editModal" class="edit-modal">
        <div class="edit-box">

            <h2 id="editModalTitle">Edit Card</h2>

            <button type="button" id="deleteCard" class="edit-delete-icon is-hidden" aria-label="Delete card">
                ×
            </button>

            <input type="hidden" id="editModalMode" value="edit">

            <input type="hidden" id="editN">
            <input type="hidden" id="editAudioData">
            <input type="hidden" id="deleteVoice" value="0">
            <input type="hidden" id="editImageData">
            <input type="hidden" id="deleteImage" value="0">

            <input type="text" id="editName" placeholder="German text">
            <input type="text" id="editMeaning" placeholder="English meaning">

            <div class="image-upload">
                <div id="imagePreviewWrap" class="image-preview-wrap is-hidden">
                    <img id="editImagePreview" class="image-preview" src="" alt="Card image preview">
                    <button type="button" id="removeImage" class="image-remove" aria-label="Remove image">×</button>
                </div>

                <label class="image-upload-btn" for="editImageInput">
                    <span class="image-upload-btn__icon" aria-hidden="true">🖼</span>
                    <span id="imageUploadLabel">Add image</span>
                </label>
                <input type="file" id="editImageInput" accept="image/*,.heic,.heif,.avif,.bmp" hidden>
            </div>

            <p id="voiceStatusText" class="edit-modal__voice-status is-hidden" aria-live="polite"></p>

            <div id="voiceTag" class="edit-modal__tag is-hidden">
                <span id="voiceAttachedLabel" class="edit-modal__tag-label">Voice saved</span>
                <span id="voiceFileName" class="edit-modal__tag-file"></span>
                <button type="button" id="removeVoiceTag" aria-label="Remove saved voice">×</button>
            </div>

            <div id="recordControls" class="edit-modal__record is-hidden">
                <button type="button" id="voiceRecordToggle" class="voice-record-btn" aria-label="Record voice">
                    <span class="voice-record-btn__mic" aria-hidden="true">&#128068;</span>
                    <span class="voice-record-btn__stop" aria-hidden="true">&#9632;</span>
                </button>
                <span id="recordHint" class="voice-record-hint">Tap to record</span>
            </div>

            <audio id="editAudioPreview" class="edit-modal__audio-preview is-hidden" controls></audio>

            <div class="edit-actions">
                <button type="button" id="saveEdit">Save</button>
                <button type="button" id="closeEdit">Close</button>
            </div>

            <div id="deleteConfirm" class="delete-confirm is-hidden" role="dialog" aria-modal="true" aria-label="Confirm delete">
                <div class="delete-confirm__text">Are you sure you want to delete this card?</div>
                <div class="delete-confirm__actions">
                    <button type="button" id="confirmDelete" class="delete-confirm__danger">Yes, delete</button>
                    <button type="button" id="cancelDelete" class="delete-confirm__cancel">Cancel</button>
                </div>
            </div>

            <div id="modalToast" class="modal-toast is-hidden" role="status" aria-live="polite"></div>

        </div>
    </div>

    <script src="/js/jquery-2.1.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/hammer.js/2.0.8/hammer.min.js"></script>
    <script src="/js/learn.js?v=3"></script>
<script>
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('/sw.js');
}
</script>
</body>
</html>