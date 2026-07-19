'use strict';

var isLoadingCard = false;
var cardSlider = document.getElementById('pageSlider');
var didSwipe = false;
var pendingImageData = null;
var imageStatusSeq = 0;

function sliderSetVars(tx, ty, rot, opacity) {
    cardSlider.style.setProperty('--tx', tx);
    cardSlider.style.setProperty('--ty', ty);
    cardSlider.style.setProperty('--rot', rot);
    cardSlider.style.setProperty('--opacity', String(opacity));
}

function sliderResetToIdle() {
    cardSlider.classList.remove('card-slider--dragging', 'card-slider--instant');
    sliderSetVars('0px', '0px', '0deg', '1');
}

function sliderSetDragging(on) {
    cardSlider.classList.toggle('card-slider--dragging', on);
}

function sliderSetInstant(on) {
    cardSlider.classList.toggle('card-slider--instant', on);
}

function getPanOpacity(deltaX) {
    var rootStyle = getComputedStyle(document.documentElement);
    var range = parseFloat(rootStyle.getPropertyValue('--card-pan-opacity-range')) || 260;
    var floor = parseFloat(rootStyle.getPropertyValue('--card-pan-opacity-floor')) || 0.25;

    return Math.max(floor, 1 - Math.abs(deltaX) / range);
}

function openEditModal() {
    $('#editModal').addClass('is-open');
}

function closeEditModal() {
    abortActiveVoiceRecording();
    /* Stop any currently playing deck audio */
    var deckAudio = document.getElementById('myAudio');
    if (deckAudio) {
        deckAudio.pause();
        deckAudio.currentTime = 0;
    }
    $('#editModal').removeClass('is-open');
}

function showModalToast(message, type) {
    var toast = $('#modalToast');

    toast
        .removeClass('is-hidden modal-toast--success modal-toast--error')
        .addClass(type === 'error' ? 'modal-toast--error' : 'modal-toast--success')
        .text(message);

    window.clearTimeout(showModalToast._timer);
    showModalToast._timer = window.setTimeout(function () {
        toast.addClass('is-hidden');
    }, 1400);
}

var audioUnlockPendingNumber = null;

function clearAudioUnlockListeners() {
    $(document).off('.audioUnlock');
    $(document).removeData('audioUnlockBound');
}

function queueAudioUnlockRetry(cardNumber) {
    if (!cardNumber) {
        return;
    }

    audioUnlockPendingNumber = String(cardNumber);

    if ($(document).data('audioUnlockBound')) {
        return;
    }

    $(document).data('audioUnlockBound', true);

    $(document).on(
        'pointerdown.audioUnlock touchend.audioUnlock keydown.audioUnlock',
        function () {
            $(document).off('.audioUnlock');
            $(document).removeData('audioUnlockBound');

            var pending = audioUnlockPendingNumber;
            audioUnlockPendingNumber = null;

            if (pending) {
                setAndPlayAudio(pending);
            }
        }
    );
}

function attemptPlayAudioElement(audio, cardNumberForRetry) {
    var playPromise = audio.play();

    if (playPromise === undefined) {
        clearAudioUnlockListeners();
        return;
    }

    playPromise
        .then(function () {
            clearAudioUnlockListeners();
            audioUnlockPendingNumber = null;
        })
        .catch(function () {
            if (cardNumberForRetry) {
                queueAudioUnlockRetry(cardNumberForRetry);
            }
        });
}

function triggerTextShine() {
    var nameEl = $('#name');
    var meaningEl = $('#meaning');

    nameEl.removeClass('is-shining');
    meaningEl.removeClass('is-shining');

    /* Restart animation reliably */
    void nameEl[0] && nameEl[0].offsetWidth;
    void meaningEl[0] && meaningEl[0].offsetWidth;

    nameEl.addClass('is-shining');
    meaningEl.addClass('is-shining');

    window.clearTimeout(triggerTextShine._timer);
    triggerTextShine._timer = window.setTimeout(function () {
        nameEl.removeClass('is-shining');
        meaningEl.removeClass('is-shining');
    }, 650);
}

