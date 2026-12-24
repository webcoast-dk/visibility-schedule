/**
 * Adds the explanation of the visibility schedule to the tooltips of record icons in lists and in the page module
 */
class IconTooltip {
  async add(table, uid, description) {
    if (document.readyState === 'loading') {
      await new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
    }

    const selector = `[data-contextmenu-table="${CSS.escape(table)}"][data-contextmenu-uid="${uid}"] .t3js-icon[title]`;
    document.querySelectorAll(selector).forEach((icon) => {
      if (!icon.title.includes(description)) {
        icon.title += ` - ${description}`;
      }
    });
  }
}

export default new IconTooltip();
