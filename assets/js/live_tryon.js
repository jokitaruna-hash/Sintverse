/**
 * Sintverse - Live Virtual Try-On (MediaPipe Pose)
 * Versi perbaikan: pop-up selalu terbuka lebih dulu dan menampilkan pesan error yang jelas.
 */
(function () {
  let pose = null;
  let camera = null;
  let isRunning = false;
  let isMirrored = true;
  let activeMode = "mediapipe";
  let decartClient = null;
  let decartStream = null;
  let currentProduct = { img: "", nama: "", kat: "" };

  const clothingImg = new Image();
  clothingImg.crossOrigin = "anonymous";
  let clothingLoaded = false;

  const adjustments = { scale: 1.0, offsetX: 0, offsetY: 0, opacity: 0.95 };
  let prevBox = null;
  const SMOOTHING = 0.35;

  function lerp(a, b, t) { return a + (b - a) * t; }

  function getEl() {
    return {
      modal: document.getElementById("sv-tryon-modal"),
      openBtn: document.getElementById("btn-buka-tryon"),
      closeBtn: document.getElementById("btn-tutup-tryon"),
      video: document.getElementById("sv-tryon-video"),
      canvas: document.getElementById("sv-tryon-canvas"),
      remoteVideo: document.getElementById("sv-tryon-remote"),
      sliders: document.getElementById("sv-tryon-sliders"),
      btnModeMp: document.getElementById("btn-mode-mediapipe"),
      btnModeDecart: document.getElementById("btn-mode-decart"),
      status: document.getElementById("sv-tryon-status"),
      scaleSlider: document.getElementById("tryon-scale"),
      offsetXSlider: document.getElementById("tryon-offset-x"),
      offsetYSlider: document.getElementById("tryon-offset-y"),
      scaleVal: document.getElementById("tryon-scale-val"),
      offsetXVal: document.getElementById("tryon-offset-x-val"),
      offsetYVal: document.getElementById("tryon-offset-y-val"),
      btnReset: document.getElementById("btn-reset-tryon"),
      btnMirror: document.getElementById("btn-mirror-tryon"),
      btnCapture: document.getElementById("btn-capture-tryon")
    };
  }

  function setStatus(text, isError) {
    const { status } = getEl();
    if (!status) return;
    status.textContent = text;
    status.style.color = isError ? "#dc2626" : "#059669";
  }

  function loadClothingImage(src) {
    clothingLoaded = false;
    clothingImg.onload = function () { clothingLoaded = true; };
    clothingImg.onerror = function () {
      clothingLoaded = false;
      setStatus("Gagal memuat gambar baju (" + src + "). Pastikan file gambar ada.", true);
    };
    clothingImg.src = src;
  }

  function onPoseResults(results) {
    const { canvas } = getEl();
    if (!canvas) return;
    const ctx = canvas.getContext("2d");

    if (results.image && (canvas.width !== results.image.width || canvas.height !== results.image.height)) {
      canvas.width = results.image.width;
      canvas.height = results.image.height;
    }

    const w = canvas.width;
    const h = canvas.height;
    ctx.save();
    ctx.clearRect(0, 0, w, h);

    if (isMirrored) {
      ctx.translate(w, 0);
      ctx.scale(-1, 1);
    }

    if (results.image) {
      ctx.drawImage(results.image, 0, 0, w, h);
    }

    if (results.poseLandmarks && clothingLoaded) {
      const lm = results.poseLandmarks;
      const ls = lm[11], rs = lm[12], lh = lm[23], rh = lm[24];
      const visible = ls && rs && lh && rh && (ls.visibility || 0) > 0.45 && (rs.visibility || 0) > 0.45;

      if (visible) {
        setStatus("Tubuh terdeteksi. Atur slider jika posisi baju kurang pas.", false);
        const lsX = ls.x * w, lsY = ls.y * h;
        const rsX = rs.x * w, rsY = rs.y * h;
        const lhX = lh.x * w, lhY = lh.y * h;
        const rhX = rh.x * w, rhY = rh.y * h;

        const scX = (lsX + rsX) / 2, scY = (lsY + rsY) / 2;
        const hcX = (lhX + rhX) / 2, hcY = (lhY + rhY) / 2;

        const shoulderDist = Math.hypot(lsX - rsX, lsY - rsY);
        const torsoHeight = Math.hypot(hcX - scX, hcY - scY);

        const targetW = shoulderDist * 1.55 * adjustments.scale;
        const aspect = clothingImg.height / (clothingImg.width || 1);
        const targetH = Math.max(torsoHeight * 1.35 * adjustments.scale, targetW * aspect * 0.9);

        const cx = (scX + hcX) / 2 + adjustments.offsetX * (isMirrored ? -1 : 1);
        const cy = scY + torsoHeight * 0.48 + adjustments.offsetY;
        const angle = Math.atan2(lsY - rsY, lsX - rsX);

        if (!prevBox) {
          prevBox = { cx, cy, w: targetW, h: targetH, angle };
        } else {
          prevBox.cx = lerp(prevBox.cx, cx, SMOOTHING);
          prevBox.cy = lerp(prevBox.cy, cy, SMOOTHING);
          prevBox.w = lerp(prevBox.w, targetW, SMOOTHING);
          prevBox.h = lerp(prevBox.h, targetH, SMOOTHING);
          prevBox.angle = lerp(prevBox.angle, angle, SMOOTHING);
        }

        ctx.save();
        ctx.globalAlpha = adjustments.opacity;
        ctx.translate(prevBox.cx, prevBox.cy);
        ctx.rotate(prevBox.angle);
        ctx.drawImage(clothingImg, -prevBox.w / 2, -prevBox.h / 2, prevBox.w, prevBox.h);
        ctx.restore();
      } else {
        setStatus("Posisikan bahu sampai pinggul terlihat jelas di kamera.", false);
      }
    }
    ctx.restore();
  }

  async function startTryOn(imgUrl) {
    const { modal, video } = getEl();
    if (!modal) {
      alert("Elemen modal Virtual Try-On tidak ditemukan di halaman.");
      return;
    }

    // Selalu buka modal lebih dulu agar status/error langsung terlihat
    modal.hidden = false;
    prevBox = null;

    if (!imgUrl) {
      setStatus("Foto baju untuk Virtual Try-On belum tersedia.", true);
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setStatus("Browser memblokir akses kamera. Buka web melalui http://localhost atau https://.", true);
      return;
    }

    if (typeof Pose === "undefined" || typeof Camera === "undefined") {
      setStatus("Library MediaPipe Pose gagal dimuat. Pastikan koneksi internet aktif lalu muat ulang halaman.", true);
      return;
    }

    if (!video) {
      setStatus("Elemen video kamera tidak ditemukan.", true);
      return;
    }

    loadClothingImage(imgUrl);
    setStatus("Menyalakan kamera & memuat MediaPipe Pose...", false);

    try {
      if (!pose) {
        pose = new Pose({
          locateFile: function (file) { return "https://cdn.jsdelivr.net/npm/@mediapipe/pose/" + file; }
        });
        pose.setOptions({
          modelComplexity: 1,
          smoothLandmarks: true,
          enableSegmentation: false,
          minDetectionConfidence: 0.5,
          minTrackingConfidence: 0.5
        });
        pose.onResults(onPoseResults);
      }

      camera = new Camera(video, {
        onFrame: async function () {
          if (isRunning && pose) await pose.send({ image: video });
        },
        width: 640,
        height: 480
      });

      isRunning = true;
      await camera.start();
      setStatus("Kamera aktif. Berdiri sekitar 1-1,5 meter dari webcam.", false);
    } catch (err) {
      console.error("Virtual Try-On Error:", err);
      isRunning = false;
      const msg = (err && err.name === "NotAllowedError")
        ? "Izin kamera ditolak. Klik ikon gembok/kamera di address bar browser untuk mengizinkan."
        : (err && err.name === "NotFoundError")
          ? "Webcam tidak ditemukan di perangkat ini."
          : "Gagal menyalakan kamera: " + (err && err.message ? err.message : "cek izin browser.");
      setStatus(msg, true);
    }
  }

  function stopDecart() {
    const { remoteVideo, canvas } = getEl();
    if (decartClient) {
      try { if (typeof decartClient.disconnect === "function") decartClient.disconnect(); } catch (e) { }
      decartClient = null;
    }
    if (decartStream) {
      decartStream.getTracks().forEach(function (t) { t.stop(); });
      decartStream = null;
    }
    if (remoteVideo) {
      remoteVideo.srcObject = null;
      remoteVideo.hidden = true;
    }
    if (canvas) canvas.hidden = false;
  }

  function updateModeButtons() {
    const { btnModeMp, btnModeDecart, sliders } = getEl();
    const isDecart = activeMode === "decart";
    if (sliders) sliders.style.display = isDecart ? "none" : "grid";
    if (btnModeMp) {
      btnModeMp.style.background = isDecart ? "transparent" : "#7c3aed";
      btnModeMp.style.color = isDecart ? "#1e293b" : "#ffffff";
      btnModeMp.style.borderColor = isDecart ? "#cbd5e1" : "#7c3aed";
    }
    if (btnModeDecart) {
      btnModeDecart.style.background = isDecart ? "#7c3aed" : "transparent";
      btnModeDecart.style.color = isDecart ? "#ffffff" : "#1e293b";
      btnModeDecart.style.borderColor = isDecart ? "#7c3aed" : "#cbd5e1";
    }
  }

  async function startDecart() {
    const { video, canvas, remoteVideo } = getEl();
    activeMode = "decart";
    updateModeButtons();

    // Hentikan MediaPipe sementara agar kamera bisa dipakai WebRTC Decart
    isRunning = false;
    if (camera && typeof camera.stop === "function") {
      try { camera.stop(); } catch (e) { }
    }
    if (video && video.srcObject) {
      video.srcObject.getTracks().forEach(function (t) { t.stop(); });
      video.srcObject = null;
    }

    setStatus("Menghubungkan Live Video AI (Decart) untuk " + (currentProduct.nama || "produk ini") + "...", false);

    try {
      const r = await fetch("tryon_decart_token.php", { method: "POST" });
      const tk = await r.json();
      if (!tk.ok) {
        throw new Error(tk.error || "API Key Decart belum diatur di config/decart.php.");
      }

      let imageBlob = null;
      if (currentProduct.img) {
        try {
          const ir = await fetch(currentProduct.img);
          if (ir.ok) imageBlob = await ir.blob();
        } catch (e) { }
      }

      const sdk = await import("https://esm.sh/@decartai/sdk");
      const client = sdk.createDecartClient({ apiKey: tk.client_key });
      const modelName = tk.model || "lucy-2.5";
      const modelObj = (sdk.models && sdk.models.realtime) ? sdk.models.realtime(modelName) : modelName;
      const vidCfg = (modelObj && modelObj.width && modelObj.height)
        ? { frameRate: modelObj.fps || 25, width: modelObj.width, height: modelObj.height }
        : { width: 640, height: 480 };

      const media = await navigator.mediaDevices.getUserMedia({ video: vidCfg, audio: false });
      decartStream = media;

      const promptText = "Person wearing " + (currentProduct.nama || "fashion outfit")
        + (currentProduct.kat ? " (" + currentProduct.kat + ")" : "")
        + ", realistic fabric texture and natural fit, keep person face, hair, hands, and room background unchanged";

      decartClient = await client.realtime.connect(media, {
        model: modelObj,
        mirror: "auto",
        onRemoteStream: function (remoteStream) {
          if (remoteVideo) {
            remoteVideo.srcObject = remoteStream;
            remoteVideo.hidden = false;
          }
          if (canvas) canvas.hidden = true;
        },
        initialState: {
          prompt: { text: promptText, enhance: true }
        }
      });

      if (decartClient && typeof decartClient.set === "function") {
        const payload = { prompt: promptText, enhance: true };
        if (imageBlob) payload.image = imageBlob;
        await decartClient.set(payload);
      } else if (decartClient && typeof decartClient.setPrompt === "function") {
        await decartClient.setPrompt(promptText);
      }

      setStatus("Live Video AI (Decart) aktif memakai " + (currentProduct.nama || "baju ini") + "!", false);
    } catch (err) {
      stopDecart();
      setStatus(err && err.message ? err.message : "Gagal menghubungkan Decart Live Video AI.", true);
    }
  }

  function stopTryOn() {
    const { modal, video } = getEl();
    isRunning = false;
    stopDecart();
    if (camera && typeof camera.stop === "function") {
      try { camera.stop(); } catch (e) { }
    }
    if (video && video.srcObject) {
      video.srcObject.getTracks().forEach(function (t) { t.stop(); });
      video.srcObject = null;
    }
    if (modal) modal.hidden = true;
  }

  function init() {
    const el = getEl();
    if (!el.openBtn) return;

    el.openBtn.addEventListener("click", function () {
      currentProduct = {
        img: el.openBtn.getAttribute("data-tryon-img") || "",
        nama: el.openBtn.getAttribute("data-tryon-nama") || "",
        kat: el.openBtn.getAttribute("data-tryon-kat") || ""
      };
      activeMode = "mediapipe";
      updateModeButtons();
      startTryOn(currentProduct.img);
    });
    if (el.btnModeMp) {
      el.btnModeMp.addEventListener("click", function () {
        if (activeMode === "mediapipe" && isRunning) return;
        stopDecart();
        activeMode = "mediapipe";
        updateModeButtons();
        startTryOn(currentProduct.img);
      });
    }
    if (el.btnModeDecart) {
      el.btnModeDecart.addEventListener("click", function () {
        if (activeMode === "decart" && decartClient) return;
        startDecart();
      });
    }
    if (el.closeBtn) el.closeBtn.addEventListener("click", stopTryOn);
    if (el.modal) {
      el.modal.addEventListener("click", function (e) { if (e.target === el.modal) stopTryOn(); });
    }
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && el.modal && !el.modal.hidden) stopTryOn();
    });

    if (el.scaleSlider) {
      el.scaleSlider.addEventListener("input", function (e) {
        adjustments.scale = parseFloat(e.target.value);
        if (el.scaleVal) el.scaleVal.textContent = Math.round(adjustments.scale * 100) + "%";
      });
    }
    if (el.offsetXSlider) {
      el.offsetXSlider.addEventListener("input", function (e) {
        adjustments.offsetX = parseInt(e.target.value, 10);
        if (el.offsetXVal) el.offsetXVal.textContent = adjustments.offsetX + "px";
      });
    }
    if (el.offsetYSlider) {
      el.offsetYSlider.addEventListener("input", function (e) {
        adjustments.offsetY = parseInt(e.target.value, 10);
        if (el.offsetYVal) el.offsetYVal.textContent = adjustments.offsetY + "px";
      });
    }
    if (el.btnReset) {
      el.btnReset.addEventListener("click", function () {
        adjustments.scale = 1.0; adjustments.offsetX = 0; adjustments.offsetY = 0;
        if (el.scaleSlider) el.scaleSlider.value = "1";
        if (el.offsetXSlider) el.offsetXSlider.value = "0";
        if (el.offsetYSlider) el.offsetYSlider.value = "0";
        if (el.scaleVal) el.scaleVal.textContent = "100%";
        if (el.offsetXVal) el.offsetXVal.textContent = "0px";
        if (el.offsetYVal) el.offsetYVal.textContent = "0px";
      });
    }
    if (el.btnMirror) {
      el.btnMirror.addEventListener("click", function () {
        isMirrored = !isMirrored;
        el.btnMirror.textContent = isMirrored ? "Mirror: ON" : "Mirror: OFF";
      });
    }
    if (el.btnCapture && el.canvas) {
      el.btnCapture.addEventListener("click", function () {
        const a = document.createElement("a");
        a.download = "sintverse-tryon.png";
        a.href = el.canvas.toDataURL("image/png");
        a.click();
      });
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();