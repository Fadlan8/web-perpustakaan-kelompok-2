
(() => {
    const flashes = document.querySelectorAll(
        '.flash-container .alert'
    );

    flashes.forEach((flash) => {
        setTimeout(() => {
            flash.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            flash.style.opacity = '0';
            flash.style.transform = 'translateX(20px)';

            setTimeout(() => {
                flash.remove();

                const container = document.querySelector(
                    '.flash-container'
                );

                if (container && container.children.length === 0) {
                    container.remove();
                }
            }, 300);

        }, 5000);
    });
})();
