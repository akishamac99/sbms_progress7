<?php
// staff/availability.php - Set Personal Availability
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'My Availability';
$system = new SalonSystem();
$conn = $system->getConnection();
$staffID = $_SESSION['user_id'];

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$timeOptions = [];
for($h = 8; $h <= 20; $h++){
    $value = sprintf('%02d', $h) . ':00:00';
    $timeOptions[] = ['value' => $value, 'label' => date('g:i A', strtotime($value))];
}

$error = '';
$success = '';

$availability = [];
$stmt = $conn->prepare("SELECT * FROM staff_availability WHERE staffID = :staff");
$stmt->execute([':staff' => $staffID]);
$availData = $stmt->fetchAll();
foreach($availData as $avail){
    $availability[$avail['day_of_week']] = $avail;
}

$stmt = $conn->prepare("SELECT * FROM staff_unavailability WHERE staffID = :staff ORDER BY unavailable_date ASC");
$stmt->execute([':staff' => $staffID]);
$unavailability = $stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if(isset($_POST['update_availability'])){
        $stmt = $conn->prepare("DELETE FROM staff_availability WHERE staffID = :staff");
        $stmt->execute([':staff' => $staffID]);

        foreach($days as $day){
            $start = $_POST['start_' . $day] ?? null;
            $end = $_POST['end_' . $day] ?? null;
            if($start && $end){
                $stmt = $conn->prepare("
                    INSERT INTO staff_availability (staffID, day_of_week, start_time, end_time, is_available)
                    VALUES (:staff, :day, :start, :end, 1)
                ");
                $stmt->execute([
                    ':staff' => $staffID,
                    ':day' => $day,
                    ':start' => $start,
                    ':end' => $end
                ]);
            }
        }
        $success = "Availability schedule updated successfully!";

        $availability = [];
        $stmt = $conn->prepare("SELECT * FROM staff_availability WHERE staffID = :staff");
        $stmt->execute([':staff' => $staffID]);
        $availData = $stmt->fetchAll();
        foreach($availData as $avail){
            $availability[$avail['day_of_week']] = $avail;
        }
    }

    if(isset($_POST['add_unavailable'])){
        $date = $_POST['unavailable_date'];
        $reason = $_POST['reason'];

        $stmt = $conn->prepare("SELECT * FROM staff_unavailability WHERE staffID = :staff AND unavailable_date = :date");
        $stmt->execute([':staff' => $staffID, ':date' => $date]);
        if($stmt->fetch()){
            $error = "This date is already marked as unavailable.";
        } else {
            $stmt = $conn->prepare("INSERT INTO staff_unavailability (staffID, unavailable_date, reason) VALUES (:staff, :date, :reason)");
            $stmt->execute([':staff' => $staffID, ':date' => $date, ':reason' => $reason]);
            $success = "Time-off request added successfully!";

            $stmt = $conn->prepare("SELECT * FROM staff_unavailability WHERE staffID = :staff ORDER BY unavailable_date ASC");
            $stmt->execute([':staff' => $staffID]);
            $unavailability = $stmt->fetchAll();
        }
    }

    if(isset($_GET['remove_unavail'])){
        $date = $_GET['remove_unavail'];
        $stmt = $conn->prepare("DELETE FROM staff_unavailability WHERE staffID = :staff AND unavailable_date = :date");
        $stmt->execute([':staff' => $staffID, ':date' => $date]);
        $success = "Time-off removed successfully!";

        $stmt = $conn->prepare("SELECT * FROM staff_unavailability WHERE staffID = :staff ORDER BY unavailable_date ASC");
        $stmt->execute([':staff' => $staffID]);
        $unavailability = $stmt->fetchAll();
    }
}

