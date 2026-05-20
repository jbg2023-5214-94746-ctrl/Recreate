<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/wifi_check.php';

checkSchoolWifi();
requireLogin();

$user = getCurrentUser();
$pageTitle = 'Full Calendar - CBO Event Manager';
?>
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/sidebar.php'; ?>

<main class="ml-72 p-8 overflow-auto">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-3xl font-bold">Academic Year Calendar</h2>
        <a href="dashboard.php" class="text-blue-600 hover:underline">← Back to Dashboard</a>
    </div>

    <?php
    $type = 'full';
    include __DIR__ . '/components/calendar.php';
    ?>
</main>

<div id="eventModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-3xl max-w-lg w-full mx-4 shadow-2xl">
        <div class="p-8">
            <h3 class="text-2xl font-bold mb-1" id="modalTitle"></h3>
            <p class="text-gray-600 mb-6" id="modalCBO"></p>

            <div class="space-y-4 text-sm">
                <div><strong>Date:</strong> <span id="modalDate"></span></div>
                <div><strong>Venue:</strong> <span id="modalVenue"></span></div>
                <div><strong>Manager:</strong> <span id="modalManager"></span></div>
                <div><strong>Status:</strong> <span id="modalStatus" class="capitalize"></span></div>
            </div>
        </div>

        <div class="border-t p-4 flex justify-end">
            <button onclick="closeModal()"
                    class="px-6 py-3 bg-gray-200 hover:bg-gray-300 rounded-2xl">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function showEventModal(event) {
    const props = event.extendedProps;

    document.getElementById('modalTitle').textContent = event.title;
    document.getElementById('modalCBO').textContent = "Organized by: " + (props.cbo_name || 'N/A');
    document.getElementById('modalDate').textContent = props.date_range || event.start.toLocaleDateString();
    document.getElementById('modalVenue').textContent = props.venue || 'N/A';
    document.getElementById('modalManager').textContent = props.manager || 'N/A';
    document.getElementById('modalStatus').textContent = (props.status || 'pending').replace('_', ' ');

    document.getElementById('eventModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('eventModal').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/components/footer.php'; ?>
