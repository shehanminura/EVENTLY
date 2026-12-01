document.addEventListener('DOMContentLoaded', function () {
    const tiles = document.querySelectorAll('.special-photo-tile');

    tiles.forEach(tile => {
        tile.addEventListener('mousemove', function (e) {
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            this.style.transform = `translateY(-5px) rotateX(${(-y * 5).toFixed(2)}deg) rotateY(${(x * 5).toFixed(2)}deg)`;
        });

        tile.addEventListener('mouseleave', function () {
            this.style.transform = '';
        });
    });
});