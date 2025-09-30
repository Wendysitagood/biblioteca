document.addEventListener('DOMContentLoaded', () => {
    const bookCards = document.querySelectorAll('.book-card');
    const modal = document.getElementById('bookModal');
    const modalContent = document.querySelector('.modal-content');

    bookCards.forEach(card => {
        card.addEventListener('click', () => {
            const titulo = card.getAttribute('data-titulo');
            const descripcion = card.getAttribute('data-descripcion');
            const portada = card.getAttribute('data-portada');

            modalContent.innerHTML = `
                <span class="close-btn">&times;</span>
                <div class="modal-body">
                    <img src="${portada}" alt="Portada de ${titulo}" style="max-width:200px; margin-bottom:10px;">
                    <div class="modal-info">
                        <h2>${titulo}</h2>
                        <hr>
                        <p>${descripcion}</p>
                    </div>
                </div>
            `;
            
            modal.style.display = 'block';
        });
    });

    modalContent.addEventListener('click', (e) => {
        if (e.target.classList.contains('close-btn')) {
            modal.style.display = 'none';
        }
    });

    window.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
});