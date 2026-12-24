/**
 * Shows the state of the visibility schedule in the backend, in the same way as TYPO3 does for the start and end time:
 *
 * - in the tooltips of record icons in lists and in the page module
 * - in the footer of content elements in the page module
 * - by marking currently hidden content elements in the page module
 */
class RecordState {
  observedElements = new WeakSet();

  async add(table, uid, state) {
    if (document.readyState === 'loading') {
      await new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
    }

    this.addTooltip(table, uid, state);

    const element = document.getElementById(`element-${table}-${uid}`);
    if (element === null || !element.classList.contains('t3-page-ce') || this.observedElements.has(element)) {
      return;
    }
    const update = () => {
      this.addTooltip(table, uid, state);
      this.addFooter(element, state);
      if (state.isHidden) {
        this.markAsHidden(element);
      }
    };
    update();

    // TYPO3 14 replaces the icon and removes the classes, when the "hidden" field is toggled
    this.observedElements.add(element);
    new MutationObserver(update).observe(element, {
      attributes: true,
      attributeFilter: ['class'],
      childList: true,
      subtree: true,
    });
  }

  addTooltip(table, uid, state) {
    const selector = `[data-contextmenu-table="${CSS.escape(table)}"][data-contextmenu-uid="${uid}"] .t3js-icon[title]`;
    document.querySelectorAll(selector).forEach((icon) => {
      if (icon.closest('.t3-page-ce-header-right') === null && !icon.title.includes(state.tooltip)) {
        icon.title += ` - ${state.tooltip}`;
      }
    });
  }

  addFooter(element, state) {
    // Only use direct children, because content elements can contain other content elements
    const content = element.querySelector(':scope > .t3-page-ce-element');
    if (content === null || content.querySelector(':scope > .t3-page-ce-footer [data-visibility-schedule]') !== null) {
      return;
    }

    let info = content.querySelector(':scope > .t3-page-ce-footer > .t3-page-ce-info');
    if (info === null) {
      const footer = document.createElement('div');
      footer.className = 't3-page-ce-footer';
      info = document.createElement('div');
      info.className = 't3-page-ce-info';
      footer.append(info);
      const body = content.querySelector(':scope > .t3-page-ce-body');
      body === null ? content.append(footer) : body.after(footer);
    }

    const label = document.createElement(state.hasBoldLabel ? 'strong' : 'span');
    label.textContent = state.hasBoldLabel ? state.label : `${state.label}:`;
    const line = document.createElement('span');
    line.dataset.visibilitySchedule = '';
    line.append(label, ` ${state.summary}`);
    if (info.textContent.trim() !== '') {
      info.prepend(line, document.createElement('br'));
    } else {
      info.prepend(line);
    }
  }

  markAsHidden(element) {
    if (element.classList.contains('t3js-hidden-record')) {
      return;
    }

    element.classList.add('t3-page-ce-hidden', 't3js-hidden-record');

    // Respect the option "Show hidden content elements" and update the number of elements
    const button = document.getElementById('pageLayoutToggleShowHidden');
    const toggle = document.querySelector('typo3-backend-page-layout-toggle-hidden');
    let showHidden = true;
    if (button !== null) {
      showHidden = button.dataset.dropdowntoggleStatus === 'active';
      const text = [...button.childNodes].findLast((node) => node.nodeType === Node.TEXT_NODE && /\(\d+\)/.test(node.data));
      if (text) {
        text.data = text.data.replace(/\((\d+)\)/, (match, count) => `(${Number(count) + 1})`);
      }
    } else if (toggle !== null) {
      showHidden = toggle.hasAttribute('active');
      customElements.whenDefined(toggle.localName).then(() => toggle.count++);
    }
    if (!showHidden) {
      element.style.height = '0';
      element.style.display = 'none';
    }
  }
}

export default new RecordState();
