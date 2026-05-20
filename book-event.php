<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';
require_once __DIR__ . '/includes/helpers.php';

checkSchoolWifi();
requireCbo();

$user = getCurrentUser();
$pageTitle = 'Book Event - CBO Event Manager';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $venue = trim($_POST['venue'] ?? '');
    $manager = trim($_POST['manager'] ?? '');

    if (empty($title) || empty($startDate) || empty($endDate) || empty($venue) || empty($manager)) {
        $error = 'All fields are required.';
    } elseif (strtotime($endDate) < strtotime($startDate)) {
        $error = 'End date must be after start date.';
    } elseif (in_array(date('m', strtotime($startDate)), ['06','07']) ||
              in_array(date('m', strtotime($endDate)), ['06','07'])) {
        $error = 'No events allowed during June-July (Year Break).';
    } else {
        $conflicts = checkVenueConflict($pdo, $venue, $startDate, $endDate);
        if (!empty($conflicts)) {
            $conflictNames = implode(', ', array_map(fn($c) => $c['title'], $conflicts));
            $error = "❌ Conflict detected! Another event is already booked: {$conflictNames}";
        } else {
            if (isset($_FILES['proposal']) && $_FILES['proposal']['error'] === UPLOAD_ERR_OK) {
                $eventFolder = createEventFolder($user['unique_id'], $title);
                $targetDir = $eventFolder . 'proposal/';
                $fileName = time() . '_' . basename($_FILES['proposal']['name']);
                $targetFile = $targetDir . $fileName;

                $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                $fileType = mime_content_type($_FILES['proposal']['tmp_name']);

                if (in_array($fileType, $allowedTypes)) {
                    if (move_uploaded_file($_FILES['proposal']['tmp_name'], $targetFile)) {
                        $stmt = $pdo->prepare("INSERT INTO events (user_id, academic_year_id, title, start_date, end_date, venue, manager, proposal_path, event_folder, status) VALUES (:user_id, 1, :title, :start_date, :end_date, :venue, :manager, :proposal_path, :event_folder, 'pending')");
                        $stmt->execute([
                            'user_id' => $user['unique_id'],
                            'title' => $title,
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'venue' => $venue,
                            'manager' => $manager,
                            'proposal_path' => $targetFile,
                            'event_folder' => $eventFolder,
                        ]);

                        header('Location: my-events.php?success=1');
                        exit;
                    } else {
                        $error = 'Failed to upload proposal file.';
                    }
                } else {
                    $error = 'Only PDF and Word documents are allowed for proposals.';
                }
            } else {
                $error = 'Please upload your proposal document.';
            }
        }
    }
}
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-10 overflow-auto">
    <h2 class="text-3xl font-bold mb-8">Book New Event</h2>

    <?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-2xl mb-6">
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-2xl mb-6">
        <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl shadow p-10 max-w-2xl">
        <div class="grid grid-cols-1 gap-6">
            <div>
                <label class="block text-sm font-medium mb-2">Event Title</label>
                <input type="text" name="title" required
                       class="w-full p-4 border border-gray-300 rounded-2xl focus:outline-none focus:border-blue-500"
                       value="<?php echo htmlspecialchars($title ?? ''); ?>">
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2">Start Date</label>
                    <input type="date" name="start_date" required
                           class="w-full p-4 border border-gray-300 rounded-2xl"
                           value="<?php echo htmlspecialchars($startDate ?? ''); ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">End Date</label>
                    <input type="date" name="end_date" required
                           class="w-full p-4 border border-gray-300 rounded-2xl"
                           value="<?php echo htmlspecialchars($endDate ?? ''); ?>">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Venue</label>
                <input type="text" name="venue" required placeholder="e.g. Gymnasium, Auditorium"
                       class="w-full p-4 border border-gray-300 rounded-2xl"
                       value="<?php echo htmlspecialchars($venue ?? ''); ?>">
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Event Manager / Host</label>
                <input type="text" name="manager" required
                       class="w-full p-4 border border-gray-300 rounded-2xl"
                       value="<?php echo htmlspecialchars($manager ?? ''); ?>">
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Proposal Document</label>
                <input type="file" name="proposal" accept=".pdf,.doc,.docx" required
                       class="w-full p-4 border border-gray-300 rounded-2xl">
                <p class="text-xs text-gray-500 mt-1">PDF, DOC, DOCX only</p>
            </div>

            <button type="submit" name="book_event"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-5 rounded-2xl text-lg transition">
                Submit Event for Approval
            </button>
        </div>
    </form>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>
