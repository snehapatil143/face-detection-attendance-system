<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';


require_login();
$user = current_user();

// Handle actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf'] ?? null)) {
        $error = 'Invalid request (CSRF)';
    } else {
        $action = $_POST['action'] ?? '';
        // If user has a face profile, require verified flag for attendance actions
        $faceRequiredActions = ['check_in','check_out','pause','resume'];
        $uidTmp = (int)$user['id'];
        $faceReqStmt = $pdo->prepare('SELECT 1 FROM `user_faces` WHERE `user_id` = ?');
        $faceReqStmt->execute([$uidTmp]);
        $faceExists = (bool)$faceReqStmt->fetchColumn();
        if (in_array($action, $faceRequiredActions, true)) {
            if (!$faceExists) {
                $error = 'Face profile required to mark attendance. Please set up your face first.';
            } elseif (($_POST['face_verified'] ?? '0') !== '1') {
                $error = 'Face verification required.';
            }
        }
        if ($error) {
            // Skip action handling if face verification failed
        } else {
        $uid = (int)$user['id'];
        $today = (new DateTime('now'))->format('Y-m-d');
        $now = (new DateTime('now'))->format('Y-m-d H:i:s');

        // Fetch today's record if any
        $stmt = $pdo->prepare('SELECT * FROM attendance WHERE user_id = ? AND date = ? LIMIT 1');
        $stmt->execute([$uid, $today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($action === 'check_in') {
            if ($row && !empty($row['check_in']) && empty($row['check_out'])) {
                $error = 'Already checked in. Please check out first.';
            } elseif ($row && !empty($row['check_in']) && !empty($row['check_out'])) {
                $error = 'You have already completed today\'s attendance.';
            } else {
                if ($row) {
                    $upd = $pdo->prepare('UPDATE attendance SET check_in = ?, updated_at = ? WHERE id = ?');
                    $upd->execute([$now, $now, $row['id']]);
                } else {
                    $ins = $pdo->prepare('INSERT INTO attendance (user_id, date, check_in, created_at, updated_at) VALUES (?,?,?,?,?)');
                    $ins->execute([$uid, $today, $now, $now, $now]);
                }
                $message = 'Checked in at ' . $now;
            }
        } elseif ($action === 'check_out') {
            if (!$row || empty($row['check_in'])) {
                $error = 'You have not checked in yet.';
            } elseif (!empty($row['check_out'])) {
                $error = 'Already checked out for today.';
            } else {
                // Close any open pause at checkout time
                $open = $pdo->prepare('SELECT id FROM `attendance_pauses` WHERE `attendance_id` = ? AND `end_time` IS NULL ORDER BY id DESC LIMIT 1');
                $open->execute([$row['id']]);
                $openPause = $open->fetch(PDO::FETCH_ASSOC);
                if ($openPause) {
                    $pdo->prepare('UPDATE `attendance_pauses` SET `end_time` = ?, `updated_at` = ? WHERE id = ?')->execute([$now, $now, $openPause['id']]);
                }

                $upd = $pdo->prepare('UPDATE attendance SET check_out = ?, updated_at = ? WHERE id = ?');
                $upd->execute([$now, $now, $row['id']]);
                $message = 'Checked out at ' . $now;
            }
        } elseif ($action === 'pause') {
            if (!$row || empty($row['check_in']) || !empty($row['check_out'])) {
                $error = 'Pause not available right now.';
            } else {
                // Ensure no open pause
                $open = $pdo->prepare('SELECT COUNT(*) AS c FROM `attendance_pauses` WHERE `attendance_id` = ? AND `end_time` IS NULL');
                $open->execute([$row['id']]);
                $c = (int)($open->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
                if ($c > 0) {
                    $error = 'You are already paused.';
                } else {
                    $ins = $pdo->prepare('INSERT INTO `attendance_pauses` (`attendance_id`, `start_time`, `created_at`, `updated_at`) VALUES (?,?,?,?)');
                    $ins->execute([$row['id'], $now, $now, $now]);
                    $message = 'Paused at ' . $now;
                }
            }
        } elseif ($action === 'resume') {
            if (!$row || empty($row['check_in']) || !empty($row['check_out'])) {
                $error = 'Resume not available right now.';
            } else {
                $open = $pdo->prepare('SELECT id FROM `attendance_pauses` WHERE `attendance_id` = ? AND `end_time` IS NULL ORDER BY id DESC LIMIT 1');
                $open->execute([$row['id']]);
                $openPause = $open->fetch(PDO::FETCH_ASSOC);
                if (!$openPause) {
                    $error = 'You are not currently paused.';
                } else {
                    $upd = $pdo->prepare('UPDATE `attendance_pauses` SET `end_time` = ?, `updated_at` = ? WHERE id = ?');
                    $upd->execute([$now, $now, $openPause['id']]);
                    $message = 'Resumed at ' . $now;
                }
            }
        }
        }
    }
}

// Get today status
$uid = (int)$user['id'];
$today = (new DateTime('now'))->format('Y-m-d');
$stmt = $pdo->prepare('SELECT * FROM `attendance` WHERE user_id = ? AND date = ? LIMIT 1');
$stmt->execute([$uid, $today]);
$todayRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

// Recent records
$recent = $pdo->prepare('SELECT * FROM `attendance` WHERE user_id = ? ORDER BY `date` DESC, id DESC LIMIT 10');
$recent->execute([$uid]);
$recentRows = $recent->fetchAll(PDO::FETCH_ASSOC);

// Check if face profile exists
$faceRow = $pdo->prepare('SELECT 1 FROM `user_faces` WHERE user_id = ?');
$faceRow->execute([$uid]);
$hasFace = (bool)$faceRow->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<div class="container py-5">
  <div class="row g-4">
    <div class="col-12">
      <div class="card app-hero border-0 shadow rounded-4 overflow-hidden mb-2">
        <div class="card-body p-4 p-lg-5 text-white">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="hero-badge mb-3 bg-white bg-opacity-25 text-white border border-white border-opacity-25">Today • <?php echo e($today); ?></div>
              <h1 class="h2 fw-bold mb-1">Welcome back, <?php echo e($user['name']); ?></h1>
              <p class="mb-0 opacity-75">Ready to mark your attendance for the day?</p>
            </div>
            <div class="text-end d-none d-md-block">
              <div class="display-6 fw-bold live-clock" id="liveClock">--:--:--</div>
              <div class="small opacity-75 text-uppercase tracking-wider">Local time</div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <div class="col-lg-5">
      <div class="card border-0 shadow rounded-4 h-100">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
             <h2 class="h5 fw-bold mb-0">Action Center</h2>
        </div>
        <div class="card-body p-4">
          <?php if ($message): ?>
            <div class="alert alert-success d-flex align-items-center py-2 border-0 shadow-sm rounded-3">
                 <i class="bi bi-check-circle-fill me-2"></i> <?php echo e($message); ?>
            </div>
          <?php endif; ?>
          <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center py-2 border-0 shadow-sm rounded-3">
                 <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e($error); ?>
            </div>
          <?php endif; ?>

          <ul class="list-group list-group-flush mb-4 rounded-3 border">
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <span class="text-secondary fw-medium">Check-in</span>
              <span class="badge rounded-pill text-bg-<?php echo $todayRow && $todayRow['check_in'] ? 'success' : 'secondary'; ?> bg-opacity-10 text-<?php echo $todayRow && $todayRow['check_in'] ? 'success' : 'secondary'; ?> border border-<?php echo $todayRow && $todayRow['check_in'] ? 'success' : 'secondary'; ?>-subtle">
                  <?php echo $todayRow['check_in'] ? (new DateTime($todayRow['check_in']))->format('h:i A') : '--:--'; ?>
              </span>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <span class="text-secondary fw-medium">Check-out</span>
               <span class="badge rounded-pill text-bg-<?php echo $todayRow && $todayRow['check_out'] ? 'success' : 'secondary'; ?> bg-opacity-10 text-<?php echo $todayRow && $todayRow['check_out'] ? 'success' : 'secondary'; ?> border border-<?php echo $todayRow && $todayRow['check_out'] ? 'success' : 'secondary'; ?>-subtle">
                  <?php echo $todayRow['check_out'] ? (new DateTime($todayRow['check_out']))->format('h:i A') : '--:--'; ?>
              </span>
            </li>
            <?php
              $pausedSecToday = 0;
              $isPaused = false;
              if ($todayRow) {
                $cap = $todayRow['check_out'] ?? (new DateTime('now'))->format('Y-m-d H:i:s');
                $pausedSecToday = pause_seconds_up_to($pdo, (int)$todayRow['id'], $cap);
                $isPaused = attendance_is_paused($pdo, (int)$todayRow['id']);
              }
            ?>
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <span class="text-secondary fw-medium">Paused Time</span>
              <span class="fw-bold"><?php echo e(seconds_to_hm($pausedSecToday)); ?><?php echo $isPaused ? ' <span class="text-warning small">(Active)</span>' : ''; ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <span class="text-secondary fw-medium">Total Worked</span>
              <span class="fw-bold text-dark"><?php echo ($todayRow && $todayRow['check_in'] && $todayRow['check_out']) ? e(seconds_to_hm(worked_seconds($pdo, $todayRow))) : '-'; ?></span>
            </li>
          </ul>

          <?php
            $canCheckIn = !$todayRow || empty($todayRow['check_in']);
            $canCheckOut = $todayRow && !empty($todayRow['check_in']) && empty($todayRow['check_out']);
            $canPause = $canCheckOut && !$isPaused;
            $canResume = $canCheckOut && $isPaused;
            $primaryAction = $canCheckIn ? 'check_in' : ($canCheckOut ? 'check_out' : ($canPause ? 'pause' : ($canResume ? 'resume' : '')));
            $primaryLabel = $primaryAction === 'check_in' ? 'Check In' : ($primaryAction === 'check_out' ? 'Check Out' : ($primaryAction === 'pause' ? 'Pause Session' : ($primaryAction === 'resume' ? 'Resume Work' : '')));
            $primaryClass = $primaryAction === 'check_in' ? 'success' : ($primaryAction === 'check_out' ? 'danger' : ($primaryAction === 'pause' ? 'warning' : 'info'));
          ?>
          <form id="attForm" method="post" class="d-grid gap-2">
            <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" id="formAction" value="">
            <input type="hidden" name="face_verified" id="faceVerified" value="0">
            
            <?php if ($primaryAction): ?>
              <button type="button" class="btn btn-<?php echo $primaryClass; ?> action-primary py-3 fw-bold shadow-sm" data-action="<?php echo $primaryAction; ?>">
                <i class="bi <?php echo $primaryAction==='check_in'?'bi-play-circle':($primaryAction==='check_out'?'bi-stop-circle':($primaryAction==='pause'?'bi-pause-circle':'bi-play-circle')); ?> me-2"></i>
                <?php echo $primaryLabel; ?>
              </button>
            <?php endif; ?>
            
            <div class="row g-2 mt-2">
               <?php if($canPause): ?>
               <div class="col"><button type="button" data-action="pause" class="btn btn-outline-secondary w-100 border-0 bg-light icon-link justify-content-center" <?php echo $canPause ? '' : 'disabled'; ?>>Pause</button></div>
               <?php endif; ?>
               <?php if($canResume): ?>
                <div class="col"><button type="button" data-action="resume" class="btn btn-outline-info w-100" <?php echo $canResume ? '' : 'disabled'; ?>>Resume</button></div>
               <?php endif; ?>
               <?php if($canCheckOut && $primaryAction !== 'check_out'): ?>
                <div class="col"><button type="button" data-action="check_out" class="btn btn-outline-danger w-100" <?php echo $canCheckOut ? '' : 'disabled'; ?>>Check Out</button></div>
               <?php endif; ?>
            </div>

          </form>

          <?php if ($hasFace): ?>
             <div class="d-flex align-items-center gap-2 mt-3 text-muted small justify-content-center">
                 <i class="bi bi-shield-check text-success"></i> Face verification enabled
             </div>
          <?php else: ?>
             <div class="alert alert-warning d-flex align-items-center mt-3 mb-0 py-2 small" role="alert">
                 <i class="bi bi-exclamation-triangle me-2"></i>
                 <div>Face ID not set. <a href="<?php echo url('user/face_enroll.php'); ?>" class="alert-link">Setup now</a></div>
             </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border-0 shadow rounded-4 h-100">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
             <h2 class="h5 fw-bold mb-0">Attendance History</h2>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="bg-light">
                <tr>
                  <th class="ps-4 py-3 text-secondary text-uppercase small fw-bold tracking-wider">Date</th>
                  <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">In</th>
                  <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Out</th>
                  <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Pause</th>
                  <th class="py-3 text-secondary text-uppercase small fw-bold tracking-wider">Work</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentRows): ?>
                  <tr><td colspan="5" class="text-center text-muted py-5">No records found.</td></tr>
                <?php else: ?>
                  <?php foreach ($recentRows as $r): ?>
                    <?php
                      $cap = $r['check_out'] ?? (new DateTime('now'))->format('Y-m-d H:i:s');
                      $paused = pause_seconds_up_to($pdo, (int)$r['id'], $cap);
                      $worked = worked_seconds($pdo, $r);
                    ?>
                    <tr>
                      <td class="ps-4 fw-medium text-dark"><?php echo e($r['date']); ?></td>
                      <td class="text-success"><?php echo e($r['check_in'] ? (new DateTime($r['check_in']))->format('H:i') : '-'); ?></td>
                      <td class="text-danger"><?php echo e($r['check_out'] ? (new DateTime($r['check_out']))->format('H:i') : '-'); ?></td>
                      <td class="text-muted small"><?php echo e(seconds_to_hm($paused)); ?></td>
                      <td class="fw-bold text-dark"><?php echo $worked > 0 ? e(seconds_to_hm($worked)) : '-'; ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    
    <?php
      // Timeline data logic remains same...
    ?>
    <div class="col-12">
      <div class="card border-0 shadow rounded-4">
        <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-0">
             <h2 class="h5 fw-bold mb-0">Today's Timeline</h2>
        </div>
        <div class="card-body p-4">
          <?php if (!$timeline): ?>
            <div class="text-center text-muted py-4">No activity recorded today yet.</div>
          <?php else: ?>
            <div class="timeline ms-2">
              <?php foreach ($timeline as $ev): ?>
                <div class="timeline-item">
                  <span class="dot <?php echo $ev['type']==='in'?'bg-success':($ev['type']==='out'?'bg-danger':'bg-warning'); ?>"></span>
                  <div class="small text-muted fw-bold mb-1"><?php echo (new DateTime($ev['time']))->format('h:i A'); ?></div>
                  <div class="d-flex align-items-center gap-2">
                      <span class="badge rounded-pill text-bg-light border border-secondary-subtle text-secondary fw-normal">
                          <?php echo e($ev['label']); ?>
                      </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php // Face verification modal and scripts ?>
<div class="modal" tabindex="-1" id="faceModal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Face Verification</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="ratio ratio-4x3 mb-2" style="background:#000;border-radius:.5rem;">
          <video id="fvVideo" autoplay muted playsinline style="width:100%;height:100%;object-fit:cover;"></video>
        </div>
        <div class="small text-muted" id="fvStatus">Initializing...</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="fvVerifyBtn" style="display:none">Verify</button>
      </div>
    </div>
  </div>
  <canvas id="fvCanvas" style="position:absolute;left:-9999px;"></canvas>
</div>

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
  (function(){
    let hasFace = <?php echo $hasFace ? 'true' : 'false'; ?>;
    const MODEL_URL = 'https://justadudewhohacks.github.io/face-api.js/models';
    const video = document.getElementById('fvVideo');
    const statusEl = document.getElementById('fvStatus');
    const verifyBtn = document.getElementById('fvVerifyBtn');
    const form = document.getElementById('attForm');
    const faceVerified = document.getElementById('faceVerified');
    const formAction = document.getElementById('formAction');
    const modalEl = document.getElementById('faceModal');
    const bsModal = new bootstrap.Modal(modalEl);
    let stream = null;
    let matcher = null;
    let pendingAction = null;

    async function loadModelsOnce(){
      if (!loadModelsOnce.loaded){
        await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
        await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
        await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
        loadModelsOnce.loaded = true;
      }
    }
    loadModelsOnce.loaded = false;

    async function ensureMatcher(){
      if (matcher) return matcher;
      const res = await fetch('<?php echo url('user/face_data.php'); ?>');
      const data = await res.json();
      if (!data.hasProfile || !data.descriptors || data.descriptors.length === 0){
        matcher = null;
        return null;
      }
      const labeled = new faceapi.LabeledFaceDescriptors('me', data.descriptors.map(d => new Float32Array(d)));
      matcher = new faceapi.FaceMatcher(labeled, 0.5);
      return matcher;
    }

    async function startCam(){
      if (stream) return;
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
      video.srcObject = stream;
    }

    // Tunables for smoother experience
    const DETECTOR_INPUT = 224;
    const SCORE_THR = 0.45;
    const MATCH_THR = 0.60; // tolerant match

    async function verifyOnce(){
      const opts = new faceapi.TinyFaceDetectorOptions({ inputSize: DETECTOR_INPUT, scoreThreshold: SCORE_THR });
      const det = await faceapi.detectSingleFace(video, opts).withFaceLandmarks().withFaceDescriptor();
      if (!det) return {ok:false, msg:'No face'};
      const m = await ensureMatcher();
      if (!m) return {ok:false, msg:'No profile'};
      const best = m.findBestMatch(det.descriptor);
      if (best) return {ok: best.distance <= MATCH_THR, distance: best.distance};
      return {ok:false, msg:'Not match'};
    }

    function submitAction(){
      formAction.value = pendingAction;
      form.submit();
    }

    // Button handler
    form.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;
      e.preventDefault();
      pendingAction = btn.dataset.action;
      if (!hasFace){
        window.location.href = '<?php echo url('user/face_enroll.php?return='); ?>' + encodeURIComponent(window.location.pathname);
        return;
      }
      await loadModelsOnce();
      await startCam();
      faceVerified.value = '0';
      bsModal.show();
      statusEl.textContent = 'Verifying face...';

      // Auto-verify loop until matched or timeout
      let attempts = 0;
      const vInt = setInterval(async () => {
        attempts++;
        const r = await verifyOnce();
        if (r.ok){
          clearInterval(vInt);
          statusEl.textContent = 'Verified.';
          faceVerified.value = '1';
          bsModal.hide();
          submitAction();
        } else if (attempts >= 20){
          clearInterval(vInt);
          statusEl.textContent = 'Face not recognized. Try again.';
        }
      }, 500);
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
      // Stop camera to free device
      if (stream){
        stream.getTracks().forEach(t => t.stop());
        stream = null;
        video.srcObject = null;
      }
    });
  })();
</script>
