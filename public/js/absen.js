// Halaman absen: ambil lokasi GPS, cek radius ke server, buka kamera depan, kirim foto + lokasi.
(function () {
  var MAX_ACCURACY = 100;
  var btn = document.getElementById('submit');
  var video = document.getElementById('video');
  var preview = document.getElementById('preview');
  var gpsStatus = document.getElementById('gps-status');
  var gpsDetail = document.getElementById('gps-detail');
  var camStatus = document.getElementById('cam-status');
  var msg = document.getElementById('message');
  var csrf = document.querySelector('meta[name="csrf-token"]').content;

  var position = null, inside = false, cameraReady = false, sending = false, lastCheck = 0;

  function deviceId() {
    var id = localStorage.getItem('absen_device_id');
    if (!id) {
      id = (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));
      localStorage.setItem('absen_device_id', id);
    }
    return id;
  }

  function show(text, kind) {
    msg.hidden = false;
    msg.className = 'alert ' + kind;
    msg.textContent = text;
  }

  function refresh() {
    btn.disabled = sending || !cameraReady || !position || !inside || position.accuracy > MAX_ACCURACY;
  }

  function checkLocation() {
    if (!position || Date.now() - lastCheck < 5000) return;
    lastCheck = Date.now();
    fetch(btn.dataset.checkUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ lat: position.lat, lng: position.lng })
    }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.location) { inside = false; gpsStatus.textContent = 'Anda belum punya lokasi kerja. Hubungi HR.'; refresh(); return; }
      inside = d.inside;
      gpsStatus.innerHTML = '';
      var chip = document.createElement('span');
      chip.className = 'chip ' + (d.inside ? 'ok' : 'bad');
      chip.textContent = d.inside
        ? 'Di dalam area · ' + d.distance + ' m dari ' + d.location
        : 'Di luar area · ' + d.distance + ' m dari ' + d.location + ' (radius ' + d.radius + ' m)';
      gpsStatus.appendChild(chip);
      refresh();
    }).catch(function () { gpsStatus.textContent = 'Tidak bisa menghubungi server. Periksa koneksi internet.'; });
  }

  if (!('geolocation' in navigator)) {
    gpsStatus.textContent = 'HP ini tidak mendukung GPS di browser.';
  } else {
    navigator.geolocation.watchPosition(function (p) {
      position = { lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy) };
      gpsDetail.textContent = 'Akurasi GPS ' + position.accuracy + ' m' + (position.accuracy > MAX_ACCURACY ? ' · tunggu sinyal lebih baik' : '');
      checkLocation();
      refresh();
    }, function (err) {
      gpsStatus.textContent = err.code === 1
        ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk aplikasi ini di pengaturan HP.'
        : 'Lokasi belum didapat. Pastikan GPS menyala, lalu tunggu sebentar.';
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  }

  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    camStatus.textContent = 'Kamera tidak tersedia di browser ini.';
  } else {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 720 } }, audio: false })
      .then(function (stream) { video.srcObject = stream; video.onloadedmetadata = function () { cameraReady = true; refresh(); }; })
      .catch(function () { camStatus.textContent = 'Izin kamera ditolak. Aktifkan izin kamera untuk aplikasi ini di pengaturan HP.'; });
  }

  btn.addEventListener('click', function () {
    if (btn.disabled) return;
    sending = true; refresh();
    var w = Math.min(video.videoWidth, 720), h = Math.round(video.videoHeight * (w / video.videoWidth));
    var canvas = document.createElement('canvas');
    canvas.width = w; canvas.height = h;
    canvas.getContext('2d').drawImage(video, 0, 0, w, h);
    preview.src = canvas.toDataURL('image/jpeg', 0.7);
    preview.hidden = false; video.hidden = true;

    canvas.toBlob(function (blob) {
      var form = new FormData();
      form.append('lat', position.lat);
      form.append('lng', position.lng);
      form.append('accuracy', position.accuracy);
      form.append('device_id', deviceId());
      form.append('photo', blob, 'selfie.jpg');
      fetch(btn.dataset.url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: form })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
          if (res.ok) {
            show(res.d.message, 'ok');
            setTimeout(function () { window.location = res.d.redirect; }, 1500);
          } else {
            show(res.d.message || 'Absen gagal. Coba lagi.', 'bad');
            preview.hidden = true; video.hidden = false; sending = false; refresh();
          }
        })
        .catch(function () {
          show('Koneksi terputus. Coba kirim lagi.', 'bad');
          preview.hidden = true; video.hidden = false; sending = false; refresh();
        });
    }, 'image/jpeg', 0.7);
  });
})();
