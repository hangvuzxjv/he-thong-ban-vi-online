document.addEventListener("DOMContentLoaded", function () {
    var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var revealItems = document.querySelectorAll(".reveal");

    if (!reduceMotion && "IntersectionObserver" in window) {
        var observer = new IntersectionObserver(function (entries, currentObserver) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealItems.forEach(function (item) {
            observer.observe(item);
        });
    } else {
        revealItems.forEach(function (item) {
            item.classList.add("is-visible");
        });
    }

    var newsletter = document.querySelector("[data-newsletter-form]");
    if (newsletter) {
        newsletter.addEventListener("submit", function (event) {
            event.preventDefault();
            var status = newsletter.querySelector("[data-newsletter-status]");
            if (status) {
                status.textContent = "Cảm ơn bạn! Đây là biểu mẫu giao diện và chưa lưu thông tin.";
            }
            newsletter.reset();
        });
    }
});
