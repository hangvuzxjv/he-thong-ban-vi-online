document.addEventListener("DOMContentLoaded", function () {
    var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var revealSections = document.querySelectorAll(".reveal-on-scroll");

    if (!reduceMotion && "IntersectionObserver" in window) {
        var observer = new IntersectionObserver(function (entries, currentObserver) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealSections.forEach(function (section) {
            observer.observe(section);
        });
    } else {
        revealSections.forEach(function (section) {
            section.classList.add("is-visible");
        });
    }

    var newsletter = document.querySelector("[data-store-newsletter]");
    if (newsletter) {
        newsletter.addEventListener("submit", function (event) {
            event.preventDefault();
            var status = newsletter.querySelector("[data-store-newsletter-status]");
            if (status) {
                status.textContent = "Cảm ơn bạn! Biểu mẫu này hiện chỉ để xem giao diện.";
            }
            newsletter.reset();
        });
    }
});
