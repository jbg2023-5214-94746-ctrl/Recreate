// js/calendar-script.js
// Alternative: fetch-based calendar that uses fetch-events.php API
// Used when calendar data should be loaded dynamically via AJAX

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById(calendarType + 'Calendar');

    const config = {
        initialView: calendarType === 'mini' ? 'dayGridMonth' : 'dayGridMonth',
        headerToolbar: calendarType === 'mini' ? {
            left: 'prev,next',
            center: 'title',
            right: ''
        } : {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },
        height: calendarType === 'mini' ? 'auto' : 'auto',
        events: 'fetch-events.php',
        eventDisplay: calendarType === 'mini' ? 'dot' : 'block',
        dayMaxEvents: calendarType === 'mini' ? 4 : true,
        eventClick: function(info) {
            if (typeof showEventModal === 'function') {
                showEventModal(info.event);
            } else {
                alert(info.event.title + "\n" +
                      "Venue: " + (info.event.extendedProps.venue || 'N/A'));
            }
        }
    };

    new FullCalendar.Calendar(calendarEl, config).render();
});