function playCurrentAudio() {
    var audio = document.getElementById('myAudio');
    var n = $('#value_previous').val();

    audio.currentTime = 0;

    attemptPlayAudioElement(audio, n || null);
    triggerTextShine();
}

var audioHeadController = null;
var audioLoadSeq = 0;

function setAndPlayAudio(number) {
    clearAudioUnlockListeners();
    audioUnlockPendingNumber = null;

    var audio = document.getElementById('myAudio');
    var audioSource = document.getElementById('voice');
    var nStr = String(number);

    audio.pause();
    audio.currentTime = 0;

    audio.onerror = null;

    audioLoadSeq += 1;
    var seq = audioLoadSeq;

    if (audioHeadController) {
        audioHeadController.abort();
    }

    audioHeadController = new AbortController();

    var webmUrl = '/audio/' + nStr + '.webm';
    var mp3Url = '/audio/' + nStr + '.mp3';

    function setSource(url, type) {
        /* Cache-bust so overwriting audio/{n} plays the latest file */
        var bustUrl = url + '?v=' + Date.now();
        audioSource.type = type;
        audioSource.src = bustUrl;
        audio.load();
        attemptPlayAudioElement(audio, nStr);
    }

    /* Determine which file exists instead of relying on media error events. */
    fetch(webmUrl, { method: 'HEAD', signal: audioHeadController.signal })
        .then(function (res) {
            if (seq !== audioLoadSeq) {
                return;
            }

            if (res && res.ok) {
                setSource(webmUrl, 'audio/webm');
            } else {
                setSource(mp3Url, 'audio/mpeg');
            }
        })
        .catch(function () {
            if (seq !== audioLoadSeq) {
                return;
            }

            /* If HEAD isn't supported, default to MP3 (older cards). */
            setSource(mp3Url, 'audio/mpeg');
        });

    triggerTextShine();
}

function getRequest(direction) {
    if (direction === 'next') {
        return {
            url: '/api/get_next_card.php',
            data: {
                n_next: $('#value_next').val()
            }
        };
    }

    return {
        url: '/api/get_previous_card.php',
        data: {
            n_previous: $('#value_previous').val()
        }
    };
}

function formatEuro(amount) {
    return amount.toFixed(2).replace('.', ',') + '€';
}

function randomTemuPrice() {
    var cents = 99 + Math.floor(Math.random() * 2899);
    var price = cents / 100;
    var was = price * (2.8 + Math.random() * 4.2);
    var off = Math.min(95, Math.max(40, Math.round((1 - price / was) * 100)));
    var soldK = (0.4 + Math.random() * 8.5).toFixed(1).replace('.', ',');
    var rank = 1 + Math.floor(Math.random() * 99);
    var rating = (4.5 + Math.random() * 0.5).toFixed(1);

    return {
        price: formatEuro(price),
        was: formatEuro(was),
        off: '-' + off + '%',
        sold: soldK + 'K+ sold',
        rank: String(rank),
        rating: rating
    };
}

function updateCard(result) {
    $('#value_previous').val(result[0]);
    $('#name').text(result[1]);
    $('#meaning').text(result[2]);
    $('#value_next').val(result[3]);

    var deal = randomTemuPrice();
    $('#cardPrice').text(deal.price);
    $('#cardPriceWas').text(deal.was);
    $('#cardPriceOff').text(deal.off);
    $('#cardSold').text(deal.sold);
    $('#cardRank').text(deal.rank);
    $('#cardRating').text(deal.rating);

    /* Prefer imageUrl from card API (index 5); fall back to status probe */
    if (Object.prototype.hasOwnProperty.call(result, '5') || result.length > 5) {
        setCardImage(result[5] || null);
    } else {
        setCardImageFromN(result[0]);
    }
}

