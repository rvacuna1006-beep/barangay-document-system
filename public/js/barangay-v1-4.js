/* Barangay v1.4: progressive enhancement for mobile navigation and UX. */
(function () {
  'use strict';
  document.documentElement.classList.add('has-js');
  function init() {
    if (window.__barangayNavA11yCleanup) window.__barangayNavA11yCleanup();
    const controller = new AbortController();
    const nav = document.getElementById('staff-sidebar');
    if (!nav) return;
    const mq = window.matchMedia('(max-width: 900px)');
    const toggler = document.querySelector('[data-nav-toggle]');
    const closeButton = nav.querySelector('[data-nav-close]');
    const main = document.querySelector('.staff-main');
    const backdrop = document.querySelector('[data-nav-backdrop]');
    let previousOpen = false;
    const focusables = () => [...nav.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled])')].filter(el => el.getClientRects().length && !el.closest('[hidden]'));
    function update() {
      const open = mq.matches && document.body.classList.contains('nav-open');
      if (mq.matches) {
        nav.toggleAttribute('inert', !open);
        if (open) { nav.setAttribute('role', 'dialog'); nav.setAttribute('aria-modal', 'true'); }
        else { nav.removeAttribute('role'); nav.removeAttribute('aria-modal'); }
        if (main) main.toggleAttribute('inert', open);
        if (backdrop) backdrop.setAttribute('aria-hidden', 'true');
      } else {
        nav.removeAttribute('inert');nav.removeAttribute('role');nav.removeAttribute('aria-modal');
        if (main) main.removeAttribute('inert');
      }
      if (toggler) toggler.setAttribute('aria-expanded', String(open));
      if (open && !previousOpen) {
        const first = focusables()[0];
        if (first) first.focus();
      } else if (!open && previousOpen && mq.matches && toggler) {
        toggler.focus();
      }
      previousOpen = open;
    }
    const observer = new MutationObserver(update);
    observer.observe(document.body, {attributes:true,attributeFilter:['class']});
    if (mq.addEventListener) mq.addEventListener('change', update, {signal: controller.signal});
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Tab' || !mq.matches || !document.body.classList.contains('nav-open')) return;
      const items = focusables();
      if (!items.length) return;
      const first=items[0],last=items[items.length-1];
      if (event.shiftKey && (document.activeElement===first || !nav.contains(document.activeElement))) {event.preventDefault();last.focus();}
      else if (!event.shiftKey && (document.activeElement===last || !nav.contains(document.activeElement))) {event.preventDefault();first.focus();}
    }, {signal: controller.signal});
    if (closeButton) closeButton.setAttribute('aria-controls', 'staff-sidebar');
    update();
    window.__barangayNavA11yCleanup = function () { observer.disconnect(); controller.abort(); };
  }
  document.addEventListener('livewire:navigated', init);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
