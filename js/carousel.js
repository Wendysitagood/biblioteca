document.addEventListener('DOMContentLoaded', () => {
    const images = document.querySelectorAll('.background-carousel img');
    let currentIndex = 0;

    function showNextImage() {
        images[currentIndex].classList.remove('active');
        currentIndex = (currentIndex + 1) % images.length;
        images[currentIndex].classList.add('active');
    }

    // Muestra la primera imagen al cargar
    images[currentIndex].classList.add('active');

    // Cambia la imagen cada 5 segundos (5000 milisegundos)
    setInterval(showNextImage, 5000); 
});