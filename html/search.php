<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>VIN Search</title>
  <style>
    :root {
      --border: #d0d5dd;
      --muted: #667085;
      --accent: #1a56db;
      --bg: #f9fafb;
    }
    * { box-sizing: border-box; }
    body {
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      margin: 0;
      background: var(--bg);
      color: #101828;
    }
    .wrap {
      max-width: 720px;
      margin: 0 auto;
      padding: 48px 20px;
    }
    h1 { font-size: 24px; margin: 0 0 24px; }
    form {
      display: flex;
      gap: 8px;
    }
    input[type="text"] {
      flex: 1;
      padding: 12px 14px;
      font-size: 16px;
      border: 1px solid var(--border);
      border-radius: 8px;
      text-transform: uppercase;
    }
    input[type="text"]:focus {
      outline: 2px solid var(--accent);
      border-color: var(--accent);
    }
    button {
      padding: 12px 20px;
      font-size: 16px;
      font-weight: 600;
      color: #fff;
      background: var(--accent);
      border: none;
      border-radius: 8px;
      cursor: pointer;
    }
    button:disabled { opacity: 0.6; cursor: default; }
    .hint { color: var(--muted); font-size: 13px; margin: 8px 2px 0; }
    .message {
      margin-top: 24px;
      padding: 14px 16px;
      border-radius: 8px;
      font-size: 15px;
    }
    .message.error { background: #fef3f2; color: #b42318; }
    .message.info { background: #eff8ff; color: #175cd3; }
    .card {
      margin-top: 24px;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      overflow: hidden;
    }
    .card img {
      display: block;
      width: 100%;
      max-height: 320px;
      object-fit: cover;
      background: #eaecf0;
    }
    .card-body { padding: 20px; }
    .card-title { font-size: 20px; font-weight: 700; margin: 0 0 4px; }
    .card-sub { color: var(--muted); margin: 0 0 16px; }
    dl {
      display: grid;
      grid-template-columns: max-content 1fr;
      gap: 8px 20px;
      margin: 0;
    }
    dt { color: var(--muted); font-size: 14px; }
    dd { margin: 0; font-size: 14px; }
    .hidden { display: none; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>VIN Search</h1>

    <form id="search-form">
      <input
        type="text"
        id="vin"
        name="vin"
        placeholder="Enter 17-character VIN"
        maxlength="17"
        autocomplete="off"
        autofocus>
      <button type="submit" id="search-btn">Search</button>
    </form>
    <p class="hint">VINs are 17 characters (letters and numbers, no I, O, or Q).</p>

    <div id="message" class="message hidden"></div>

    <div id="result" class="card hidden">
      <img id="r-image" alt="" class="hidden">
      <div class="card-body">
        <p id="r-title" class="card-title"></p>
        <p id="r-sub" class="card-sub"></p>
        <dl id="r-details"></dl>
      </div>
    </div>
  </div>

  <script>
    var form = document.getElementById('search-form');
    var vinInput = document.getElementById('vin');
    var searchBtn = document.getElementById('search-btn');
    var messageEl = document.getElementById('message');
    var resultEl = document.getElementById('result');
    var imageEl = document.getElementById('r-image');
    var titleEl = document.getElementById('r-title');
    var subEl = document.getElementById('r-sub');
    var detailsEl = document.getElementById('r-details');

    var VIN_PATTERN = /^[A-HJ-NPR-Z0-9]{17}$/;

    function showMessage(text, type) {
      messageEl.textContent = text;
      messageEl.className = 'message ' + type;
      resultEl.className = 'card hidden';
    }

    function clearOutput() {
      messageEl.className = 'message hidden';
      resultEl.className = 'card hidden';
    }

    function addDetail(label, value) {
      if (value === null || value === undefined || value === '') {
        return;
      }
      var dt = document.createElement('dt');
      dt.textContent = label;
      var dd = document.createElement('dd');
      dd.textContent = value;
      detailsEl.appendChild(dt);
      detailsEl.appendChild(dd);
    }

    function renderVehicle(v) {
      detailsEl.innerHTML = '';

      var heading = [v.year, v.make, v.model].filter(Boolean).join(' ');
      titleEl.textContent = heading || v.vin;
      subEl.textContent = v.trim || '';

      if (v.image_url) {
        imageEl.src = v.image_url;
        imageEl.alt = heading;
        imageEl.className = '';
      } else {
        imageEl.removeAttribute('src');
        imageEl.className = 'hidden';
      }

      addDetail('VIN', v.vin);
      addDetail('Body type', v.body_type);
      addDetail('Exterior', v.exterior);
      addDetail('Mileage', v.miles === null ? null : Number(v.miles).toLocaleString() + ' mi');
      addDetail('Amenities', v.amenities);

      messageEl.className = 'message hidden';
      resultEl.className = 'card';
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();

      var vin = vinInput.value.trim().toUpperCase();
      vinInput.value = vin;

      if (vin === '') {
        showMessage('Please enter a VIN.', 'error');
        return;
      }
      if (!VIN_PATTERN.test(vin)) {
        showMessage('That does not look like a valid 17-character VIN.', 'error');
        return;
      }

      clearOutput();
      searchBtn.disabled = true;
      searchBtn.textContent = 'Searching…';

      fetch('api.php?vin=' + encodeURIComponent(vin))
        .then(function (response) {
          return response.json().then(function (body) {
            return { status: response.status, body: body };
          });
        })
        .then(function (result) {
          if (result.status === 200 && result.body.data) {
            renderVehicle(result.body.data);
          } else if (result.status === 404) {
            showMessage('No vehicle found for that VIN.', 'info');
          } else {
            showMessage(result.body.error || 'Something went wrong.', 'error');
          }
        })
        .catch(function () {
          showMessage('Could not reach the server. Please try again.', 'error');
        })
        .finally(function () {
          searchBtn.disabled = false;
          searchBtn.textContent = 'Search';
        });
    });
  </script>
</body>
</html>
