(function (Drupal, once) {
  Drupal.behaviors.restylEnergyArticleEmail = {
    attach(context) {
      once('restyl-energy-article-email', '.energy-node--article a[href^="mailto:"] > span:has(> span)', context).forEach((span) => {
        const address = span.parentElement.getAttribute('href').slice(7);
        const reversed = Array.from(span.childNodes)
          .filter((node) => node.nodeType === Node.TEXT_NODE)
          .map((node) => node.textContent)
          .join('')
          .split('')
          .reverse()
          .join('');
        if (reversed === address) {
          span.textContent = address;
        }
      });
    },
  };
})(Drupal, once);
