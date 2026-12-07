// Click a screenshot thumbnail to show it in the main preview image.
document.querySelectorAll('.fwm-shot').forEach(function (img) {
  img.addEventListener('click', function () {
    var main = document.getElementById('mainShot');
    if (main) { main.src = img.src; }
  });
});