function setCardImage(url) {
    var img = $('#cardImage');
    var placeholder = $('#cardImagePlaceholder');
    var thumb = $('#topPickThumb');

    if (url) {
        var bust = url + (url.indexOf('?') >= 0 ? '&' : '?') + 'v=' + Date.now();
        img.attr('src', bust).removeClass('is-hidden');
        placeholder.addClass('is-hidden');
        thumb.css('background-image', 'url("' + bust + '")');
        $('.temu-thumb').css('background-image', 'url("' + bust + '")');
        $('#cardImageWrap').attr('aria-hidden', 'false');
        document.body.classList.add('has-card-image');
    } else {
        img.removeAttr('src').addClass('is-hidden');
        placeholder.removeClass('is-hidden');
        thumb.css('background-image', '');
        $('.temu-thumb').css('background-image', '');
        $('#cardImageWrap').attr('aria-hidden', 'true');
        document.body.classList.remove('has-card-image');
    }
}

function probeCardImageUrl(n, done) {
    var exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    var i = 0;

    function tryNext() {
        if (i >= exts.length) {
            done(null);
            return;
        }

        var url = '/img/cards/' + n + '.' + exts[i++];
        var img = new Image();

        img.onload = function () {
            done(url);
        };

        img.onerror = function () {
            tryNext();
        };

        img.src = url + '?probe=' + Date.now();
    }

    tryNext();
}

function setCardImageFromN(n) {
    imageStatusSeq += 1;
    var seq = imageStatusSeq;

    if (!n) {
        setCardImage(null);
        return;
    }

    fetchCardMediaStatus(n, function (data) {
        if (seq !== imageStatusSeq) {
            return;
        }

        if (data && data.hasImage && data.imageUrl) {
            setCardImage(data.imageUrl);
            return;
        }

        /* Status failed or said no — still probe disk URLs (avoids wiping a good image on glitches) */
        if (data === null) {
            probeCardImageUrl(n, function (url) {
                if (seq !== imageStatusSeq) {
                    return;
                }
                setCardImage(url);
            });
            return;
        }

        setCardImage(null);
    });
}

function bringCardBack(direction, audioNumber) {
    var startX = direction === 'next' ? '100vw' : '-100vw';
    var startRot =
        direction === 'next'
            ? 'var(--card-enter-rotate-next)'
            : 'var(--card-enter-rotate-prev)';

    sliderSetInstant(true);
    sliderSetVars(startX, 'var(--card-offset-y)', startRot, '0');

    setTimeout(function () {
        sliderSetInstant(false);
        sliderSetVars('0px', '0px', '0deg', '1');

        setAndPlayAudio(audioNumber);

        setTimeout(function () {
            isLoadingCard = false;
            didSwipe = false;
        }, 360);
    }, 30);
}

function loadCard(direction, force) {
    if (isLoadingCard && !force) {
        return;
    }

    isLoadingCard = true;

    var request = getRequest(direction);

    $.ajax({
        type: 'POST',
        url: request.url,
        data: request.data
    })
    .done(function (response) {
        var result;

        try {
            result = typeof response === 'string'
                ? $.parseJSON(response)
                : response;
        } catch (error) {
            console.log('Bad JSON:', response);

            sliderResetToIdle();

            isLoadingCard = false;
            didSwipe = false;

            return;
        }

        if (!result || !result[0]) {
            console.log('Empty result:', result);

            sliderResetToIdle();

            isLoadingCard = false;
            didSwipe = false;

            return;
        }

        updateCard(result);
        bringCardBack(direction, result[0]);
    })
    .fail(function (xhr) {
        console.log('Request failed:', xhr.responseText);

        sliderResetToIdle();

        isLoadingCard = false;
        didSwipe = false;
    });
}

