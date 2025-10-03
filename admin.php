<?php

session_start();

require_once 'connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_schedule') {
    if (isset($_POST['schedule_id'], $_POST['sport'], $_POST['date'], $_POST['time'])) {
        $scheduleId = (int)$_POST['schedule_id'];
        $sport = $conn->real_escape_string($_POST['sport']);
        $date = $conn->real_escape_string($_POST['date']);
        $time = $conn->real_escape_string($_POST['time']);

        $query = "UPDATE game_schedules SET game = ?, date = ?, time = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $sport, $date, $time, $scheduleId);

        if ($stmt->execute()) {
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_schedule') {
    if (isset($_POST['schedule_id'])) {
        $scheduleId = (int)$_POST['schedule_id'];

        $query = "DELETE FROM game_schedules WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $scheduleId);

        if ($stmt->execute()) {
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

function getParticipants($conn)
{
    $participants = [];

    $query = "SELECT 
                id, 
                full_name as name, 
                enrollment_number as enrollmentNo, 
                contact_number as contactNo,
                year_of_study as year, 
                gender, 
                branch, 
                game as sport 
              FROM sport_registrations 
              ORDER BY id DESC";

    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $participants[] = $row;
        }
    }

    return $participants;
}

function getSchedules($conn)
{
    $schedules = [];

    $query = "SELECT id, game as sport, date, time FROM game_schedules ORDER BY date ASC";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $schedules[] = $row;
        }
    } else {
        $schedules = [
            ['id' => 1, 'sport' => 'Cricket', 'date' => '2025-04-05', 'time' => '14:00'],
            ['id' => 2, 'sport' => 'Volleyball', 'date' => '2025-04-07', 'time' => '16:00'],
            ['id' => 3, 'sport' => 'Kabaddi', 'date' => '2025-04-10', 'time' => '15:30'],
            ['id' => 4, 'sport' => 'Chess', 'date' => '2025-04-12', 'time' => '09:00'],
            ['id' => 5, 'sport' => 'Badminton', 'date' => '2025-04-15', 'time' => '10:00']
        ];
    }

    return $schedules;
}

function getStats($conn)
{
    $stats = [
        'total_participants' => 0,
        'active_sports' => 0,
        'upcoming_events' => 0,
        'next_event' => 'None'
    ];

    $query = "SELECT COUNT(*) as count FROM sport_registrations";
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['total_participants'] = $row['count'];
    }

    $query = "SELECT COUNT(DISTINCT game) as count FROM sport_registrations";
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['active_sports'] = $row['count'];
    }

    $query = "SELECT COUNT(*) as count, MIN(date) as next_date, 
              (SELECT game FROM game_schedules WHERE date = MIN(gs.date) LIMIT 1) as next_game 
              FROM game_schedules gs 
              WHERE date >= CURDATE()";
    $result = $conn->query($query);
    if ($result && $row = $result->fetch_assoc()) {
        $stats['upcoming_events'] = $row['count'];
        if ($row['next_game']) {
            $stats['next_event'] = $row['next_game'] . ' Tournament';
        }
    }

    return $stats;
}

