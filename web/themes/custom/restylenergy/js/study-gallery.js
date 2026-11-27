(function (Drupal, once) {
  Drupal.behaviors.restylEnergyStudyGallery = {
    attach(context) {
      once('restyl-energy-study-gallery', '.energy-node--service-study div:has(> div > figure)', context).forEach((gallery) => {
        const slides = Array.from(gallery.children).filter((child) => child.querySelector('figure'));
        if (slides.length < 2) {
          return;
        }

        const container = gallery.parentElement;
        container.classList.add('study-gallery');
        gallery.classList.add('study-gallery__slides');

        const addButton = (label, direction) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = `study-gallery__button study-gallery__button--${direction < 0 ? 'previous' : 'next'}`;
          button.setAttribute('aria-label', label);
          button.addEventListener('click', () => {
            const current = Math.round(gallery.scrollLeft / gallery.clientWidth);
            const next = (current + direction + slides.length) % slides.length;
            gallery.scrollTo({ left: next * gallery.clientWidth, behavior: 'smooth' });
          });
          container.appendChild(button);
        };
        addButton('Předchozí studie', -1);
        addButton('Další studie', 1);
      });
    },
  };
})(Drupal, once);
