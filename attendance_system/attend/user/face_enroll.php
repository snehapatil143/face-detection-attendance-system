<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();
$user = current_user();

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h5 mb-0">Face Enrollment</h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?php echo url('user/dashboard.php'); ?>">Back</a>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body">
          <p class="text-muted small">We will capture several face samples from your camera to build your profile for check-in/out verification.</p>

          <div class="mb-2">
            <video id="video" autoplay muted playsinline style="width:100%; max-height: 360px; background:#000; border-radius: .5rem;"></video>
            <canvas id="overlay" style="position: absolute; left:-9999px;"></canvas>
          </div>

          <div class="d-flex gap-2">
            <a id="btnClear" class="btn btn-outline-danger btn-sm" href="<?php echo url('user/face_clear.php'); ?>">Clear Existing</a>
          </div>
          <div class="mt-3">
            <div class="progress" style="height: 8px;">
              <div id="progressBar" class="progress-bar" style="width: 0%"></div>
            </div>
            <div class="small text-muted mt-2" id="status">Idle</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body">
          <h2 class="h6">Instructions</h2>
          <ul class="small mb-0">
            <li>Ensure good lighting and keep your face centered.</li>
            <li>Look slightly left/right between captures for variety.</li>
            <li>It will automatically capture 5 samples and save.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
  const video = document.getElementById('video');
  const overlay = document.getElementById('overlay');
  const statusEl = document.getElementById('status');
  const progressBar = document.getElementById('progressBar');

  let stream = null;
  let descriptors = [];
  const REQUIRED = 5;
  const MODEL_URL = 'https://justadudewhohacks.github.io/face-api.js/models';

  // No liveness at enrollment; capture samples directly

  async function loadModels() {
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
  }

  async function startAutoEnrollment() {
    try {
      await loadModels();
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
      video.srcObject = stream;
      statusEl.textContent = 'Align your face. Capturing samples...';
      const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 });
      const interval = setInterval(async () => {
        const result = await faceapi.detectSingleFace(video, options).withFaceLandmarks().withFaceDescriptor();
        if (result) {
          descriptors.push(Array.from(result.descriptor));
          const pct = Math.min(100, Math.round((descriptors.length / REQUIRED) * 100));
          progressBar.style.width = pct + '%';
          statusEl.textContent = `Captured sample ${descriptors.length}/${REQUIRED}`;
        }
        if (descriptors.length >= REQUIRED) {
          clearInterval(interval);
          await saveProfile();
        }
      }, 500);
    } catch (err) {
      statusEl.textContent = 'Camera error: ' + (err?.message || err);
    }
  }

  async function saveProfile() {
    statusEl.textContent = 'Saving profile...';
    const res = await fetch('<?php echo url('user/face_save.php'); ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ descriptors })
    });
    if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
    if (res.ok) {
      statusEl.textContent = 'Profile saved. Redirecting...';
      setTimeout(() => location.href = '<?php echo url('user/dashboard.php'); ?>', 700);
    } else {
      statusEl.textContent = 'Failed to save profile.';
    }
  }

  // Auto start
  window.addEventListener('load', startAutoEnrollment);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
