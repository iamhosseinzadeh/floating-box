(function() {
  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  onReady(function() {
    var boxes = document.querySelectorAll('.tt-fb-container');
    if (!boxes.length) return;

    var revealed = false;
    function reveal() {
      if (revealed) return;
      boxes.forEach(function(b){ b.classList.add('tt-fb-visible'); });
      revealed = true;
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('wheel', onInteract, { passive: true });
      window.removeEventListener('touchstart', onInteract, { passive: true });
      window.removeEventListener('pointermove', onInteract, { passive: true });
    }
    function onScroll() {
      if (window.scrollY > 0) reveal();
    }
    function onInteract() { reveal(); }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('wheel', onInteract, { passive: true });
    window.addEventListener('touchstart', onInteract, { passive: true });
    window.addEventListener('pointermove', onInteract, { passive: true });

    // Fallback: if صفحه قابل اسکرول نیست، بعد از تاخیر کوتاه نشان بده
    try {
      var canScroll = (document.documentElement.scrollHeight - window.innerHeight) > 2;
      if (!canScroll) {
        setTimeout(reveal, 800);
      }
    } catch (e) {}

    // Close button behavior for each box
    boxes.forEach(function(box){
      var closeBtn = box.querySelector('.tt-fb-close');
      if (closeBtn) {
        closeBtn.addEventListener('click', function(ev) {
          ev.preventDefault();
          ev.stopPropagation();
          box.classList.remove('tt-fb-visible');
          setTimeout(function() { box.style.display = 'none'; }, 200);
        });
      }
    });
  });
})();

