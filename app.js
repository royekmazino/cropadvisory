// CropAdvisory frontend behaviour (shared by index.php and demo.html)
(function () {
  "use strict";
  if (window.lucide) window.lucide.createIcons();

  // ---- Off-canvas sidebar (mobile) ----
  var navToggle = document.getElementById("nav-toggle");
  var navMenu = document.getElementById("nav-menu");
  var navBackdrop = document.getElementById("nav-backdrop");
  var navClose = document.getElementById("nav-close");
  function setNav(open) {
    if (!navToggle || !navMenu) return;
    navMenu.classList.toggle("open", open);
    navToggle.setAttribute("aria-expanded", open ? "true" : "false");
    if (navBackdrop) navBackdrop.hidden = !open;
    document.body.style.overflow = open ? "hidden" : "";
  }
  if (navToggle && navMenu) {
    navToggle.addEventListener("click", function () {
      setNav(!navMenu.classList.contains("open"));
    });
    if (navClose) navClose.addEventListener("click", function () { setNav(false); navToggle.focus(); });
    if (navBackdrop) navBackdrop.addEventListener("click", function () { setNav(false); });
    navMenu.querySelectorAll("a").forEach(function (a) {
      a.addEventListener("click", function () { setNav(false); });
    });
  }
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (navToggle && navMenu && navMenu.classList.contains("open")) {
      setNav(false);
      navToggle.focus();
    }
  });

  var soilHints = {
    loamy: "Loamy: good all-round soil.",
    clay: "Clay: holds water, drains poorly - raised beds help.",
    sandy: "Sandy: dries fast, needs frequent small watering + compost.",
    clay_loam: "Clay loam: fertile but can compact when wet."
  };
  var seasonHints = {
    wet: "Wet season (Jun-Nov): ensure drainage, watch fungal disease.",
    dry: "Dry season (Dec-May): irrigate mornings/evenings, mulch.",
    transition: "Transition: erratic rain - check forecast daily."
  };

  function updateHints() {
    var soil = document.getElementById("soil");
    var season = document.getElementById("season");
    var sh = document.getElementById("soil-hint");
    var eh = document.getElementById("season-hint");
    if (sh && soil) sh.textContent = soilHints[soil.value] || "";
    if (eh && season) eh.textContent = seasonHints[season.value] || "";
  }

  ["soil", "season"].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener("change", updateHints);
  });
  updateHints();

  // Clicking a crop card fills the crop dropdown (demo + PHP forms share ids)
  document.querySelectorAll("[data-crop]").forEach(function (card) {
    card.addEventListener("click", function () {
      var sel = document.getElementById("crop");
      if (sel) sel.value = card.getAttribute("data-crop");
      var form = document.getElementById("advisory-form");
      if (form) form.scrollIntoView({ behavior: "smooth" });
    });
  });

  // Confirm destructive actions
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!window.confirm(f.getAttribute("data-confirm"))) e.preventDefault();
    });
  });

  // Live filter for the records table
  var filter = document.getElementById("record-filter");
  if (filter) {
    filter.addEventListener("input", function () {
      var q = filter.value.toLowerCase();
      document.querySelectorAll("#records-table tbody tr").forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(q) ? "" : "none";
      });
    });
  }

  // Register form: client-side password confirmation (server re-checks too)
  var regForm = document.getElementById("register-form");
  if (regForm) {
    regForm.addEventListener("submit", function (e) {
      var p = document.getElementById("password");
      var c = document.getElementById("confirm_password");
      if (p && c && p.value !== c.value) {
        e.preventDefault();
        alert("Passwords do not match.");
      }
    });
  }

  // ---- Python preview mode (demo.html): submit via fetch to /api/recommend ----
  var form = document.getElementById("advisory-form");
  var isApiMode = document.body && document.body.getAttribute("data-mode") === "api";
  if (isApiMode && form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var area = parseFloat(document.getElementById("area_ha").value);
      if (!area || area <= 0) { alert("Area must be greater than 0 hectares."); return; }
      var payload = {
        crop: document.getElementById("crop").value,
        stage: document.getElementById("stage").value,
        soil: document.getElementById("soil").value,
        season: document.getElementById("season").value,
        water: document.getElementById("water").value,
        problem: document.getElementById("problem").value,
        area_ha: area
      };
      fetch("/api/recommend", {
        method: "POST", headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      }).then(function (r) { return r.json(); })
        .then(renderResult)
        .catch(function () { alert("Could not reach the advisory server. Is python app.py running?"); });

      // Optional Kaggle-based ranking if all 7 soil-test fields are filled
      var kFields = ["Nitrogen", "phosphorus", "potassium", "temperature", "humidity", "ph", "rainfall"];
      var kPayload = {}, kFilled = true;
      kFields.forEach(function (f) {
        var el = document.getElementById("k-" + f);
        var v = el ? parseFloat(el.value) : NaN;
        if (isNaN(v)) kFilled = false;
        kPayload[f] = v;
      });
      if (kFilled) {
        fetch("/api/kaggle", {
          method: "POST", headers: { "Content-Type": "application/json" },
          body: JSON.stringify(kPayload)
        }).then(function (r) { return r.json(); })
          .then(function (d) { if (!d.error) renderKaggle(d); })
          .catch(function () { /* advisory result already shown */ });
      }
    });
  }

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function hidePlaceholder() {
    var ph = document.getElementById("demo-placeholder");
    if (ph) ph.style.display = "none";
  }

  function renderKaggle(d) {
    var out = document.getElementById("kaggle-result");
    if (!out) return;
    hidePlaceholder();
    var bars = d.ranking.map(function (r, i) {
      var top = i === 0 ? " top" : "";
      var label = r.label.charAt(0).toUpperCase() + r.label.slice(1);
      return '<div class="bar-row"><span>' + esc(label) + '</span>' +
        '<span class="bar-track"><span class="bar-fill' + top + '" style="display:block;width:' +
        Math.round(r.score) + '%"></span></span><span>' + r.score + '</span></div>';
    }).join("");
    out.innerHTML = '<section class="card"><h2><i data-lucide="flask-conical"></i> Soil-test-based recommendation (22 crops)</h2>' +
      '<div class="top-pick"><i data-lucide="trophy"></i> <b>Top recommendation for your soil:</b> ' +
      esc(d.ranking[0] ? (d.ranking[0].label.charAt(0).toUpperCase() + d.ranking[0].label.slice(1)) : "") + ' — ' + (d.ranking[0] ? d.ranking[0].score : "") + '</div>' +
      '<p class="hint">Matched against per-crop averages from the crop dataset (2,200 rows) using your soil-test values.</p>' + bars + "</section>";
    if (window.lucide) window.lucide.createIcons();
  }

  function renderResult(d) {
    var out = document.getElementById("result");
    if (!out) return;
    hidePlaceholder();
    var c = d.crop;
    var rank = (d.ranking || []).map(function (r, i) {
      var top = i === 0 ? " top" : "";
      var chosen = r.code === d.crop_key ? " is-chosen" : "";
      return '<div class="rank-row' + chosen + '"><span class="rank-name">' + esc(r.name) +
        (r.code === d.crop_key ? ' <small>(chosen)</small>' : '') + '</span>' +
        '<span class="rank-track" aria-hidden="true"><span class="rank-fill' + top + '" style="width:' +
        r.score + '%"></span></span><span class="rank-score">' + r.score +
        '</span><span class="rank-rating">' + esc(r.rating) + '</span></div>';
    }).join("");
    out.innerHTML =
      '<section class="card result-card" id="results" tabindex="-1" aria-labelledby="results-title">' +
      '<div class="result-head"><div><h2 id="results-title">Advisory for ' + esc(c.name) + '</h2>' +
      '<p class="meta">' + esc(d.stage_label) + ' · ' + d.area_ha + ' ha</p></div>' +
      '<div class="score-badge"><strong>' + d.chosen_score + '</strong><span>' + esc(d.chosen_rating) + '</span></div></div>' +
      '<div class="result-body">' +
      '<div class="kpi-row"><div class="kpi"><span>Nitrogen (N)</span><strong>' + d.fertilizer_kg_this_stage.N + ' kg</strong></div>' +
      '<div class="kpi"><span>Phosphorus (P₂O₅)</span><strong>' + d.fertilizer_kg_this_stage.P + ' kg</strong></div>' +
      '<div class="kpi"><span>Potassium (K₂O)</span><strong>' + d.fertilizer_kg_this_stage.K + ' kg</strong></div></div>' +
      '<h3>Crop ranking for your conditions</h3><div class="rank-list">' + rank + '</div>' +
      '<details class="advice-block" open><summary>Fertilizer advice</summary><p>' + esc(d.fertilizer_note) + '</p></details>' +
      '<details class="advice-block" open><summary>Stage — ' + esc(d.stage_label) + '</summary><p>' + esc(d.stage_advice) + '</p></details>' +
      '<details class="advice-block" open><summary>Soil</summary><p>' + esc(d.soil_advice) + '</p></details>' +
      '<details class="advice-block" open><summary>Season</summary><p>' + esc(d.season_advice) + '</p></details>' +
      '<details class="advice-block" open><summary>Problem</summary><p>' + esc(d.problem_advice) + '</p></details>' +
      '<details class="advice-block" open><summary>Crop facts, pests, diseases and tips</summary>' +
      '<p><b>Season:</b> ' + esc(c.season) + ' · <b>Harvest:</b> ' + esc(c.harvest_days) +
      ' · <b>Soil pH:</b> ' + esc(c.ph) + ' · <b>Temp:</b> ' + esc(c.temperature) + '</p>' +
      '<p><b>Water:</b> ' + esc(c.water) + ' · <b>Spacing:</b> ' + esc(c.spacing) + '</p>' +
      '<p><b>Pests:</b> ' + esc(c.pests.join(", ")) + '</p>' +
      '<p><b>Diseases:</b> ' + esc(c.diseases.join(", ")) + '</p>' +
      '<p><b>Tips:</b> ' + esc(c.tips.join(" · ")) + '</p></details>' +
      '<div class="result-actions no-print"><button type="button" class="btn-secondary" onclick="window.print()"><i data-lucide="printer"></i> Print / save this advisory</button></div></div></section>';
    if (window.lucide) window.lucide.createIcons();
    out.scrollIntoView({ behavior: "smooth" });
  }

  // Saved-farm preset: selecting a farm fills soil/season/water/area/location.
  var farmSel = document.getElementById("farm_id");
  if (farmSel) {
    farmSel.addEventListener("change", function () {
      var o = farmSel.options[farmSel.selectedIndex];
      if (!o || !o.value) return;
      function setVal(id, v) { var el = document.getElementById(id); if (el && v) el.value = v; }
      setVal("soil", o.dataset.soil); setVal("season", o.dataset.season);
      setVal("water", o.dataset.water); setVal("area_ha", o.dataset.area);
      setVal("province", o.dataset.province); setVal("city", o.dataset.city); setVal("barangay", o.dataset.barangay);
      updateHints();
    });
  }

  // Soil-test sample presets (typical values per soil type - user can edit after).
  var presetsBtn = document.getElementById("presets-btn");
  if (presetsBtn) {
    presetsBtn.addEventListener("click", function () {
      var table = {
        loamy:     { Nitrogen: 80, phosphorus: 40, potassium: 40, temperature: 26, humidity: 78, ph: 6.5, rainfall: 160 },
        clay:      { Nitrogen: 90, phosphorus: 45, potassium: 40, temperature: 27, humidity: 82, ph: 6.2, rainfall: 200 },
        sandy:     { Nitrogen: 50, phosphorus: 30, potassium: 35, temperature: 28, humidity: 70, ph: 6.0, rainfall: 120 },
        clay_loam: { Nitrogen: 85, phosphorus: 42, potassium: 42, temperature: 26.5, humidity: 80, ph: 6.4, rainfall: 190 }
      };
      var soilEl = document.getElementById("soil");
      var ids = { Nitrogen: "k-Nitrogen", phosphorus: "k-phosphorus", potassium: "k-potassium",
                  temperature: "k-temperature", humidity: "k-humidity", ph: "k-ph", rainfall: "k-rainfall" };
      var preset = table[(soilEl && soilEl.value) || "loamy"] || table.loamy;
      Object.keys(ids).forEach(function (f) {
        var el = document.getElementById(ids[f]);
        if (el) el.value = preset[f];
      });
    });
  }

  // Weather auto-fill via Open-Meteo (free, no API key): PH city -> temperature/humidity/rainfall.
  var weatherBtn = document.getElementById("weather-btn");
  if (weatherBtn) {
    var weatherCity = document.getElementById("k-city");
    var weatherNote = document.getElementById("weather-note");
    var weatherPicks = document.getElementById("weather-picks");
    var weatherBusy = false;

    function setWeatherNote(msg) { if (weatherNote) weatherNote.textContent = msg; }
    function weatherFetchJson(url) {
      return fetch(url).then(function (r) {
        if (!r.ok) throw new Error("weather service returned HTTP " + r.status);
        return r.json();
      }).then(function (d) {
        if (d && d.error) throw new Error(d.reason || "weather service error");
        return d;
      });
    }
    // "Lucena, Quezon" -> Lucena; "San Fernando Pampanga" -> San Fernando Pampanga, then San Fernando.
    function weatherCandidates(raw) {
      var s = String(raw || "").replace(/\s+/g, " ").trim();
      var first = s.split(",")[0];
      var out = [];
      function add(v) { v = String(v || "").replace(/^[,\s]+|[,\s]+$/g, ""); if (v && out.indexOf(v) === -1) out.push(v); }
      add(s.indexOf(",") === -1 ? s : first);
      add(first);
      var words = first.split(" ");
      for (var n = words.length - 1; n >= 2; n--) add(words.slice(0, n).join(" "));
      return out;
    }
    function placeKey(s) {
      return String(s || "").toLowerCase().replace(/[^a-z\s]/g, " ").replace(/\s+/g, " ").trim().replace(/\s+city$/, "");
    }
    function findPlaces(raw) {
      var cands = weatherCandidates(raw);
      var i = 0;
      function next() {
        if (i >= cands.length) return Promise.resolve({ query: cands[0] || "", results: [] });
        var q = cands[i++];
        return weatherFetchJson("https://geocoding-api.open-meteo.com/v1/search?name=" + encodeURIComponent(q) +
            "&count=5&language=en&format=json&countryCode=PH")
          .then(function (g) { return (g.results && g.results.length) ? { query: q, results: g.results } : next(); });
      }
      return next();
    }
    function clearWeatherPicks() {
      if (weatherPicks) { weatherPicks.textContent = ""; weatherPicks.hidden = true; }
    }
    function renderWeatherPicks(intro, list) {
      clearWeatherPicks();
      setWeatherNote(intro);
      if (!weatherPicks) return;
      var seen = {};
      list.slice(0, 4).forEach(function (loc) {
        var label = loc.name + (loc.admin1 ? " — " + loc.admin1 : "");
        if (seen[label]) return;
        seen[label] = true;
        var b = document.createElement("button");
        b.type = "button";
        b.className = "btn-secondary btn-sm weather-pick";
        b.textContent = label;
        b.addEventListener("click", function () { runWeatherFetch(loc); });
        weatherPicks.appendChild(b);
      });
      weatherPicks.hidden = false;
    }
    function fillWeather(loc, w) {
      var temp = Math.round(w.current.temperature_2m * 10) / 10;
      var humidity = Math.round(w.current.relative_humidity_2m);
      var rain = Math.round((w.daily && w.daily.precipitation_sum || []).reduce(function (a, b) { return a + (b || 0); }, 0) * 10) / 10;
      [["k-temperature", temp], ["k-humidity", humidity], ["k-rainfall", rain]].forEach(function (p) {
        var el = document.getElementById(p[0]);
        if (el) el.value = p[1];
      });
      setWeatherNote("Weather for " + loc.name + (loc.admin1 ? ", " + loc.admin1 : "") + ": " + temp + "°C, " + humidity +
        "% humidity, " + rain + " mm rain over the next 7 days. N/P/K and pH still need a soil test (or Fill sample values).");
    }
    function runWeatherFetch(loc) {
      weatherBusy = true;
      weatherBtn.disabled = true;
      clearWeatherPicks();
      setWeatherNote("Fetching weather for " + loc.name + (loc.admin1 ? ", " + loc.admin1 : "") + "…");
      var url = "https://api.open-meteo.com/v1/forecast?latitude=" + loc.latitude + "&longitude=" + loc.longitude +
                "&current=temperature_2m,relative_humidity_2m&daily=precipitation_sum&forecast_days=7&timezone=Asia%2FManila";
      return weatherFetchJson(url).then(function (w) {
        if (!w || !w.current || typeof w.current.temperature_2m !== "number" || typeof w.current.relative_humidity_2m !== "number") {
          throw new Error("unexpected weather reply");
        }
        fillWeather(loc, w);
      }).catch(function (err) {
        setWeatherNote("Weather fetch failed (" + err.message + "). Check your internet connection or use Fill sample values.");
      }).then(function () { weatherBusy = false; weatherBtn.disabled = false; });
    }
    weatherBtn.addEventListener("click", function () {
      if (weatherBusy) return;
      var city = weatherCity ? weatherCity.value.trim() : "";
      clearWeatherPicks();
      if (!city) {
        setWeatherNote("Type your city or municipality first (e.g. Lucena, Quezon).");
        if (weatherCity) weatherCity.focus();
        return;
      }
      weatherBusy = true;
      weatherBtn.disabled = true;
      setWeatherNote("Finding " + city + "…");
      findPlaces(city).then(function (found) {
        if (!found.results.length) {
          setWeatherNote('No Philippine city or municipality found for "' + city + '". Try the place name only, e.g. Lucena.');
          return;
        }
        var qKey = placeKey(found.query);
        var matches = [];
        var seen = {};
        found.results.forEach(function (loc) {
          if (placeKey(loc.name) !== qKey) return;
          var id = loc.name + "|" + (loc.admin1 || "");
          if (!seen[id]) { seen[id] = true; matches.push(loc); }
        });
        // Among same-named places, a lone "... City" entry is almost always the city people mean.
        if (matches.length > 1) {
          var cityMatches = matches.filter(function (loc) { return /\bcity$/i.test(loc.name); });
          if (cityMatches.length === 1) matches = cityMatches;
        }
        if (matches.length === 1) return runWeatherFetch(matches[0]);
        if (matches.length > 1) { renderWeatherPicks("Several places in the Philippines match “" + found.query + "”. Pick yours:", matches); return; }
        renderWeatherPicks('No exact match for "' + city + '". Closest places — pick one:', found.results);
      }).catch(function (err) {
        setWeatherNote("Weather lookup failed (" + err.message + "). Check your internet connection or use Fill sample values.");
      }).then(function () { weatherBusy = false; weatherBtn.disabled = false; });
    });
    if (weatherCity) {
      weatherCity.addEventListener("keydown", function (e) {
        if (e.key === "Enter") { e.preventDefault(); weatherBtn.click(); }
      });
    }
  }

  // Random Forest prediction (Python preview service /api/ml - demo page).
  var mlBtn = document.getElementById("ml-btn");
  if (mlBtn) {
    mlBtn.addEventListener("click", function () {
      var ids = { Nitrogen: "k-Nitrogen", phosphorus: "k-phosphorus", potassium: "k-potassium",
                  temperature: "k-temperature", humidity: "k-humidity", ph: "k-ph", rainfall: "k-rainfall" };
      var payload = {}, ok = true;
      Object.keys(ids).forEach(function (f) {
        var el = document.getElementById(ids[f]);
        var v = el ? parseFloat(el.value) : NaN;
        if (isNaN(v)) ok = false;
        payload[f] = v;
      });
      if (!ok) { alert("Fill all 7 soil-test values first (or use weather/presets)."); return; }
      var out = document.getElementById("ml-result");
      fetch("/api/ml", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!out) return;
          if (d.error) { out.innerHTML = '<div class="error">' + esc(d.error) + "</div>"; return; }
          var rows = d.top5.map(function (t) {
            return '<div class="bar-row"><span>' + esc(t.label) + '</span><span class="bar-track"><span class="bar-fill" style="display:block;width:' +
              Math.round(t.probability * 100) + '%"></span></span><span>' + Math.round(t.probability * 100) + '%</span></div>';
          }).join("");
          out.innerHTML = '<section class="card"><h2><i data-lucide="brain"></i> Random Forest prediction</h2>' +
            '<div class="top-pick">Best match: <b>' + esc(d.prediction) + "</b></div>" + rows +
            '<p class="hint">' + esc(d.model || "") + " (held-out accuracy 99.5% on held-out dataset rows.)</p></section>";
          if (window.lucide) window.lucide.createIcons();
          out.scrollIntoView({ behavior: "smooth" });
        })
        .catch(function () { alert("ML service unavailable. Run: python app.py (scikit-learn required)."); });
    });
  }

  // Low-data mode toggle (persisted): hides photos, calmer motion.
  var lowBtn = document.createElement("button");
  lowBtn.type = "button";
  lowBtn.className = "lowdata-toggle";
  function paintLowBtn() {
    var on = localStorage.getItem("lowData") === "1";
    document.documentElement.classList.toggle("low-data", on);
    lowBtn.innerHTML = '<i data-lucide="wifi-off" aria-hidden="true"></i> Low-data: ' + (on ? "ON" : "OFF");
    if (window.lucide) window.lucide.createIcons();
    document.dispatchEvent(new Event("cropadvisory:lowdata"));
  }
  lowBtn.addEventListener("click", function () {
    var on = localStorage.getItem("lowData") === "1";
    localStorage.setItem("lowData", on ? "0" : "1");
    paintLowBtn();
  });
  var lowSlot = document.getElementById("lowdata-slot");
  if (lowSlot) {
    lowSlot.appendChild(lowBtn);
  } else {
    lowBtn.classList.add("lowdata-float");
    document.body.appendChild(lowBtn);
  }
  paintLowBtn();

  // ---- Landing hero background video: rotate clips, with fallbacks ----
  var heroVideo = document.getElementById("hero-video");
  var heroPause = document.getElementById("hero-pause");
  if (heroVideo) {
    var heroClips = [];
    try { heroClips = JSON.parse(heroVideo.getAttribute("data-clips") || "[]"); } catch (e) { heroClips = []; }
    var heroReduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var heroSaveData = !!(navigator.connection && navigator.connection.saveData);
    var heroIndex = 0;
    var heroPausedByUser = false;
    var heroFails = 0;
    var heroSwitching = false;

    function heroAllowed() {
      return !heroReduce && !heroSaveData && localStorage.getItem("lowData") !== "1"
        && !heroPausedByUser && heroClips.length > 0;
    }
    function heroFade(on) { heroVideo.classList.toggle("is-fading", on); }
    function heroButton(playing) {
      if (!heroPause) return;
      heroPause.hidden = false;
      heroPause.setAttribute("aria-label", playing ? "Pause background video" : "Play background video");
      heroPause.innerHTML = '<i data-lucide="' + (playing ? "pause" : "play") + '" aria-hidden="true"></i>';
      if (window.lucide) window.lucide.createIcons();
    }
    function heroPlay() {
      if (!heroAllowed()) return;
      heroVideo.play().then(function () {
        heroButton(true);
      }).catch(function () { /* autoplay blocked: poster stays visible */ });
    }
    function heroNext() {
      if (heroSwitching || !heroAllowed()) return;
      heroSwitching = true;
      heroIndex = (heroIndex + 1) % heroClips.length;
      heroFade(true);
      window.setTimeout(function () {
        heroVideo.src = heroClips[heroIndex];
        heroVideo.load();
        heroVideo.play().then(function () { heroFade(false); }).catch(function () { heroFade(false); });
        window.setTimeout(function () { heroFade(false); }, 1400);
        heroSwitching = false;
      }, 450);
    }
    heroVideo.addEventListener("playing", function () { heroFails = 0; heroSwitching = false; });
    heroVideo.addEventListener("ended", heroNext);
    heroVideo.addEventListener("error", function () {
      heroFails++;
      heroSwitching = false;
      if (heroFails >= heroClips.length) { heroVideo.pause(); heroFade(true); return; }
      heroNext();
    });
    if (heroPause) {
      heroPause.addEventListener("click", function () {
        if (heroVideo.paused) {
          heroPausedByUser = false;
          heroFails = 0;
          heroPlay();
        } else {
          heroPausedByUser = true;
          heroVideo.pause();
          heroButton(false);
        }
      });
    }
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) heroVideo.pause();
      else if (heroAllowed()) heroPlay();
    });
    if ("IntersectionObserver" in window) {
      var heroObs = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) { if (heroAllowed()) heroPlay(); }
        else heroVideo.pause();
      }, { threshold: 0.05 });
      heroObs.observe(heroVideo);
    }
    document.addEventListener("cropadvisory:lowdata", function () {
      if (localStorage.getItem("lowData") === "1") { heroVideo.pause(); }
      else if (heroAllowed()) heroPlay();
    });
    heroPlay();
  }

  // ---- Landing scroll reveal (one-time, motion allowed only) ----
  var revealEls = document.querySelectorAll("[data-reveal]");
  var motionAllowed = !(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches)
    && !(navigator.connection && navigator.connection.saveData);
  if (revealEls.length && "IntersectionObserver" in window && motionAllowed && localStorage.getItem("lowData") !== "1") {
    document.documentElement.classList.add("reveal-ready");
    var revealObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add("is-revealed");
          revealObs.unobserve(en.target);
        }
      });
    }, { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });
    revealEls.forEach(function (el) { revealObs.observe(el); });
  }

  // ---- Landing sprout cursor follower ("pollen" dot): desktop fine pointer only ----
  if (document.body.classList.contains("landing") && motionAllowed
      && window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches
      && window.innerWidth >= 1024) {
    var dot = document.createElement("div");
    dot.className = "cursor-dot";
    dot.setAttribute("aria-hidden", "true");
    document.body.appendChild(dot);
    var dotX = -100, dotY = -100, curX = -100, curY = -100, dotRaf = null, dotShown = false;
    function dotEnabled() { return localStorage.getItem("lowData") !== "1"; }
    function dotFrame() {
      curX += (dotX - curX) * 0.2;
      curY += (dotY - curY) * 0.2;
      dot.style.transform = "translate3d(" + curX.toFixed(1) + "px," + curY.toFixed(1) + "px,0)";
      if (Math.abs(dotX - curX) > 0.4 || Math.abs(dotY - curY) > 0.4) {
        dotRaf = window.requestAnimationFrame(dotFrame);
      } else {
        dotRaf = null;
      }
    }
    function dotKick() { if (dotRaf === null) dotRaf = window.requestAnimationFrame(dotFrame); }
    document.addEventListener("pointermove", function (e) {
      if (e.pointerType && e.pointerType !== "mouse") return;
      if (!dotEnabled()) { dot.classList.remove("is-visible"); return; }
      dotX = e.clientX; dotY = e.clientY;
      if (!dotShown) { curX = dotX; curY = dotY; dotShown = true; }
      dot.classList.add("is-visible");
      var t = e.target;
      dot.classList.toggle("is-active", !!(t && t.closest && t.closest("a, button")));
      dotKick();
    }, { passive: true });
    document.addEventListener("pointerdown", function (e) {
      if ((e.pointerType && e.pointerType !== "mouse") || !dotEnabled()) return;
      dot.classList.remove("is-pulse");
      void dot.offsetWidth; // restart the ring pulse
      dot.classList.add("is-pulse");
    }, { passive: true });
    document.documentElement.addEventListener("pointerleave", function () { dot.classList.remove("is-visible"); });
    document.addEventListener("cropadvisory:lowdata", function () {
      if (!dotEnabled()) dot.classList.remove("is-visible");
    });
  }

  // ---- Top progress bar: shows only when a page navigation actually waits ----
  (function navProgress() {
    var bar = null, showTimer = null, safetyTimer = null;
    function start() {
      if (showTimer !== null || safetyTimer !== null) return;
      showTimer = window.setTimeout(function () {
        showTimer = null;
        if (!bar) {
          bar = document.createElement("div");
          bar.className = "nav-progress";
          bar.setAttribute("aria-hidden", "true");
          document.body.appendChild(bar);
        }
        bar.classList.remove("is-done");
        void bar.offsetWidth; // restart the width transition
        bar.classList.add("is-on");
        safetyTimer = window.setTimeout(done, 15000); // never leave it stuck on a cancelled navigation
      }, 120);
    }
    function done() {
      if (showTimer !== null) { window.clearTimeout(showTimer); showTimer = null; }
      if (safetyTimer !== null) { window.clearTimeout(safetyTimer); safetyTimer = null; }
      if (!bar) return;
      bar.classList.remove("is-on");
      bar.classList.add("is-done");
    }
    document.addEventListener("click", function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
      if (!a || a.hasAttribute("download") || (a.target && a.target !== "_self")) return;
      var url;
      try { url = new URL(a.href, location.href); } catch (err) { return; }
      if (url.origin !== location.origin) return;
      if (url.pathname === location.pathname && url.search === location.search) return; // hash / same page
      start();
    });
    document.addEventListener("submit", function (e) {
      if (e.defaultPrevented || document.body.getAttribute("data-mode") === "api") return;
      var f = e.target;
      if (!f || (f.method && f.method.toLowerCase() !== "post") || (f.target && f.target !== "_self")) return;
      start();
    });
    window.addEventListener("pageshow", done);
    window.addEventListener("pagehide", done);
  })();

  // Offline support: cache the app shell/assets with a service worker.
  if ("serviceWorker" in navigator) {
    navigator.serviceWorker.register("sw.js").catch(function () { /* optional */ });
  }

  // Focus the result after PRG redirect, or the error summary after a failed submit.
  (function focusOnLoad() {
    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var results = document.getElementById("results");
    if (results && location.hash === "#results") {
      results.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
      results.focus({ preventScroll: true });
      return;
    }
    var errSummary = document.getElementById("error-summary");
    if (errSummary) errSummary.focus();
  })();
})();
