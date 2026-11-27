(function (Drupal, once) {
  const namespace = 'http://www.w3.org/2000/svg';
  const sectionSelector = '.path-frontpage .energy-node__body > div > div > .vc_row:nth-child(3)';
  const icons = {
    '/studie/': { count: 5, animated: [2, 3, 4], type: 'study' },
    '/fotovoltaika/': { count: 7, animated: [1, 2, 3, 4, 5], type: 'sun' },
    '/tepelne-cerpadlo/': { count: 9, animated: [4], type: 'fan' },
    '/rekuperace/': { count: 3, animated: [0, 1, 2], type: 'wind' },
    '/chytra-domacnost/': { count: 1, animated: [], type: 'signal' },
  };

  async function createIcon(image, config) {
    const url = new URL(image.src, window.location.href);
    if (url.origin !== window.location.origin) {
      throw new Error('Service icon must be hosted locally.');
    }

    const response = await fetch(url);
    if (!response.ok) {
      throw new Error(`Could not load service icon: ${response.status}`);
    }
    const source = new DOMParser().parseFromString(await response.text(), 'image/svg+xml');
    const root = source.documentElement;
    const paths = Array.from(root.querySelectorAll('path'));
    if (root.localName !== 'svg' || !root.getAttribute('viewBox') || paths.length !== config.count || paths.some((path) => !path.getAttribute('d'))) {
      throw new Error('Unexpected service icon format.');
    }

    const svg = document.createElementNS(namespace, 'svg');
    ['viewBox', 'width', 'height'].forEach((attribute) => {
      if (root.hasAttribute(attribute)) {
        svg.setAttribute(attribute, root.getAttribute(attribute));
      }
    });
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('service-icon');

    const drawings = config.type === 'signal'
      ? paths[0].getAttribute('d').split(/(?=M)/)
      : paths.map((path) => path.getAttribute('d'));
    if (config.type === 'signal' && drawings.length !== 5) {
      throw new Error('Unexpected smart home icon format.');
    }
    drawings.forEach((drawing, index) => {
      const path = document.createElementNS(namespace, 'path');
      path.setAttribute('d', drawing);
      path.setAttribute('fill', '#fff');
      if (config.animated.includes(index) || (config.type === 'signal' && index >= 2)) {
        path.classList.add(`service-icon__${config.type}`);
      }
      svg.appendChild(path);
    });
    return svg;
  }

  Drupal.behaviors.restylEnergyServiceIcons = {
    attach(context) {
      once('restyl-energy-service-icons', sectionSelector, context).forEach(async (section) => {
        try {
          const entries = Object.entries(icons).map(([href, config]) => {
            const image = section.querySelector(`a[href="${href}"] .icon-title img`);
            if (!image) {
              throw new Error(`Service icon not found: ${href}`);
            }
            return { image, config };
          });
          const drawings = await Promise.all(entries.map(({ image, config }) => createIcon(image, config)));
          drawings.forEach((svg, index) => entries[index].image.replaceWith(svg));

          if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((changes) => {
              changes.forEach((change) => change.target.classList.toggle('is-visible', change.isIntersecting));
            });
            drawings.forEach((svg) => observer.observe(svg));
          } else {
            drawings.forEach((svg) => svg.classList.add('is-visible'));
          }

          const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
          const toggle = document.createElement('button');
          toggle.type = 'button';
          toggle.className = 'service-icons-toggle';
          toggle.textContent = 'Pozastavit animace ikon';
          toggle.hidden = reducedMotion.matches;
          toggle.addEventListener('click', () => {
            const paused = section.classList.toggle('service-icons-paused');
            toggle.textContent = paused ? 'Spustit animace ikon' : 'Pozastavit animace ikon';
          });
          reducedMotion.addEventListener('change', (event) => {
            toggle.hidden = event.matches;
          });
          section.appendChild(toggle);
        } catch (error) {
          console.error('Service icon animations could not be initialized.', error);
        }
      });
    },
  };
})(Drupal, once);
