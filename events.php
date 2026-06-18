<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>'DB failed: '.$e->getMessage()]); exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS cafe_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT '',
    highlights TEXT DEFAULT '',
    event_date DATE NOT NULL,
    event_time VARCHAR(60) DEFAULT '',
    event_type VARCHAR(30) DEFAULT 'special',
    emoji VARCHAR(10) DEFAULT '🎉',
    capacity INT DEFAULT 20,
    registered INT DEFAULT 0,
    price DECIMAL(10,2) DEFAULT 0.00,
    prizes TEXT DEFAULT '',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS event_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    reg_name VARCHAR(100) NOT NULL,
    reg_email VARCHAR(150) NOT NULL,
    guests INT DEFAULT 1,
    ref VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$count = (int)$pdo->query("SELECT COUNT(*) FROM cafe_events")->fetchColumn();
if ($count === 0) {
    $now = new DateTime();
    $events = [
        [
            'Sunday Board Game Championship',
            'The biggest board game tournament at Paw & Brew Point! Compete across Chess, Uno, Jenga, Scrabble and Cluedo in back-to-back rounds. Points accumulate across rounds — the top 3 scorers win incredible prizes. Bring your game face and your dog!',
            'Chess · Uno · Jenga · Scrabble · Cluedo|Round-robin + Finals format|Certified referee|Trophy + medals|Dog-friendly seating',
            (clone $now)->modify('+3 days')->format('Y-m-d'),
            '10:00 AM – 3:00 PM','tournament','🏆',30,8,0,
            '🥇 1st: ₹2,000 café voucher + Trophy|🥈 2nd: ₹1,000 café voucher + Medal|🥉 3rd: ₹500 café voucher + Medal'
        ],
        [
            'Adoption Drive — Find Your Fur-ever Friend',
            'Meet our rescue dogs in person! Our adoption team will walk you through each dog\'s personality, medical history and care needs. The process is simple, transparent and comes with full vet certification, vaccination records and a 30-day support helpline.',
            'Meet all 6 rescue dogs|Vet certificates provided|Adoption paperwork on-site|30-day post-adoption support|Free starter pet kit',
            (clone $now)->modify('+7 days')->format('Y-m-d'),
            '11:00 AM – 5:00 PM','adoption','🐾',50,4,0,
            ''
        ],
        [
            'Latte Art Masterclass',
            'Learn to pour stunning latte art from our award-winning head barista! You\'ll learn the basics of milk texturing, pour technique and how to create rosettes, tulips and hearts. Each participant gets to take home a printed certificate and two practice coffees.',
            'Hands-on pour practice|Milk texturing masterclass|Take-home certificate|2 coffees included|Small batch, personal attention',
            (clone $now)->modify('+10 days')->format('Y-m-d'),
            '3:00 PM – 5:00 PM','workshop','☕',15,3,499,
            ''
        ],
        [
            'Dog Birthday Bash — Monthly Celebration',
            'Every month we celebrate all our pups born that month with a dog birthday party! Pupcakes for all attending dogs, a dog-friendly spread, party hats and a photobooth corner. Bring your dog\'s birthday outfit and celebrate with the whole pack!',
            'Pupcakes for all dogs|Custom birthday photobooth|Dog-safe party spread|Birthday song & celebration|Instagram-worthy moments',
            (clone $now)->modify('+14 days')->format('Y-m-d'),
            '12:00 PM – 3:00 PM','special','🎂',40,6,0,
            ''
        ],
        [
            'Fundraiser Brunch — Save Bruno',
            'Join us for a special weekend brunch where 50% of all food and beverage revenue goes directly to Bruno\'s medical fund. Bruno needs a corrective surgery and your brunch can make it happen. Special menu, live acoustic music and Bruno will be right there with you!',
            'Special fundraiser menu|50% proceeds to Bruno|Live acoustic music|Bruno present at the event|80G tax receipt provided',
            (clone $now)->modify('+18 days')->format('Y-m-d'),
            '9:00 AM – 1:00 PM','fundraiser','❤️',60,12,0,
            ''
        ],
        [
            'Board Game Marathon — 6 Hours of Fun',
            'Six hours of non-stop gaming madness! All 12 games open simultaneously across themed zones. Free snacks every hour, a running leaderboard on the big screen, and hourly mini-prizes. Teams of 2–4 welcome. Register early — this one fills up fast every time!',
            'All 12 games open|Hourly snack breaks|Live leaderboard screen|Team & solo formats|Medals for top finishers',
            (clone $now)->modify('+21 days')->format('Y-m-d'),
            '12:00 PM – 6:00 PM','game','🎲',25,5,199,
            '⭐ MVP: Free month of game sessions|🎖️ Runner-up: Weekend brunch for 2|🏅 3rd: ₹300 café voucher'
        ],
        [
            'Volunteer Orientation Day',
            'Passionate about dogs and rescue? Join our volunteer family! This orientation covers rescue operations, shelter care, socialisation techniques and how to help with adoption drives. No experience needed — just a big heart and love for dogs.',
            'Rescue operation overview|Dog care & socialisation|Weekend rescue rides|Adoption drive volunteering|Certificate of volunteering',
            (clone $now)->modify('+25 days')->format('Y-m-d'),
            '10:00 AM – 12:00 PM','adoption','🤝',20,2,0,
            ''
        ],
        [
            'Sunday Board Game Championship',
            'Our weekly championship is back! This week\'s featured games are Codenames, Werewolf and Sequence. New players welcome — our Game Masters will guide first-timers through the rules. Points count toward the monthly leaderboard.',
            'Codenames · Werewolf · Sequence|Game Masters on duty|Monthly leaderboard points|Beginner-friendly rounds|Dog-friendly all zones',
            (clone $now)->modify('+31 days')->format('Y-m-d'),
            '10:00 AM – 2:00 PM','tournament','🏆',30,0,0,
            '🥇 1st: ₹1,500 café voucher|🥈 2nd: ₹750 café voucher|🥉 3rd: Free game session'
        ],
    ];
    $stmt = $pdo->prepare("INSERT INTO cafe_events (title,description,highlights,event_date,event_time,event_type,emoji,capacity,registered,price,prizes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($events as $e) $stmt->execute($e);
}

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? 'list';

$token   = trim($input['token']    ?? '');
$uid     = intval($input['userId'] ?? 0);
$user_id = null;
if ($token) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){}
}
if (!$user_id && $uid>0) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); if($r=$s->fetch()) $user_id=$r['id']; } catch(Exception $e){}
}

