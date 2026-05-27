document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('#simulationForm');
    var overlay = document.querySelector('#loaderOverlay');

    if (form && overlay) {
        form.addEventListener('submit', function () {
            overlay.classList.remove('d-none');
        });
    }
});