$participants = getParticipants($conn);
$schedules = getSchedules($conn);
$stats = getStats($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_schedule') {
    if (isset($_POST['sport'], $_POST['date'], $_POST['time'])) {
        $sport = $conn->real_escape_string($_POST['sport']);
        $date = $conn->real_escape_string($_POST['date']);
        $time = $conn->real_escape_string($_POST['time']);

        $query = "INSERT INTO game_schedules (game, date, time) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $sport, $date, $time);

        if ($stmt->execute()) {
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SportsPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="Project CSS/admin.css">
</head>

<body>
    <div class="container">

        <main class="main-content">
            <div class="header">
                <h1>Admin Dashboard</h1>
                <button class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> <a href="index.php"></a>Logout
                </button>
            </div>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Participants</div>
                            <div class="stat-value"><?php echo $stats['total_participants']; ?></div>
                        </div>
                        <div class="stat-icon icon-blue">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Active Sports</div>
                            <div class="stat-value"><?php echo $stats['active_sports']; ?></div>
                        </div>
                        <div class="stat-icon icon-green">
                            <i class="fas fa-running"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Upcoming Events</div>
                            <div class="stat-value"><?php echo $stats['upcoming_events']; ?></div>
                        </div>
                        <div class="stat-icon icon-orange">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
            </div>
            <section class="section">
                <div class="section-header">
                    <h2>Participants List</h2>
                </div>

                <div class="search-filter">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search participants..." id="participant-search">
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Enrollment No.</th>
                                <th>Contact No.</th>
                                <th>Year</th>
                                <th>Gender</th>
                                <th>Branch</th>
                                <th>Sport</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody id="participants-table">
                            <?php if (empty($participants)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center;">No participants found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($participants as $participant): ?>
                                    <tr>
                                        <td><?php echo $participant['id']; ?></td>
                                        <td><?php echo $participant['name']; ?></td>
                                        <td><?php echo $participant['enrollmentNo']; ?></td>
                                        <td><?php echo $participant['contactNo']; ?></td>
                                        <td><?php echo $participant['year']; ?></td>
                                        <td><?php echo $participant['gender']; ?></td>
                                        <td><?php echo $participant['branch']; ?></td>
                                        <td><?php echo $participant['sport']; ?></td>
                                        <td class="table-action">
                                            <a href="https://wa.me/91<?php echo $participant['contactNo']; ?>?text=Hello <?php echo urlencode($participant['name']); ?>, this is regarding your registration for <?php echo urlencode($participant['sport']); ?> at SportPro." target="_blank" title="Contact on WhatsApp">
                                                <i class="fab fa-whatsapp" style="color: #25D366; font-size: 1.2rem;"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>


            <section class="section">
                <div class="section-header">
                    <h2>Sports Schedules</h2>
                    <button class="btn" id="add-schedule-btn">
                        <i class="fas fa-plus"></i> Create Schedule
                    </button>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Sport</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="schedule-table">
                            <?php if (empty($schedules)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">No schedules found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr>
                                        <td><?php echo $schedule['sport']; ?></td>
                                        <td><?php echo $schedule['date']; ?></td>
                                        <td><?php echo $schedule['time']; ?></td>
                                        <td class="table-action">
                                            <button title="Edit" class="edit-schedule" data-id="<?php echo $schedule['id']; ?>"><i class="fas fa-edit"></i></button>
                                            <button title="Delete" class="delete-schedule" data-id="<?php echo $schedule['id']; ?>"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <div class="modal" id="schedule-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Schedule</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="schedule-form" method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>">
                    <input type="hidden" name="action" value="add_schedule">
                    <input type="hidden" name="schedule_id" value="">
                    <div class="form-group">
                        <label for="event-sport">Sport</label>
                        <select id="event-sport" name="sport" class="form-control" required>
                            <option value="">Select Sport</option>
                            <option value="Cricket">Cricket</option>
                            <option value="Kabaddi">Kabaddi</option>
                            <option value="Chess">Chess</option>
                            <option value="Volleyball">Volleyball</option>
                            <option value="Carrom">Carrom</option>
                            <option value="Badminton">Badminton</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="event-date">Date</label>
                                <input type="date" id="event-date" name="date" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="event-time">Time</label>
                                <input type="time" id="event-time" name="time" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" id="cancel-schedule">Cancel</button>
                <button class="btn" id="save-schedule">Create Schedule</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const eventDateInput = document.getElementById('event-date');
            if (eventDateInput) {
                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                const todayFormatted = `${yyyy}-${mm}-${dd}`;

                eventDateInput.setAttribute('min', todayFormatted);
            }

            const participantsTable = document.getElementById('participants-table');
            const scheduleTable = document.getElementById('schedule-table');
            const scheduleModal = document.getElementById('schedule-modal');
            const addScheduleBtn = document.getElementById('add-schedule-btn');
            const cancelScheduleBtn = document.getElementById('cancel-schedule');
            const saveScheduleBtn = document.getElementById('save-schedule');
            const modalCloseButtons = document.querySelectorAll('.modal-close');
            const logoutBtn = document.querySelector('.logout-btn');
            const scheduleForm = document.getElementById('schedule-form');

            let editMode = false;
            let currentScheduleId = null;

            // Setup event listeners
            addScheduleBtn.addEventListener('click', () => {
                resetScheduleForm();
                editMode = false;
                document.querySelector('.modal-header h3').textContent = 'Create New Schedule';
                saveScheduleBtn.textContent = 'Create Schedule';
                scheduleModal.classList.add('show');
            });

            cancelScheduleBtn.addEventListener('click', () => {
                scheduleModal.classList.remove('show');
            });

            modalCloseButtons.forEach(button => {
                button.addEventListener('click', () => {
                    scheduleModal.classList.remove('show');
                });
            });

            document.getElementById('participant-search').addEventListener('input', handleParticipantSearch);

            saveScheduleBtn.addEventListener('click', () => {
                scheduleForm.submit();
            });

            logoutBtn.addEventListener('click', () => {
                window.location.href = 'logout.php';
            });

            // Fix: Add event listeners directly for edit and delete buttons
            document.querySelectorAll('.edit-schedule').forEach(button => {
                button.addEventListener('click', function() {
                    const scheduleId = this.getAttribute('data-id');
                    const row = this.closest('tr');
                    editSchedule(scheduleId, row);
                });
            });

            document.querySelectorAll('.delete-schedule').forEach(button => {
                button.addEventListener('click', function() {
                    const scheduleId = this.getAttribute('data-id');
                    if (confirm('Are you sure you want to delete this schedule?')) {
                        deleteSchedule(scheduleId);
                    }
                });
            });

            function resetScheduleForm() {
                scheduleForm.reset();
                scheduleForm.action = window.location.href;
                document.querySelector('input[name="action"]').value = 'add_schedule';
                document.querySelector('input[name="schedule_id"]').value = '';
                currentScheduleId = null;
            }

            function editSchedule(scheduleId, row) {
                editMode = true;
                currentScheduleId = scheduleId;

                const sport = row.cells[0].textContent;
                const date = row.cells[1].textContent;
                const time = row.cells[2].textContent;

                document.getElementById('event-sport').value = sport;
                document.getElementById('event-date').value = date;
                document.getElementById('event-time').value = time;

                document.querySelector('input[name="action"]').value = 'edit_schedule';
                document.querySelector('input[name="schedule_id"]').value = scheduleId;
                document.querySelector('.modal-header h3').textContent = 'Edit Schedule';
                saveScheduleBtn.textContent = 'Update Schedule';

                scheduleModal.classList.add('show');
            }

            function deleteSchedule(scheduleId) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_schedule';

                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'schedule_id';
                idInput.value = scheduleId;

                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }

            function handleParticipantSearch(e) {
                const searchTerm = e.target.value.toLowerCase();
                const rows = participantsTable.querySelectorAll('tr');

                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            }
        });
    </script>
</body>

</html>