if ($action === 'list') {
    $rows = $pdo->query("SELECT * FROM cafe_events WHERE event_date >= CURDATE() AND is_active=1 ORDER BY event_date ASC LIMIT 20")->fetchAll();
    echo json_encode(['success'=>true,'events'=>$rows]);
    exit;
}

if ($action === 'register') {
    $event_id = intval($input['eventId'] ?? 0);
    $name     = trim($input['regName']   ?? '');
    $remail   = trim($input['regEmail']  ?? '');
    $guests   = max(1,intval($input['guests'] ?? 1));

    if (!$event_id || !$name || !$remail) {
        echo json_encode(['success'=>false,'message'=>'Event, name and email required']); exit;
    }
    $evRow = $pdo->prepare("SELECT * FROM cafe_events WHERE id=?");
    $evRow->execute([$event_id]);
    $ev = $evRow->fetch();
    if (!$ev) { echo json_encode(['success'=>false,'message'=>'Event not found']); exit; }
    if ($ev['registered'] + $guests > $ev['capacity']) {
        echo json_encode(['success'=>false,'message'=>'Sorry, this event is full!']); exit;
    }
    $ref = 'EVT-'.rand(10000,99999);
    $pdo->prepare("INSERT INTO event_registrations (event_id,user_id,reg_name,reg_email,guests,ref) VALUES (?,?,?,?,?,?)")
        ->execute([$event_id,$user_id,$name,$remail,$guests,$ref]);
    $pdo->prepare("UPDATE cafe_events SET registered=registered+? WHERE id=?")->execute([$guests,$event_id]);

    echo json_encode([
        'success'    => true,
        'ref'        => $ref,
        'eventTitle' => $ev['title'],
        'eventDate'  => $ev['event_date'],
        'eventTime'  => $ev['event_time'],
    ]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);