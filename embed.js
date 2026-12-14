/* Drop-in embed: <div id="bookie-embed" data-url="..."></div><script src=".../embed.js"></script> */
(function () {
  document.querySelectorAll('#bookie-embed, [data-bookie-embed]').forEach(function (box) {
    var url = box.getAttribute('data-url');
    if (!url) return;
    var frame = document.createElement('iframe');
    frame.src = url;
    frame.title = 'Book an appointment';
    frame.style.cssText = 'width:100%;border:0;min-height:640px';
    box.appendChild(frame);
    var origin = new URL(url, location.href).origin;
    window.addEventListener('message', function (ev) {
      if (ev.origin === origin && ev.source === frame.contentWindow && ev.data && ev.data.bookieHeight) {
        frame.style.height = Math.min(4000, Math.max(560, ev.data.bookieHeight)) + 'px';
      }
    });
  });
})();
