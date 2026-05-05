<?php
// owner/staff_availability.php - Set Staff Schedules
session_start();
include '../config/database.php';
include '../includes/functions.php';

$page_title = 'Staff Availability';
$system = new SalonSystem();
$conn = $system->getConnection();
$success = '';
$error = '';

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$staff = $system->getAllStaff();
$timeOptions = [];
for($h = 8; $h <= 20; $h++){
    $value = sprintf('%02d', $h) . ':00:00';
    $timeOptions[] = [
        'value' => $value,
        'label' => date('g:i A', strtotime($value))
    ];
}

// Get availability for each staff
$availability = [];
foreach($staff as $s){
    $stmt = $conn->prepare("SELECT * FROM staff_availability WHERE staffID = :staff");
    $stmt->execute([':staff' => $s['staffID']]);
    $avail = $stmt->fetchAll();
    foreach($avail as $a){
        $availability[$s['staffID']][$a['day_of_week']] = $a;
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_availability'])){
    $staffID = $_POST['staff_id'];
    
    // Clear existing
    $stmt = $conn->prepare("DELETE FROM staff_availability WHERE staffID = :staff");
    $stmt->execute([':staff' => $staffID]);
    
    // Insert new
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
    $success = "Availability updated for staff member!";
}

include 'header.php';
include 'sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Staff Availability Schedules</h1>
        <p>Set working hours for each staff member</p>
    </div>
    
    <?php if($error): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if($success): ?>
        <div class="success-msg"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="availability-grid">
        <?php foreach($staff as $s): 
            $staffSchedule = $availability[$s['staffID']] ?? [];
            $workingDays = count($staffSchedule);
            $initials = strtoupper(substr($s['firstName'] ?? $s['fullname'], 0, 1) . substr($s['lastName'] ?? '', 0, 1));
        ?>
        <form method="POST" class="availability-card">
            <input type="hidden" name="staff_id" value="<?php echo $s['staffID']; ?>">

            <div class="availability-card-head">
                <div class="profile-hero" style="margin-bottom: 0;">
                    <div class="profile-avatar"><?php echo htmlspecialchars($initials ?: 'S'); ?></div>
                    <div class="profile-meta">
                        <h2><?php echo htmlspecialchars($s['fullname']); ?></h2>
                        <p><?php echo htmlspecialchars($s['role']); ?> - <?php echo htmlspecialchars($s['specialization'] ?: 'General'); ?></p>
                    </div>
                </div>
                <span class="badge"><i class="fas fa-calendar-week"></i> <?php echo $workingDays; ?>/7 days</span>
            </div>

            <div class="availability-days">
                <?php foreach($days as $day): 
                    $dayAvailability = $staffSchedule[$day] ?? null;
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
                <button type="submit" name="update_availability" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Schedule
                </button>
            </div>
        </form>
        <?php endforeach; ?>
    </div>
</main>

<style>
.availability-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
    gap: 18px;
}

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
    gap: 14px;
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
    .availability-grid {
        grid-template-columns: 1fr;
    }

    .availability-card-head,
    .availability-day {
        grid-template-columns: 1fr;
        align-items: flex-start;
    }

    .availability-card-head {
        display: grid;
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