$workingDays = count($availability);

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content owner-stack">
    <div class="owner-hero-card">
        <div>
            <span class="badge"><i class="fas fa-calendar-week"></i> Staff Schedule</span>
            <h2>My Availability</h2>
            <p>Set your weekly working hours and mark dates when you are unavailable.</p>
        </div>
        <span class="badge"><i class="fas fa-clock"></i> <?php echo $workingDays; ?>/7 working days</span>
    </div>

    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="owner-content-grid">
        <form method="POST" class="availability-card">
            <div class="availability-card-head">
                <div>
                    <h3>Weekly Schedule</h3>
                    <p>Turn days on or off, then choose the working time range.</p>
                </div>
                <button type="submit" name="update_availability" class="btn btn-primary"><i class="fas fa-save"></i> Save Schedule</button>
            </div>

            <div class="availability-days">
                <?php foreach($days as $day):
                    $dayAvailability = $availability[$day] ?? null;
                    $isWorking = !empty($dayAvailability);
                    $shortDay = substr($day, 0, 3);
                ?>
                <div class="availability-day <?php echo $isWorking ? 'is-working' : 'is-off'; ?>">
                    <label class="availability-toggle">
                        <input type="checkbox" <?php echo $isWorking ? 'checked' : ''; ?> onchange="toggleAvailabilityDay(this)">
                        <span><?php echo $shortDay; ?></span>
                    </label>
                    <div class="availability-times">
                        <select name="start_<?php echo $day; ?>" class="form-control availability-time" <?php echo !$isWorking ? 'disabled' : ''; ?>>
                            <option value="">Off</option>
                            <?php foreach($timeOptions as $time): ?>
                            <option value="<?php echo $time['value']; ?>" <?php echo ($isWorking && $dayAvailability['start_time'] == $time['value']) ? 'selected' : ''; ?>>
                                <?php echo $time['label']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="availability-dash">to</span>
                        <select name="end_<?php echo $day; ?>" class="form-control availability-time" <?php echo !$isWorking ? 'disabled' : ''; ?>>
                            <option value="">Off</option>
                            <?php foreach($timeOptions as $time): ?>
                            <option value="<?php echo $time['value']; ?>" <?php echo ($isWorking && $dayAvailability['end_time'] == $time['value']) ? 'selected' : ''; ?>>
                                <?php echo $time['label']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="availability-actions">
                <span class="muted-text">Unchecked days are saved as off days.</span>
                <button type="submit" name="update_availability" class="btn btn-primary"><i class="fas fa-save"></i> Save Schedule</button>
            </div>
        </form>

        <aside class="owner-stack">
            <div class="card picker-card">
                <div class="card-header">Add Time-Off</div>
                <div class="card-body">
                    <form method="POST" class="form-grid">
                        <div class="form-group full">
                            <label>Date</label>
                            <input type="date" name="unavailable_date" class="form-control beauty-date" min="<?php echo date('Y-m-d'); ?>" data-placeholder="Select time-off date" required>
                        </div>
                        <div class="form-group full">
                            <label>Reason</label>
                            <input type="text" name="reason" class="form-control" placeholder="Vacation, sick leave, personal errand">
                        </div>
                        <div class="form-group full">
                            <button type="submit" name="add_unavailable" class="btn btn-primary w-full"><i class="fas fa-plus"></i> Add Time-Off</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span>Unavailable Dates</span>
                    <span class="badge"><?php echo count($unavailability); ?> dates</span>
                </div>
                <div class="card-body">
                    <?php if(count($unavailability) > 0): ?>
                    <div class="owner-list">
                        <?php foreach($unavailability as $unavail): ?>
                        <div class="owner-list-item">
                            <div class="owner-list-main">
                                <strong><?php echo date('M d, Y', strtotime($unavail['unavailable_date'])); ?></strong>
                                <span><?php echo htmlspecialchars($unavail['reason'] ?? 'No reason provided'); ?></span>
                            </div>
                            <a href="?remove_unavail=<?php echo $unavail['unavailable_date']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this time-off?')">Remove</a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="owner-empty">No time-off requests yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</main>

<style>
.availability-card {
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid rgba(139, 58, 82, 0.13);
    border-radius: 12px;
    box-shadow: 0 18px 45px rgba(30, 16, 20, 0.08);
    overflow: hidden;
}

.availability-card-head {
    padding: 18px;
    background: #fdf6f8;
    border-bottom: 1px solid rgba(139, 58, 82, 0.13);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.availability-card-head h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    color: var(--brown-dark);
}

.availability-card-head p {
    margin-top: 4px;
    color: var(--brown-medium);
    font-size: 12px;
}

.availability-days {
    display: grid;
    gap: 10px;
    padding: 16px;
}

.availability-day {
    display: grid;
    grid-template-columns: 82px 1fr;
    gap: 12px;
    align-items: center;
    padding: 10px;
    border: 1px solid rgba(139, 58, 82, 0.1);
    border-radius: 10px;
    background: #fff;
}

.availability-day.is-off {
    background: #fbf7f8;
}

.availability-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    color: var(--brown-dark);
    cursor: pointer;
}

.availability-toggle input {
    width: 16px;
    height: 16px;
    accent-color: var(--primary);
}

.availability-toggle span {
    min-width: 36px;
}

.availability-times {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    gap: 8px;
    align-items: center;
}

.availability-time {
    min-width: 0;
}

.availability-time:disabled {
    background: #f5edef;
    color: var(--brown-light);
}

.availability-dash {
    color: var(--brown-light);
    font-size: 12px;
}

.availability-actions {
    padding: 14px 16px;
    border-top: 1px solid rgba(139, 58, 82, 0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

@media (max-width: 700px) {
    .availability-day {
        grid-template-columns: 1fr;
        align-items: flex-start;
    }

    .availability-times {
        width: 100%;
    }
}
</style>

<script>
function toggleAvailabilityDay(toggle) {
    const row = toggle.closest('.availability-day');
    const selects = row.querySelectorAll('select');

    row.classList.toggle('is-working', toggle.checked);
    row.classList.toggle('is-off', !toggle.checked);

    selects.forEach((select, index) => {
        select.disabled = !toggle.checked;

        if (!toggle.checked) {
            select.value = '';
        } else if (!select.value) {
            select.value = index === 0 ? '09:00:00' : '17:00:00';
        }
    });
}
</script>

<?php include 'footer.php'; ?>
