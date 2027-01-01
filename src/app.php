<?php
/** Application layer: shared checks and the rules of the six modules. */
require_once __DIR__ . '/db.php';

const SLOTS = ['09:00', '11:00', '13:00', '15:00'];
const PLACES = ['Library' => 2, 'Classroom' => 1, 'Cafe table' => 3];   // capacity per slot
const GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
// What a user fills in to add a record to each table.
const FIELDS = [
    'reports' => ['category', 'location', 'description'], 'items' => ['kind', 'item', 'place', 'contact'],
    'events' => ['title', 'day'], 'donations' => ['title', 'day', 'venue'], 'classes' => ['weekday', 'start_time', 'subject'],
    'donors' => ['blood_group', 'phone'], 'offers' => ['subject', 'availability'],
    'requests' => ['offer_id', 'message'], 'bookings' => ['place', 'day', 'slot'], 'notifications' => [],
];
const STAFF_ADDS = ['events', 'donations'];

class Fail extends Exception {}
function need(bool $ok, string $message, int $code = 400): void { if (!$ok) throw new Fail($message, $code); }

function validDay(string $text): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $text);
    return $d && $d->format('Y-m-d') === $text && $text >= date('Y-m-d');
}

/** Check type and size of an uploaded photo, then store it. Returns the file name. */
function savePhoto(?array $file): ?string {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    need($file['error'] === UPLOAD_ERR_OK && filesize($file['tmp_name']) <= 2 * 1024 * 1024, 'Photo must be 2 MB or smaller');
    $types = ['image/png' => 'png', 'image/jpeg' => 'jpg'];
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    need(isset($types[$type]), 'Photo must be PNG or JPEG');
    $name = bin2hex(random_bytes(8)) . '.' . $types[$type];
    need(copy($file['tmp_name'], __DIR__ . '/../public/uploads/' . $name), 'Could not save photo', 500);
    return $name;
}

function notify(PDO $db, int $userId, string $message): void {
    q($db, 'INSERT INTO notifications(user_id,message) VALUES(?,?)', [$userId, $message]);
}

/** Entry point. Returns [HTTP status, data]. */
function handle(PDO $db, string $method, string $route, array $in, array &$user, ?array $file = null): array {
    try {
        $in = array_map(fn($v) => is_scalar($v) ? trim((string)$v) : '', $in);
        if ($method === 'POST' && $route === 'register') return register($db, $in);
        if ($method === 'POST' && $route === 'login') return login($db, $in, $user);
        need(!empty($user), 'Please log in', 401);
        if ($route === 'me') return [200, $user];
        if ($route === 'logout') { need($method === 'POST', 'Method not allowed', 405); $user = []; return [200, ['ok' => true]]; }
        if ($method === 'GET' && $route === 'slots') return [200, freeSlots($db, $in['day'] ?? date('Y-m-d'))];
        [$table, $action] = array_pad(explode('/', $route, 2), 2, null);
        need(isset(FIELDS[$table]), 'Not found', 404);
        if ($method === 'GET' && !$action) return [200, listRows($db, $table, $in['q'] ?? '', $user)];
        need($method === 'POST', 'Method not allowed', 405);
        if ($action) return act($db, $table, $action, $in, $user);
        return add($db, $table, $in, $user, $file);
    } catch (Fail $e) {
        return [$e->getCode(), ['error' => $e->getMessage()]];
    }
}

function register(PDO $db, array $in): array {
    $name = $in['name'] ?? ''; $password = $in['password'] ?? '';
    need($name !== '' && mb_strlen($name) <= 40 && strlen($password) >= 6, 'Name (up to 40) and a password of 6+ characters are required');
    need(!q($db, 'SELECT 1 FROM users WHERE name=?', [$name])->fetch(), 'Name already taken', 409);
    q($db, "INSERT INTO users(name,password,role) VALUES(?,?,'student')", [$name, password_hash($password, PASSWORD_DEFAULT)]);
    return [201, ['ok' => true]];
}

function login(PDO $db, array $in, array &$user): array {
    $row = q($db, 'SELECT * FROM users WHERE name=?', [$in['name'] ?? ''])->fetch();
    need($row && password_verify($in['password'] ?? '', $row['password']), 'Wrong name or password', 401);
    $user = ['id' => (int)$row['id'], 'name' => $row['name'], 'role' => $row['role']];
    return [200, $user];
}

/** Places still free in every slot of one day. */
function freeSlots(PDO $db, string $day): array {
    need(validDay($day), 'Choose today or a later date');
    $free = [];
    foreach (PLACES as $place => $capacity) foreach (SLOTS as $slot) {
        $used = q($db, 'SELECT COUNT(*) FROM bookings WHERE place=? AND day=? AND slot=?', [$place, $day, $slot])->fetchColumn();
        $free[] = ['place' => $place, 'day' => $day, 'slot' => $slot, 'free' => $capacity - (int)$used];
    }
    return $free;
}