function shouldIgnoreTarget(target) {
    return $(target).closest(
        '#name, #replayButton, #likeButton, #editModal, button, input, audio, a, label'
    ).length > 0;
}

function initTinderSwipe() {
    var hammertime = new Hammer(cardSlider);

    hammertime.get('pan').set({
        direction: Hammer.DIRECTION_ALL,
        threshold: 0
    });

    hammertime.on('panstart', function (event) {
        if (isLoadingCard || shouldIgnoreTarget(event.target)) {
            return;
        }

        didSwipe = false;
        sliderSetDragging(true);
    });

    hammertime.on('panmove', function (event) {
        if (isLoadingCard || shouldIgnoreTarget(event.target)) {
            return;
        }

        if (event.deltaX === 0) {
            return;
        }

        if (Math.abs(event.deltaX) > 8) {
            didSwipe = true;
        }

        var xMulti = event.deltaX * 0.03;
        var yMulti = event.deltaY / 80;
        var rotate = xMulti * yMulti;

        if (Math.abs(rotate) < Math.abs(event.deltaX / 18)) {
            rotate = event.deltaX / 18;
        }

        sliderSetVars(
            event.deltaX + 'px',
            event.deltaY + 'px',
            rotate + 'deg',
            getPanOpacity(event.deltaX)
        );
    });

    hammertime.on('panend pancancel', function (event) {
        if (isLoadingCard || shouldIgnoreTarget(event.target)) {
            return;
        }

        sliderSetDragging(false);

        var keep =
            Math.abs(event.deltaX) < 90 &&
            Math.abs(event.velocityX) < 0.45;

        if (keep) {
            sliderResetToIdle();

            setTimeout(function () {
                didSwipe = false;
            }, 100);

            return;
        }

        var rootStyle = getComputedStyle(document.documentElement);
        var snapDeg =
            parseFloat(rootStyle.getPropertyValue('--card-swipe-rotate-snap')) || 28;
        var rotateMin =
            parseFloat(rootStyle.getPropertyValue('--card-swipe-rotate-min')) || 18;

        var moveOutWidth = document.body.clientWidth * 1.5;
        var toX = event.deltaX > 0 ? moveOutWidth : -moveOutWidth;
        var toY = event.deltaY + (event.velocityY * 220);

        var xm = event.deltaX * 0.03;
        var ym = event.deltaY / 80;
        var rotateOut = xm * ym;

        if (Math.abs(rotateOut) < rotateMin) {
            rotateOut = event.deltaX > 0 ? snapDeg : -snapDeg;
        }

        sliderSetVars(toX + 'px', toY + 'px', rotateOut + 'deg', '0');

        /* Prevent rapid double-swipes during the fly-out window. */
        isLoadingCard = true;

        setTimeout(function () {
            if (event.deltaX < 0) {
                loadCard('next', true);
            } else {
                loadCard('prev', true);
            }
        }, 250);
    });
}

$('#pageSlider').on('click', function (event) {
    if (isLoadingCard || didSwipe || shouldIgnoreTarget(event.target)) {
        return;
    }

    playCurrentAudio();
});

$('#replayButton').on('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    playCurrentAudio();
});

$('#buyNowMini').on('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    playCurrentAudio();
});

$('#likeButton').on('click', function (event) {
    event.preventDefault();
    event.stopPropagation();

    var button = $(this);
    var n = $('#value_previous').val();

    if (!n || parseInt(n, 10) <= 0) {
        return;
    }

    $.ajax({
        type: 'POST',
        url: '/api/like_card.php',
        data: {
            n: n
        }
    })
    .done(function (response) {
        var result = $.parseJSON(response);

        if (result.success) {
            button.addClass('is-pulsing');
            button.one('animationend webkitAnimationEnd', function () {
                button.removeClass('is-pulsing');
            });
        }
    })
    .fail(function () {
        console.log('Like failed.');
    });
});

