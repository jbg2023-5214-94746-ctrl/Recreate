<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireCbo();

$user = getCurrentUser();
$pageTitle = 'Edit Event - CBO Event Manager';
$error = '';
$success = '';

$eventId = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = :id AND user_id = :user_id AND status IN ('pending', 'changes_requested')");
$stmt->execute(['id' => $eventId, 'user_id' => $user['unique_id']]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: my-events.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $venue = trim($_POST['venue'] ?? '');
    $manager = trim($_POST['manager'] ?? '');
    $changeDetails = trim($_POST['change_details'] ?? '');

    if (empty($title) || empty($startDate) || empty($endDate) || empty($venue) || empty($manager)) {
        $error = 'All fields are required.';
    } elseif (strtotime($endDate) < strtotime($startDate)) {
        $error = '❌ End date must be after start date!';
    } elseif (in_array(date('m', strtotime($startDate)), ['06','07']) ||
              in_array(date('m', strtotime($endDate)), ['06','07'])) {
        $error = '❌ No events allowed during June-July (Year Break)!';
    } else {
        $conflicts = checkVenueConflict($pdo, $venue, $startDate, $endDate, $eventId);
        if (!empty($conflicts)) {
            $error = '❌ Conflict detected with another event!';
        } else {
            $eventFolder = $event['event_folder'];
            if (empty($eventFolder)) {
                $eventFolder = createEventFolder($user['unique_id'], $title);
            }

            $proposalPath = $event['proposal_path'];

            if (isset($_FILES['proposal']) && $_FILES['proposal']['error'] === UPLOAD_ERR_OK) {
                $targetDir = $eventFolder . 'proposal/';
                $fileName = time() . '_' . basename($_FILES['proposal']['name']);
                $targetFile = $targetDir . $fileName;

                if (move_uploaded_file($_FILES['proposal']['tmp_name'], $targetFile)) {
                    $proposalPath = $targetFile;
                } else {
                    $error = 'Failed to upload new proposal.';
                }
            }

            if (empty($error)) {
                $stmt = $pdo->prepare("UPDATE events SET title = :title, start_date = :start_date, end_date = :end_date, venue = :venue, manager = :manager, proposal_path = :proposal_path, event_folder = :event_folder, change_request_details = :change_details, status = 'pending', admin_comments = NULL WHERE id = :id");
                $stmt->execute([
                    'title' => $title,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'venue' => $venue,
                    'manager' => $manager,
                    'proposal_path' => $proposalPath,
                    'event_folder' => $eventFolder,
                    'change_details' => $changeDetails,
                    'id' => $eventId,
                ]);

                $success = '✅ Event updated successfully and sent for re-approval!';
                header('refresh:2; url=my-events.php');
            }
        }
    }
}
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-10 overflow-auto">
    <a href="my-events.php" class="text-blue-600 hover:underline mb-6 inline-block">← Back to My Events</a>

    <h2 class="text-3xl font-bold mb-6">Edit Event</h2>

    <?php if ($error): ?>
    <div class="bg-red-100 p-4 rounded-2xl mb-6"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="bg-green-100 p-4 rounded-2xl mb-6"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl shadow p-10 max-w-2xl">
        <div class="space-y-6">
            <div>
                <label class="block font-medium mb-2">Event Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required
                       class="w-full p-4 border border-gray-300 rounded-2xl">
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label class="block font-medium mb-2">Start Date</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($event['start_date']); ?>" required
                           class="w-full p-4 border border-gray-300 rounded-2xl">
                </div>
                <div>
                    <label class="block font-medium mb-2">End Date</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($event['end_date']); ?>" required
                           class="w-full p-4 border border-gray-300 rounded-2xl">
                </div>
            </div>

            <div>
                <label class="block font-medium mb-2">Venue</label>
                <input type="text" name="venue" value="<?php echo htmlspecialchars($event['venue']); ?>" required
                       class="w-full p-4 border border-gray-300 rounded-2xl">
            </div>

            <div>
                <label class="block font-medium mb-2">Event Manager</label>
                <input type="text" name="manager" value="<?php echo htmlspecialchars($event['manager']); ?>" required
                       class="w-full p-4 border border-gray-300 rounded-2xl">
            </div>

            <div>
                <label class="block font-medium mb-2">Current Proposal</label>
                <?php if (!empty($event['proposal_path']) && file_exists($event['proposal_path'])):
                    $proposalUrl = fileToUrl($event['proposal_path']);
                    $isPdf = isPdf($event['proposal_path']);
                ?>
                <div class="mb-4 p-4 bg-gray-50 border border-gray-200 rounded-2xl">
                    <div class="flex justify-between items-center mb-3">
                        <span class="text-sm text-gray-700"><?php echo htmlspecialchars(basename($event['proposal_path'])); ?></span>
                        <a href="<?php echo htmlspecialchars($proposalUrl); ?>" target="_blank" class="text-blue-600 hover:underline text-sm font-medium">
                            Open in New Tab →
                        </a>
                    </div>
                    <?php if ($isPdf): ?>
                    <div onclick="document.getElementById('proposalPreviewModal').classList.remove('hidden')"
                         class="cursor-pointer group relative bg-white border border-gray-200 rounded-xl overflow-hidden hover:shadow-lg transition">
                        <div class="w-full h-48 flex items-center justify-center bg-gray-100">
                            <div class="text-center">
                                <svg class="w-12 h-12 mx-auto text-red-500 mb-2" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 2l5 5h-5V4zM6 20V4h5v7h7v9H6z"/>
                                </svg>
                                <p class="text-sm text-gray-500 group-hover:text-blue-600 transition">Click to preview</p>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="bg-white border border-gray-200 rounded-xl p-4 text-center">
                        <svg class="w-10 h-10 mx-auto text-blue-500 mb-2" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 2l5 5h-5V4zM6 20V4h5v7h7v9H6z"/>
                        </svg>
                        <p class="text-sm text-gray-500">Word Document — <a href="<?php echo htmlspecialchars($proposalUrl); ?>" target="_blank" class="text-blue-600 hover:underline">Open to view</a></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <label class="block text-sm font-medium mb-2 mt-4">Upload New Proposal</label>
                <input type="file" id="newProposalInput" name="proposal" accept=".pdf,.doc,.docx"
                       class="w-full p-4 border border-gray-300 rounded-2xl"
                       onchange="previewNewProposal(this)">
                <div id="newProposalPreview" class="hidden mt-3 mb-4 p-4 bg-gray-50 border border-gray-200 rounded-2xl">
                    <div class="flex justify-between items-center mb-3">
                        <span id="newProposalName" class="text-sm text-gray-700"></span>
                        <a id="newProposalOpenBtn" href="#" target="_blank" class="text-blue-600 hover:underline text-sm font-medium">
                            Open in New Tab →
                        </a>
                    </div>
                    <div id="newProposalPreviewCard" class="hidden cursor-pointer group relative bg-white border border-gray-200 rounded-xl overflow-hidden hover:shadow-lg transition">
                        <div class="w-full h-48 flex items-center justify-center bg-gray-100">
                            <div class="text-center">
                                <svg class="w-12 h-12 mx-auto text-red-500 mb-2" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 2l5 5h-5V4zM6 20V4h5v7h7v9H6z"/>
                                </svg>
                                <p class="text-sm text-gray-500 group-hover:text-blue-600 transition">Click to preview</p>
                            </div>
                        </div>
                    </div>
                    <div id="newProposalDocIcon" class="hidden bg-white border border-gray-200 rounded-xl p-4 text-center">
                        <svg class="w-10 h-10 mx-auto text-blue-500 mb-2" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 2l5 5h-5V4zM6 20V4h5v7h7v9H6z"/>
                        </svg>
                        <p class="text-sm text-gray-500">Word Document</p>
                    </div>
                    <button type="button" onclick="clearNewProposal()" class="mt-3 text-sm text-red-600 hover:text-red-800 font-medium">✕ Remove</button>
                </div>
            </div>

            <div>
                <label class="block font-medium mb-2">Reason for Changes (Optional)</label>
                <textarea name="change_details" rows="3"
                          class="w-full p-4 border border-gray-300 rounded-2xl"><?php echo htmlspecialchars($event['change_request_details'] ?? ''); ?></textarea>
            </div>

            <button type="submit" name="submit_changes"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white py-5 rounded-2xl text-lg font-semibold">
                Update Event & Resubmit for Approval
            </button>
        </div>
    </form>
    <?php endif; ?>
