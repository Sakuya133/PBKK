<script>
(function () {
    var input = document.getElementById('p-images');
    var box = document.getElementById('preview');
    if (!input || !box) { return; }
    var BATAS = 2 * 1024 * 1024;
    input.addEventListener('change', function () {
        box.innerHTML = '';
        var files = Array.prototype.slice.call(input.files);
        files.forEach(function (f, i) {
            var fig = document.createElement('figure');
            fig.className = 'preview-item';
            var img = document.createElement('img');
            img.alt = 'Pratinjau ' + f.name;
            img.src = URL.createObjectURL(f);
            img.onload = function () { URL.revokeObjectURL(img.src); };
            var cap = document.createElement('figcaption');
            var ukuran = (f.size / 1024).toFixed(0) + ' KB';
            cap.textContent = (i === 0 ? 'Utama: ' : '') + f.name + ' (' + ukuran + ')';
            if (f.size > BATAS) { cap.className = 'text-danger'; cap.textContent += ' - melebihi 2 MB'; }
            fig.appendChild(img); fig.appendChild(cap); box.appendChild(fig);
        });
        if (files.length > Number(input.dataset.max)) {
            var w = document.createElement('p');
            w.className = 'text-danger small mb-0';
            w.textContent = 'Maksimal ' + input.dataset.max + ' gambar per pengiriman.';
            box.appendChild(w);
        }
    });
})();
</script>