let editRecorder = null;
let editChunks = [];
let editMicStream = null;
let editVoiceSkipBlob = false;
let editPreviewObjectUrl = null;
let editImageObjectUrl = null;

function clearEditImagePreview() {
    if (editImageObjectUrl) {
        URL.revokeObjectURL(editImageObjectUrl);
        editImageObjectUrl = null;
    }

    pendingImageData = null;
    $('#editImageData').val('');
    $('#editImagePreview').attr('src', '');
    $('#imagePreviewWrap').addClass('is-hidden');
    $('#imageUploadLabel').text('Add image');
    $('#editImageInput').val('');
}

function showEditImagePreview(src, isObjectUrl) {
    if (editImageObjectUrl) {
        URL.revokeObjectURL(editImageObjectUrl);
        editImageObjectUrl = null;
    }

    if (isObjectUrl) {
        editImageObjectUrl = src;
    }

    $('#editImagePreview').attr('src', src);
    $('#imagePreviewWrap').removeClass('is-hidden');
    $('#imageUploadLabel').text('Change image');
}

/**
 * Convert any browser-decodable image to a compressed JPEG data URL
 * so uploads stay small and always match data:image/jpeg;base64,...
 */
function compressImageFile(file, done) {
    var objectUrl = URL.createObjectURL(file);
    var img = new Image();

    img.onload = function () {
        var maxSide = 1280;
        var w = img.naturalWidth || img.width;
        var h = img.naturalHeight || img.height;

        if (!w || !h) {
            URL.revokeObjectURL(objectUrl);
            done(null, 'Could not read image size.');
            return;
        }

        var scale = Math.min(1, maxSide / Math.max(w, h));
        var cw = Math.max(1, Math.round(w * scale));
        var ch = Math.max(1, Math.round(h * scale));

        var canvas = document.createElement('canvas');
        canvas.width = cw;
        canvas.height = ch;

        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, cw, ch);
        ctx.drawImage(img, 0, 0, cw, ch);

        var dataUrl = null;

        try {
            dataUrl = canvas.toDataURL('image/jpeg', 0.85);
        } catch (err) {
            URL.revokeObjectURL(objectUrl);
            done(null, 'This image type cannot be processed in the browser.');
            return;
        }

        URL.revokeObjectURL(objectUrl);

        if (!dataUrl || dataUrl.indexOf('data:image/jpeg') !== 0) {
            done(null, 'Image conversion failed.');
            return;
        }

        done(dataUrl, null);
    };

    img.onerror = function () {
        URL.revokeObjectURL(objectUrl);
        done(null, 'Browser could not open this image. Try JPG or PNG.');
    };

    img.src = objectUrl;
}

function abortActiveVoiceRecording() {
    editVoiceSkipBlob = true;

    if (editRecorder && editRecorder.state === 'recording') {
        editRecorder.stop();
        return;
    }

    editVoiceSkipBlob = false;

    if (editMicStream) {
        editMicStream.getTracks().forEach(function (track) {
            track.stop();
        });
        editMicStream = null;
    }

    $('#voiceRecordToggle').removeClass('voice-record-btn--recording');
    $('#recordHint').text('Tap to record');
}

function resetEditVoiceBox() {
    abortActiveVoiceRecording();

    $('#editAudioData').val('');
    if (editPreviewObjectUrl) {
        URL.revokeObjectURL(editPreviewObjectUrl);
        editPreviewObjectUrl = null;
    }
    $('#editAudioPreview').attr('src', '').addClass('is-hidden');
    $('#deleteVoice').val(0);
    $('#deleteImage').val(0);
    clearEditImagePreview();
    $('#voiceTag').addClass('is-hidden');
    $('#recordControls').addClass('is-hidden');
    $('#voiceStatusText').addClass('is-hidden').text('');
    $('#deleteConfirm').addClass('is-hidden');
    $('#voiceRecordToggle').removeClass('voice-record-btn--recording');
    $('#recordHint').text('Tap to record');
}

