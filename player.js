// Счётчик прослушиваний: один инкремент на плеер за страницу
document.addEventListener('play', function (e) {
    var a = e.target;
    if (!a.matches || !a.matches('audio[data-track-id]') || a.dataset.counted) return;
    a.dataset.counted = '1';
    var data = new FormData();
    data.append('id', a.dataset.trackId);
    if (navigator.sendBeacon) {
        navigator.sendBeacon('/play.php', data);
    } else {
        fetch('/play.php', { method: 'POST', body: data, keepalive: true });
    }
}, true);
