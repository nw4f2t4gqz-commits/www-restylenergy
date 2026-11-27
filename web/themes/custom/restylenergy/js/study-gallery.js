(function (Drupal, once) {
  Drupal.behaviors.restylEnergyStudyGallery = {
    attach(context) {
      once('restyl-energy-study-gallery', ':is(.energy-node--service-study, .energy-node--service-solar, .energy-node--service-heat, .energy-node--service-ventilation) div:has(> div > figure)', context).forEach((gallery) => {
        const slides = Array.from(gallery.children).filter((child) => child.querySelector('figure'));
        if (slides.length < 2) {
          return;
        }

        const container = gallery.parentElement;
        container.classList.add('study-gallery');
        gallery.classList.add('study-gallery__slides');

        const wideScreen = window.matchMedia('(min-width: 1200px)');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let current = 0;
        let timer;
        let touchStart;
        let animations = [];
        let outgoing;

        const stopAnimation = () => {
          animations.forEach((animation) => animation.cancel());
          animations = [];
          if (outgoing) {
            outgoing.remove();
            outgoing = undefined;
          }
        };

        const render = () => {
          const visibleCount = wideScreen.matches ? Math.min(3, slides.length) : 1;
          slides.forEach((_, position) => {
            const slide = slides[(current + position) % slides.length];
            slide.hidden = position >= visibleCount;
            gallery.appendChild(slide);
          });
        };

        const move = (direction) => {
          stopAnimation();
          const visible = slides.filter((slide) => !slide.hidden);
          const positions = new Map(visible.map((slide) => [slide, slide.getBoundingClientRect()]));
          const leaving = direction > 0 ? visible[0] : visible[visible.length - 1];
          const leavingFigure = leaving.querySelector('figure');
          const leavingRect = leavingFigure.getBoundingClientRect();
          const galleryRect = gallery.getBoundingClientRect();

          if (!reducedMotion.matches) {
            outgoing = document.createElement('div');
            outgoing.classList.add('study-gallery__outgoing');
            outgoing.setAttribute('aria-hidden', 'true');
            outgoing.inert = true;
            const figure = leavingFigure.cloneNode(true);
            figure.removeAttribute('id');
            figure.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));
            Object.assign(figure.style, { maxWidth: 'none', margin: '0' });
            outgoing.appendChild(figure);
            Object.assign(outgoing.style, {
              left: `${leavingRect.left - galleryRect.left}px`,
              top: `${leavingRect.top - galleryRect.top}px`,
              width: `${leavingRect.width}px`,
            });
            gallery.appendChild(outgoing);
          }

          current = (current + direction + slides.length) % slides.length;
          render();
          if (reducedMotion.matches) {
            return;
          }

          const center = galleryRect.left + galleryRect.width / 2;
          const options = { duration: 300, easing: 'ease' };
          slides.filter((slide) => !slide.hidden).forEach((slide) => {
            const rect = slide.getBoundingClientRect();
            const oldRect = positions.get(slide);
            const offset = oldRect ? oldRect.left - rect.left : center - (rect.left + rect.width / 2);
            const from = oldRect
              ? { transform: `translateX(${offset}px)` }
              : { transform: `translateX(${offset}px) scale(0.5)`, opacity: 0 };
            animations.push(slide.animate([from, { transform: 'translateX(0) scale(1)', opacity: 1 }], options));
          });
          const offset = center - (leavingRect.left + leavingRect.width / 2);
          const clone = outgoing;
          const animation = clone.animate([
            { transform: 'translateX(0) scale(1)', opacity: 1 },
            { transform: `translateX(${offset}px) scale(0.5)`, opacity: 0 },
          ], options);
          animations.push(animation);
          animation.onfinish = () => {
            clone.remove();
            if (outgoing === clone) {
              outgoing = undefined;
            }
          };
        };

        const restartTimer = () => {
          window.clearInterval(timer);
          timer = window.setInterval(() => {
            if (!document.hidden && !reducedMotion.matches && !container.matches(':hover') && !container.contains(document.activeElement)) {
              move(1);
            }
          }, 5000);
        };

        const addButton = (label, direction) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = `study-gallery__button study-gallery__button--${direction < 0 ? 'previous' : 'next'}`;
          button.setAttribute('aria-label', label);
          button.addEventListener('click', () => {
            move(direction);
            restartTimer();
          });
          container.appendChild(button);
        };
        const study = gallery.closest('.energy-node--service-study');
        addButton(study ? 'Předchozí studie' : 'Předchozí realizace', -1);
        addButton(study ? 'Další studie' : 'Další realizace', 1);

        gallery.addEventListener('touchstart', (event) => {
          const touch = event.changedTouches[0];
          touchStart = { x: touch.clientX, y: touch.clientY };
        }, { passive: true });
        gallery.addEventListener('touchend', (event) => {
          if (!touchStart) {
            return;
          }
          const touch = event.changedTouches[0];
          const deltaX = touch.clientX - touchStart.x;
          const deltaY = touch.clientY - touchStart.y;
          touchStart = undefined;
          if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
            move(deltaX < 0 ? 1 : -1);
            restartTimer();
          }
        }, { passive: true });

        wideScreen.addEventListener('change', () => {
          stopAnimation();
          render();
        });
        render();
        restartTimer();
      });
    },
  };
})(Drupal, once);