function applyVoiceLayoutAdd() {
    $('#voiceStatusText')
        .removeClass('is-hidden')
        .text('No voice yet — tap the circle to record.');
    $('#voiceTag').addClass('is-hidden');
    $('#recordControls').removeClass('is-hidden');
}

function applyVoiceLayoutEdit(n, hasAudio) {
    $('#voiceStatusText').removeClass('is-hidden');

    if (hasAudio) {
        $('#voiceStatusText').text('Voice file is saved for this card.');
        $('#voiceFileName').text(n + '.mp3 · ' + n + '.webm');
        $('#voiceTag').removeClass('is-hidden');
        $('#recordControls').addClass('is-hidden');
    } else {
        $('#voiceStatusText').text('No voice file yet — tap the circle to record.');
        $('#voiceTag').addClass('is-hidden');
        $('#recordControls').removeClass('is-hidden');
    }
}

function applyEditDeleteVisibility() {
    var mode = $('#editModalMode').val();
    $('#deleteCard').toggleClass('is-hidden', mode !== 'edit');
}

function fetchCardMediaStatus(n, done) {
    $.ajax({
        type: 'POST',
        url: '/api/card_audio_status.php',
        data: { n: n }
    })
        .done(function (response) {
            var data = typeof response === 'string' ? $.parseJSON(response) : response;
            done(data || { hasAudio: false, hasImage: false, imageUrl: null });
        })
        .fail(function () {
            done(null);
        });
}

function fetchCardAudioStatus(n, done) {
    fetchCardMediaStatus(n, function (data) {
        if (data === null) {
            done(null);
            return;
        }

        done(Boolean(data.hasAudio));
    });
}


$('#addCardButton').on('click', function (event) {
    event.preventDefault();
    event.stopPropagation();

    $('#editModalMode').val('add');
    $('#editModalTitle').text('Add Card');

    resetEditVoiceBox();

    $('#editN').val($('#nextCardN').val());
    $('#editName').val('');
    $('#editMeaning').val('');
    $('#deleteVoice').val(0);

    applyVoiceLayoutAdd();
    applyEditDeleteVisibility();
    openEditModal();
});

$('#name').on('click', function (event) {
    event.stopPropagation();

    var n = $('#value_previous').val();

    if (!n) {
        return;
    }

    $('#editModalMode').val('edit');
    $('#editModalTitle').text('Edit Card');

    resetEditVoiceBox();

    $('#editN').val(n);
    $('#editName').val($('#name').text().trim());
    $('#editMeaning').val($('#meaning').text().trim());

    openEditModal();
    applyEditDeleteVisibility();

    $('#voiceStatusText')
        .removeClass('is-hidden')
        .text('Checking voice files…');

    fetchCardMediaStatus(n, function (data) {
        if (data === null) {
            $('#voiceStatusText').text(
                'Could not check media files. You can still record / add an image.'
            );
            $('#voiceTag').addClass('is-hidden');
            $('#recordControls').removeClass('is-hidden');
            return;
        }

        applyVoiceLayoutEdit(n, Boolean(data.hasAudio));

        if (data.hasImage && data.imageUrl) {
            showEditImagePreview(data.imageUrl + '?v=' + Date.now(), false);
            $('#deleteImage').val(0);
        }
    });
});

$('#deleteCard').on('click', function () {
    $('#deleteConfirm').removeClass('is-hidden');
});

$('#cancelDelete').on('click', function () {
    $('#deleteConfirm').addClass('is-hidden');
});

$('#confirmDelete').on('click', function () {
    var n = $('#editN').val();

    if (!n) {
        return;
    }

    $.ajax({
        type: 'POST',
        url: '/api/delete_card.php',
        data: { n: n }
    })
        .done(function (response) {
            var result = typeof response === 'string' ? $.parseJSON(response) : response;

            if (result.success) {
                showModalToast('Deleted.', 'success');

                setTimeout(function () {
                    closeEditModal();
                    loadCard('next', true);
                }, 650);
            } else {
                showModalToast(result.error || 'Delete failed.', 'error');
            }
        })
        .fail(function () {
            showModalToast('Delete failed.', 'error');
        });
});