</main>

<?php if (!empty($event['proposal_path']) && file_exists($event['proposal_path']) && isPdf($event['proposal_path'])): ?>
<div id="proposalPreviewModal" class="hidden fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl w-full max-w-4xl mx-4 max-h-[90vh] flex flex-col shadow-2xl">
        <div class="flex justify-between items-center p-4 border-b">
            <h3 class="text-lg font-semibold"><?php echo htmlspecialchars(basename($event['proposal_path'])); ?></h3>
            <button onclick="document.getElementById('proposalPreviewModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-hidden">
            <iframe src="<?php echo htmlspecialchars(fileToUrl($event['proposal_path'])); ?>" class="w-full h-full min-h-[70vh]" frameborder="0"></iframe>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="newProposalModal" class="hidden fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl w-full max-w-4xl mx-4 max-h-[90vh] flex flex-col shadow-2xl">
        <div class="flex justify-between items-center p-4 border-b">
            <h3 id="newProposalModalTitle" class="text-lg font-semibold"></h3>
            <button onclick="document.getElementById('newProposalModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-hidden">
            <iframe id="newProposalIframe" class="w-full h-full min-h-[70vh]" frameborder="0"></iframe>
        </div>
    </div>
</div>

<script>
let newProposalBlobUrl = '';

function previewNewProposal(input) {
    if (!input.files || !input.files[0]) return;

    const file = input.files[0];
    const ext = file.name.split('.').pop().toLowerCase();
    const isPdf = ext === 'pdf';

    document.getElementById('newProposalName').textContent = file.name;
    document.getElementById('newProposalPreview').classList.remove('hidden');

    if (newProposalBlobUrl) {
        URL.revokeObjectURL(newProposalBlobUrl);
    }
    newProposalBlobUrl = URL.createObjectURL(file);

    document.getElementById('newProposalOpenBtn').href = newProposalBlobUrl;

    if (isPdf) {
        document.getElementById('newProposalPreviewCard').classList.remove('hidden');
        document.getElementById('newProposalDocIcon').classList.add('hidden');
        document.getElementById('newProposalPreviewCard').onclick = function() {
            document.getElementById('newProposalModalTitle').textContent = file.name;
            document.getElementById('newProposalIframe').src = newProposalBlobUrl;
            document.getElementById('newProposalModal').classList.remove('hidden');
        };
    } else {
        document.getElementById('newProposalPreviewCard').classList.add('hidden');
        document.getElementById('newProposalDocIcon').classList.remove('hidden');
    }
}

function clearNewProposal() {
    document.getElementById('newProposalInput').value = '';
    document.getElementById('newProposalPreview').classList.add('hidden');
    if (newProposalBlobUrl) {
        URL.revokeObjectURL(newProposalBlobUrl);
        newProposalBlobUrl = '';
    }
}
</script>

<?php include __DIR__ . '/components/footer.php'; ?>