/** List records the user may see, optionally filtered by a keyword. */
function listRows(PDO $db, string $table, string $word, array $user): array {
    $staff = $user['role'] === 'staff';
    $sql = "SELECT t.*, u.name AS owner FROM $table t JOIN users u ON u.id=t.user_id";
    $args = [];
    if ($table === 'requests') $sql = "SELECT t.*, u.name AS owner, o.subject, tu.name AS tutor FROM requests t JOIN users u ON u.id=t.user_id JOIN offers o ON o.id=t.offer_id JOIN users tu ON tu.id=o.user_id";
    if (in_array($table, ['classes', 'notifications']) || (!$staff && in_array($table, ['reports', 'bookings']))) { $sql .= ' WHERE t.user_id=?'; $args = [$user['id']]; }
    elseif (!$staff && $table === 'donations') $sql .= " WHERE t.status='approved'";
    elseif (!$staff && $table === 'requests') { $sql .= ' WHERE t.user_id=? OR o.user_id=?'; $args = [$user['id'], $user['id']]; }
    $rows = q($db, "$sql ORDER BY t.id DESC", $args)->fetchAll();
    return array_values(array_filter($rows, fn($r) => $word === '' || stripos(implode(' ', $r), $word) !== false));
}

/** Validate and save a new record. */
function add(PDO $db, string $table, array $in, array $user, ?array $file): array {
    need(FIELDS[$table] !== [], 'Not allowed', 403);
    need(!in_array($table, STAFF_ADDS) || $user['role'] === 'staff', 'Only staff can do this', 403);
    $row = [];
    foreach (FIELDS[$table] as $f) {
        $row[$f] = $in[$f] ?? '';
        need($row[$f] !== '', 'Please fill in every field');
        need(mb_strlen($row[$f]) <= ($f === 'description' ? 500 : ($f === 'message' ? 300 : 100)), "$f is too long");
    }
    if (isset($row['day'])) need(validDay($row['day']), 'Choose today or a later date');
    if ($table === 'items') need(in_array($row['kind'], ['lost', 'found']), 'Choose lost or found');
    if ($table === 'classes') {
        need(in_array($row['weekday'], DAYS) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $row['start_time']) === 1, 'Choose a valid day and time');
        need(!q($db, 'SELECT 1 FROM classes WHERE user_id=? AND weekday=? AND start_time=?', [$user['id'], $row['weekday'], $row['start_time']])->fetch(), 'You already have a class then', 409);
    }
    if ($table === 'donors') {
        need(in_array($row['blood_group'], GROUPS) && preg_match('/^\+?[\d\- ]{7,20}$/', $row['phone']) === 1, 'Enter a valid blood group and phone');
        need(!q($db, 'SELECT 1 FROM donors WHERE user_id=?', [$user['id']])->fetch(), 'You are already registered', 409);
    }
    if ($table === 'requests') {
        $offer = q($db, 'SELECT user_id FROM offers WHERE id=?', [$row['offer_id']])->fetch();
        need($offer && (int)$offer['user_id'] !== $user['id'], 'Choose another student’s tutoring offer');
    }
    if (in_array($table, ['reports', 'items'])) $row['photo'] = savePhoto($file);
    if ($table === 'reports') $row['ref'] = 'CF-' . strtoupper(bin2hex(random_bytes(4)));
    $row['user_id'] = $user['id'];
    if ($table !== 'bookings') $id = insert($db, $table, $row);
    else {
        need(isset(PLACES[$row['place']]) && in_array($row['slot'], SLOTS), 'Unknown place or time');
        // The lock stops two people taking the last place at the same moment.
        q($db, "SELECT GET_LOCK('booking', 5)");
        try {
            $same = q($db, 'SELECT user_id FROM bookings WHERE place=? AND day=? AND slot=?', [$row['place'], $row['day'], $row['slot']])->fetchAll(PDO::FETCH_COLUMN);
            need(count($same) < PLACES[$row['place']] && !in_array($user['id'], $same), 'Slot not available', 409);
            $id = insert($db, $table, $row);
        } finally { q($db, "SELECT RELEASE_LOCK('booking')"); }
    }
    return [201, ['id' => $id, 'ref' => $row['ref'] ?? null]];
}

function insert(PDO $db, string $table, array $row): int {
    q($db, "INSERT INTO $table(" . implode(',', array_keys($row)) . ') VALUES(' . implode(',', array_fill(0, count($row), '?')) . ')', array_values($row));
    return (int)$db->lastInsertId();
}

/** Change one record, if this user is allowed to. */
function act(PDO $db, string $table, string $action, array $in, array $user): array {
    $row = q($db, "SELECT * FROM $table WHERE id=?", [$in['id'] ?? 0])->fetch();
    need((bool)$row, 'Not found', 404);
    $staff = $user['role'] === 'staff';
    $value = $in['value'] ?? '';
    switch ("$table/$action") {
        case 'reports/status':
            need($staff, 'Only staff can do this', 403);
            need(in_array($value, ['open', 'in progress', 'fixed']), 'Unknown status');
            notify($db, (int)$row['user_id'], "Report {$row['ref']} is now $value"); break;
        case 'items/returned':
            need($staff, 'Only staff can do this', 403); $value = 'returned'; break;
        case 'donations/approve':
            need($staff, 'Only staff can do this', 403); $value = 'approved'; break;
        case 'requests/decide':
            need($staff, 'Only staff can do this', 403);
            need($row['status'] === 'pending', 'Already decided', 409);
            need(in_array($value, ['accepted', 'declined']), 'Unknown decision');
            notify($db, (int)$row['user_id'], "Your tutoring request was $value"); break;
        case 'bookings/cancel': case 'classes/remove':
            need((int)$row['user_id'] === $user['id'], 'Not yours', 403);
            q($db, "DELETE FROM $table WHERE id=?", [$row['id']]); return [200, ['ok' => true]];
        default:
            need(false, 'Not found', 404);
    }
    q($db, "UPDATE $table SET status=? WHERE id=?", [$value, $row['id']]);
    return [200, ['ok' => true]];
}