$('#editModal').on('click', function (event) {
    event.stopPropagation();
});

$('#removeVoiceTag').on('click', function () {
    $('#deleteVoice').val(1);
    $('#voiceTag').addClass('is-hidden');
    $('#recordControls').removeClass('is-hidden');
    /* Clear any previously recorded (unsaved) clip so you can re-record cleanly */
    $('#editAudioData').val('');
    if (editPreviewObjectUrl) {
        URL.revokeObjectURL(editPreviewObjectUrl);
        editPreviewObjectUrl = null;
    }
    $('#editAudioPreview').attr('src', '').addClass('is-hidden');
    $('#voiceStatusText')
        .removeClass('is-hidden')
        .text(
            'Current voice will be removed on save. Record a new clip below (optional).'
        );
});

$('#editImageInput').on('change', function (event) {
    var file = event.target.files && event.target.files[0];

    if (!file) {
        return;
    }

    // Allow any image/* plus empty type (some phones omit MIME)
    if (file.type && file.type.indexOf('image/') !== 0) {
        showModalToast('Please choose an image file.', 'error');
        $('#editImageInput').val('');
        return;
    }

    if (file.size > 15 * 1024 * 1024) {
        showModalToast('Image is too large (max 15MB).', 'error');
        $('#editImageInput').val('');
        return;
    }

    $('#imageUploadLabel').text('Processing…');

    compressImageFile(file, function (dataUrl, error) {
        if (error || !dataUrl) {
            showModalToast(error || 'Image failed.', 'error');
            $('#imageUploadLabel').text('Add image');
            $('#editImageInput').val('');
            return;
        }

        $('#editImageData').val('');
        pendingImageData = dataUrl;
        $('#deleteImage').val(0);
        showEditImagePreview(dataUrl, false);
        showModalToast('Image ready.', 'success');
    });
});

$('#removeImage').on('click', function () {
    $('#deleteImage').val(1);
    clearEditImagePreview();
    $('#imageUploadLabel').text('Add image');
});

$('#closeEdit').on('click', function () {
    closeEditModal();
});

