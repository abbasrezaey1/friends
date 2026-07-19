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
    <link rel="stylesheet" href="/css/learn.css?v=6">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#FB7701">
    <link rel="icon" href="/img/home.png" type="image/png">
    <link rel="apple-touch-icon" href="/img/home.png">
</head>

<body class="bg-color temu-app">

    <input type="hidden" id="value_previous" value="">
    <input type="hidden" id="value_next" value="">

    <header class="temu-topbar" aria-label="Temu-style header">
        <div class="temu-logo" aria-hidden="true">temu</div>
        <div class="temu-search" aria-hidden="true">Search German words…</div>
        <button type="button" id="addCardButton" class="add-card-button" aria-label="Add new card">
            +
        </button>
    </header>

    <main id="pageSlider" class="card-slider">

        <article class="temu-pdp" id="cardArea">

            <div class="temu-pdp__gallery" id="cardImageWrap" aria-hidden="true">
                <div class="temu-thumbs" aria-hidden="true">
                    <span class="temu-thumb is-active"></span>
                    <span class="temu-thumb"></span>
                    <span class="temu-thumb"></span>
                </div>
                <div class="temu-main-media">
                    <img id="cardImage" class="temu-main-media__img is-hidden" src="" alt="">
                    <div id="cardImagePlaceholder" class="temu-main-media__placeholder">
                        <span>DE</span>
                    </div>
                </div>
            </div>

            <div class="temu-pdp__buybox">

                <div class="temu-trust-row" aria-hidden="true">
                    <span class="temu-pill temu-pill--green">No import charges</span>
                    <span class="temu-pill temu-pill--green">Local warehouse</span>
                </div>

                <h1 class="temu-pdp__title bw" id="name">Was Machen Sie denn da?</h1>

                <div class="temu-ship-flag" aria-hidden="true">
                    <span class="temu-flag" aria-hidden="true"></span>
                    Ships from Germany
                </div>

                <div class="temu-social" aria-hidden="true">
                    <span id="cardSold">4.5K+ sold</span>
                    <span class="temu-dot">|</span>
                    <span>Sold by trader</span>
                    <span class="temu-rating">
                        <strong id="cardRating">4.8</strong>
                        <span class="temu-stars" aria-hidden="true">★★★★★</span>
                    </span>
                </div>

                <div class="temu-bestseller" aria-hidden="true">
                    #<span id="cardRank">36</span> BEST-SELLING ITEM
                    <span class="temu-bestseller__sep">|</span>
                    Past 6 months in German Learning
                </div>

                <div class="temu-price-block">
                    <div class="temu-price-main">
                        <span class="temu-price" id="cardPrice">22,95€</span>
                        <span class="temu-vat">VAT included</span>
                    </div>
                    <div class="temu-pay-later" aria-hidden="true">
                        <span>Pay <strong>0,00€</strong> today</span>
                        <span class="temu-pay-logos">PayPal · Klarna</span>
                    </div>
                    <div class="temu-was-row">
                        <span class="temu-price-was" id="cardPriceWas">89,99€</span>
                        <span class="temu-off" id="cardPriceOff">-74%</span>
                    </div>
                </div>

                <div class="temu-top-picks" aria-hidden="true">
                    <div class="temu-top-picks__head">TOP PICKS</div>
                    <div class="temu-top-picks__body">
                        <div class="temu-top-picks__thumb" id="topPickThumb"></div>
                        <div class="temu-top-picks__meta">
                            <div class="temu-top-picks__qty">🔥 Flash deal</div>
                            <div class="temu-qty">Qty 1 ▾</div>
                        </div>
                        <button type="button" class="temu-btn temu-btn--orange temu-btn--mini" id="buyNowMini">Buy now</button>
                    </div>
                </div>

                <div class="temu-cta">
                    <button type="button" class="temu-btn temu-btn--outline" id="likeButton" aria-label="Like">
                        Add to cart
                    </button>
                    <button type="button" class="temu-btn temu-btn--orange" id="replayButton" aria-label="Replay audio">
                        Buy now
                    </button>
                </div>

                <div class="temu-ship-box" aria-hidden="true">
                    <div class="temu-ship-box__row">
                        <span class="temu-truck">🚚</span>
                        <div>
                            <div>Ships from this seller</div>
                            <div class="temu-ship-fast">Fastest: <strong>2 BUSINESS DAYS</strong></div>
                        </div>
                    </div>
                    <div class="temu-ship-earliest">Ships EARLIEST IN 5H</div>
                    <ul class="temu-checks">
                        <li>Standard: FREE shipping over 29€</li>
                        <li>No import charges · Delivery guarantee</li>
                        <li>Safe payments · Secure privacy</li>
                    </ul>
                    <div class="temu-service-pills">
                        <span>Free returns</span>
                        <span>5,00€ Credit for delay</span>
                        <span>Return if item damaged</span>
                        <span>15-day no update refund</span>
                    </div>
                </div>

                <div class="temu-desc-block">
                    <div class="temu-desc-block__label">Product description</div>
                    <p class="temu-desc" id="meaning">What do you do there?</p>
                </div>

                <p class="temu-swipe-hint" aria-hidden="true">← swipe for next item →</p>

            </div>

        </article>

    </main>

    <footer class="temu-footer" aria-hidden="true">
        <div class="temu-footer__label">We accept</div>
        <div class="temu-footer__pays">
            <span>PayPal</span><span>VISA</span><span>Mastercard</span>
            <span>Amex</span><span>Klarna</span><span>Apple Pay</span>
            <span>Google Pay</span>
        </div>
        <div class="temu-footer__copy">© Whaleco Inc. · Terms · Privacy</div>
    </footer>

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
    <script src="/js/learn.js?v=6"></script>
<script>
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('/sw.js');
}
</script>
</body>
</html>