(function () {
    'use strict';

    function formatDuration(seconds) {
        var days = Math.floor(seconds / 86400);
        var hours = Math.floor((seconds % 86400) / 3600);
        var minutes = Math.floor((seconds % 3600) / 60);
        var remainingSeconds = seconds % 60;
        var parts = [];
        if (days > 0) parts.push(days + ' ngày');
        parts.push(hours + ' giờ', minutes + ' phút', remainingSeconds + ' giây');
        return parts.join(' ');
    }

    var countdowns = Array.from(document.querySelectorAll('[data-flash-countdown]')).map(function (element) {
        return {
            element: element,
            remaining: Math.max(0, Number(element.getAttribute('data-flash-countdown')) || 0),
            prefix: element.getAttribute('data-countdown-prefix') || ''
        };
    });

    function update() {
        countdowns.forEach(function (countdown) {
            if (countdown.remaining <= 0) {
                countdown.element.textContent = countdown.prefix.indexOf('Bắt đầu') === 0
                    ? 'Đang diễn ra'
                    : 'Đã kết thúc';
                return;
            }
            countdown.element.textContent = countdown.prefix + formatDuration(countdown.remaining);
            countdown.remaining -= 1;
        });
    }

    if (countdowns.length) {
        update();
        window.setInterval(update, 1000);
    }
}());