$('#voiceRecordToggle').on('click', async function () {
    if (editRecorder && editRecorder.state === 'recording') {
        editVoiceSkipBlob = false;
        editRecorder.stop();
        $('#recordHint').text('Processing…');
        return;
    }

    editChunks = [];
    editVoiceSkipBlob = false;

    try {
        editMicStream = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch (err) {
        showModalToast('Microphone permission is needed to record.', 'error');
        return;
    }

    editRecorder = new MediaRecorder(editMicStream);

    editRecorder.ondataavailable = function (event) {
        editChunks.push(event.data);
    };

    editRecorder.onstop = function () {
        if (editMicStream) {
            editMicStream.getTracks().forEach(function (track) {
                track.stop();
            });
            editMicStream = null;
        }

        $('#voiceRecordToggle').removeClass('voice-record-btn--recording');
        $('#voiceRecordToggle').attr('aria-label', 'Record voice');
        $('#recordHint').text('Tap to record');

        var skip = editVoiceSkipBlob;
        editVoiceSkipBlob = false;

        if (skip) {
            return;
        }

        var blob = new Blob(editChunks, { type: 'audio/webm' });
        if (editPreviewObjectUrl) {
            URL.revokeObjectURL(editPreviewObjectUrl);
        }
        editPreviewObjectUrl = URL.createObjectURL(blob);

        $('#editAudioPreview').attr('src', editPreviewObjectUrl).removeClass('is-hidden');

        var reader = new FileReader();

        reader.onloadend = function () {
            $('#editAudioData').val(reader.result);
        };

        reader.readAsDataURL(blob);

        $('#voiceStatusText')
            .removeClass('is-hidden')
            .text('New recording ready — save to apply.');

        $('#deleteVoice').val(0);
    };

    editRecorder.start();

    $('#voiceRecordToggle').addClass('voice-record-btn--recording');
    $('#voiceRecordToggle').attr('aria-label', 'Stop recording');
    $('#recordHint').text('Tap to stop');
});

$('#saveEdit').on('click', function () {
    var mode = $('#editModalMode').val();
    var nameVal = $('#editName').val().trim();
    var meaningVal = $('#editMeaning').val().trim();
    var audioVal = $('#editAudioData').val();
    var imageVal = pendingImageData || '';
    var deleteImageVal = $('#deleteImage').val();

    if (mode === 'add') {
        if (!audioVal) {
            showModalToast('Record voice first.', 'error');
            return;
        }

        var createForm = new FormData();
        createForm.append('json', '1');
        createForm.append('n', $('#editN').val());
        createForm.append('name', nameVal);
        createForm.append('meaning', meaningVal);
        createForm.append('audioData', audioVal);
        if (imageVal) {
            createForm.append('imageData', imageVal);
        }

        $.ajax({
            type: 'POST',
            url: '/api/create_card.php',
            data: createForm,
            processData: false,
            contentType: false
        })
        .done(function (response) {
            var result = typeof response === 'string'
                ? $.parseJSON(response)
                : response;

            if (result.success) {
                var newN = String(result.n);

                $('#nextCardN').val(parseInt(newN, 10) + 1);

                updateCard([
                    newN,
                    nameVal,
                    meaningVal,
                    newN,
                    0,
                    result.imageUrl || null
                ]);

                if (imageVal && result.imageSaved === false) {
                    showModalToast(result.imageError || 'Card saved, but image failed.', 'error');
                } else {
                    showModalToast('Added successfully.', 'success');
                }

                setTimeout(function () {
                    closeEditModal();
                    setAndPlayAudio(newN);
                }, 650);
            } else {
                showModalToast(result.error || 'Add failed.', 'error');
            }
        })
        .fail(function () {
            showModalToast('Add failed.', 'error');
        });

        return;
    }

    var updateForm = new FormData();
    updateForm.append('n', $('#editN').val());
    updateForm.append('name', nameVal);
    updateForm.append('meaning', meaningVal);
    updateForm.append('deleteVoice', $('#deleteVoice').val());
    updateForm.append('audioData', audioVal || '');
    updateForm.append('deleteImage', deleteImageVal);
    if (imageVal) {
        updateForm.append('imageData', imageVal);
    }

    $.ajax({
        type: 'POST',
        url: '/api/update_card.php',
        data: updateForm,
        processData: false,
        contentType: false
    })
    .done(function (response) {
        var result = typeof response === 'string'
            ? $.parseJSON(response)
            : response;

        if (result.success) {
            $('#name').text(nameVal);
            $('#meaning').text(meaningVal);

            if (result.imageUrl) {
                setCardImage(result.imageUrl);
            } else if (String(deleteImageVal) === '1' && !imageVal) {
                setCardImage(null);
            }

            if (imageVal && result.imageSaved === false) {
                showModalToast(result.imageError || 'Saved text, but image failed.', 'error');
            } else {
                showModalToast('Saved successfully.', 'success');
            }

            setTimeout(function () {
                closeEditModal();

                if (audioVal) {
                    setAndPlayAudio($('#editN').val());
                }
            }, 650);
        } else {
            showModalToast(result.error, 'error');
        }
    })
    .fail(function () {
        showModalToast('Update failed.', 'error');
    });
});

$(function () {
    initTinderSwipe();

    /* Load first card from API so text + audio match DB (audio may still wait for a tap — browser autoplay policy). */
    loadCard('next');
});