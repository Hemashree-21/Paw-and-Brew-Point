<?php
error_reporting(0);
ini_set('display_errors', '0');
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { ob_end_clean(); exit; }

$rawInput = file_get_contents('php://input');
$input    = json_decode($rawInput, true);
if (!is_array($input)) $input = [];
$action = isset($_GET['action']) ? $_GET['action'] : (isset($input['action']) ? $input['action'] : 'list');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=pawbrew;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'DB failed: ' . $e->getMessage()]);
    exit;
}

// ── CREATE TABLE IF NOT EXISTS ────────────────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rescue_dogs (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        name           VARCHAR(100) NOT NULL,
        breed          VARCHAR(100) DEFAULT '',
        age            VARCHAR(50)  DEFAULT '',
        gender         VARCHAR(20)  DEFAULT 'Unknown',
        story          TEXT,
        status         VARCHAR(20)  DEFAULT 'available',
        sponsor_goal   DECIMAL(10,2) DEFAULT 5000.00,
        sponsor_raised DECIMAL(10,2) DEFAULT 0.00,
        photo_emoji    VARCHAR(20)  DEFAULT '',
        photo_url      VARCHAR(500) DEFAULT '',
        color_from     VARCHAR(30)  DEFAULT '#4e2e10',
        color_to       VARCHAR(30)  DEFAULT '#2e1600',
        vaccinated     TINYINT(1)   DEFAULT 0,
        neutered       TINYINT(1)   DEFAULT 0,
        good_with_dogs TINYINT(1)   DEFAULT 1,
        created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Exception $e) {}

// ── ADD ANY MISSING COLUMNS ───────────────────────────────────────────────────
$addCols = [
    "photo_url      VARCHAR(500) DEFAULT ''",
    "color_from     VARCHAR(30)  DEFAULT '#4e2e10'",
    "color_to       VARCHAR(30)  DEFAULT '#2e1600'",
    "vaccinated     TINYINT(1)   DEFAULT 0",
    "neutered       TINYINT(1)   DEFAULT 0",
    "good_with_dogs TINYINT(1)   DEFAULT 1",
    "photo_emoji    VARCHAR(20)  DEFAULT ''",
    "sponsor_goal   DECIMAL(10,2) DEFAULT 5000.00",
    "sponsor_raised DECIMAL(10,2) DEFAULT 0.00",
];
foreach ($addCols as $col) {
    $colName = trim(explode(' ', $col)[0]);
    try { $pdo->exec("ALTER TABLE rescue_dogs ADD COLUMN $col"); } catch (Exception $e) {}
}

// ── CREATE dog_sponsors IF NOT EXISTS ────────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS dog_sponsors (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        dog_id        INT NOT NULL,
        user_id       INT DEFAULT NULL,
        sponsor_name  VARCHAR(100) NOT NULL,
        sponsor_email VARCHAR(150) NOT NULL,
        amount        DECIMAL(10,2) NOT NULL,
        message       TEXT,
        ref           VARCHAR(50)  DEFAULT '',
        created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// ── SEED ─────────────────────────────────────────────────────────────────────
try {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM rescue_dogs")->fetchColumn();
    if ($count < 50) {
        $existing = [];
        foreach ($pdo->query("SELECT LOWER(TRIM(name)) FROM rescue_dogs")->fetchAll(PDO::FETCH_COLUMN) as $n) {
            $existing[] = $n;
        }
        $dogs = [
            ['Bruno','Indian Pariah Dog','2 yrs','Male','Bruno was found injured near Koramangala junction. After 3 months of dedicated care he is now healthy and playful. He loves belly rubs and morning walks!','available',5000,3200,'','','#2e7d32','#1b5e20',1,1,1],
            ['Luna','Golden Retriever','1 yr','Female','Luna was surrendered by a family moving abroad. She knows basic commands, loves cuddles and gets along with children and other dogs perfectly.','available',5000,4800,'','','#e65100','#bf360c',1,1,1],
            ['Mochi','Beagle','6 mo','Male','Tiny Mochi was rescued from a storm drain. He is the most curious, energetic pup you will ever meet. Full of love, he will keep your whole family entertained!','available',5000,1500,'','','#6a1b9a','#4a148c',0,0,1],
            ['Bella','Labrador Retriever','3 yrs','Female','Bella is our longest-staying resident and the sweetheart of our cafe. Calm, gentle and deeply affectionate, she especially loves children.','available',5000,5000,'','','#1565c0','#0d47a1',1,1,1],
            ['Rocky','German Shepherd','4 yrs','Male','Rocky was used as a guard dog and then cruelly abandoned. After months of trust-building and rehabilitation, he has transformed into a loyal, gentle companion.','available',5000,2100,'','','#37474f','#263238',1,1,0],
            ['Coco','Shih Tzu','8 mo','Female','Coco was found alone on a highway, trembling and frightened. Tiny but fierce, she has blossomed into a confident, playful pup who loves to zoom around the cafe.','available',5000,800,'','','#c62828','#b71c1c',1,0,1],
            ['Max','Rottweiler','5 yrs','Male','Max was adopted and returned twice through no fault of his own. He is a big softy who loves playing fetch. He deserves a stable, loving home.','sponsored',5000,5000,'','','#4e342e','#3e2723',1,1,1],
            ['Daisy','Pomeranian','1.5 yrs','Female','Daisy was found as a stray puppy and grew up right here at the cafe. She was adopted by a wonderful family in Indiranagar who send us updates every week.','adopted',5000,5000,'','','#1a237e','#283593',1,1,1],
            ['Tiger','Indian Pariah Dog','3 yrs','Male','Tiger was rescued from the outskirts of Electronic City, thin and skittish. Six months of patient rehabilitation later, he is a confident, loving dog who adores his daily walks.','available',5000,1800,'','','#e65100','#bf360c',1,1,1],
            ['Nala','Cocker Spaniel','2 yrs','Female','Nala came to us after her previous owner fell ill. She is house-trained, gentle, and obsessed with belly rubs. Her long silky ears and soulful eyes will melt your heart.','available',5000,2600,'','','#6a1b9a','#4a148c',1,1,1],
            ['Buddy','Labrador Mix','1.5 yrs','Male','Buddy was found wandering near Ulsoor Lake with a broken leg. After surgery and loving care, he runs like the wind today and greets every visitor with uncontrollable tail-wagging.','available',5000,3400,'','','#1565c0','#0d47a1',1,1,1],
            ['Lily','Beagle Mix','10 mo','Female','Little Lily was the sole survivor of a litter found in a cardboard box near HSR Layout. She is curious, playful and has the most expressive face you have ever seen on a dog.','available',5000,900,'','','#2e7d32','#1b5e20',0,0,1],
            ['Oreo','Dalmatian','2 yrs','Male','Oreo was surrendered when his owners moved to a no-pet apartment. He is fully trained, loves children, and has impeccable manners. His striking spots make him irresistible.','available',5000,4200,'','','#37474f','#263238',1,1,1],
            ['Duke','Great Dane','4 yrs','Male','Duke is a gentle giant found abandoned in a farmhouse. Despite his imposing size, he is the softest dog imaginable and adores children who climb all over him.','available',5000,1200,'','','#4e342e','#3e2723',1,1,1],
            ['Penny','Dachshund','1 yr','Female','Penny was rescued from a neglectful home and arrived severely underweight. After three months of nutritious meals and love, she has become a feisty, funny personality who rules the cafe.','available',5000,3100,'','','#c62828','#b71c1c',1,0,1],
            ['Zeus','Dobermann','5 yrs','Male','Zeus was a guard dog abandoned when the factory he guarded shut down. Beneath his powerful exterior is a sensitive, loyal soul who craves companionship.','available',5000,1700,'','','#1a237e','#283593',1,1,0],
            ['Rosie','Poodle Mix','2 yrs','Female','Rosie was found matted and malnourished near a garbage dump in Whitefield. A full groom and lots of love later, she is stunning. She learns tricks in minutes.','available',5000,4500,'','','#6a1b9a','#4a148c',1,1,1],
            ['Simba','Indian Pariah Dog','1 yr','Male','Simba strutted into our cafe one rainy evening like he owned the place and never left. Bold, confident and hilariously opinionated, he will guard your home with fierce loyalty.','available',5000,2300,'','','#2e7d32','#1b5e20',1,0,1],
            ['Charlie','Cocker Spaniel','1.5 yrs','Male','Charlie was found tied to a park bench with a note that said "too much energy". For us, that energy is pure joy. He bounces from table to table spreading happiness every day.','available',5000,2200,'','','#e65100','#bf360c',1,0,1],
            ['Maya','Husky Mix','2 yrs','Female','Maya was imported as a puppy then abandoned when she became difficult. After expert training, she is now calm and magnificent. Her blue eyes will stop you in your tracks.','available',5000,3900,'','','#4e342e','#3e2723',1,1,0],
            ['Biscuit','Indian Pariah Dog','1 yr','Male','Biscuit is golden-brown, round and utterly delicious in personality. Rescued from a biscuit factory compound, he tilts his head endearingly whenever you speak to him.','available',5000,1900,'','','#1565c0','#0d47a1',1,0,1],
            ['Stella','Labrador Retriever','5 yrs','Female','Stella is a former guide dog trainee retired early due to hip dysplasia. She recovered beautifully and is calm, obedient and extraordinarily gentle.','available',5000,4300,'','','#e65100','#bf360c',1,1,1],
            ['Peanut','Chihuahua Mix','2 yrs','Male','Peanut may be the smallest dog at the cafe but has the biggest personality. Found in a shoebox near Brigade Road, barely alive. Today he rules the cafe floor with complete confidence.','adopted',5000,5000,'','','#6a1b9a','#4a148c',1,0,1],
            ['Ruby','Golden Retriever','4 yrs','Female','Ruby was adopted by a young couple in Jayanagar who visited the cafe every weekend for a year just to spend time with her. She finally found her forever home.','adopted',5000,5000,'','','#2e7d32','#1b5e20',1,1,1],
            ['Scout','German Shepherd','2 yrs','Male','Scout was adopted by a retired army officer who visited on a recommendation. The two recognised each other immediately. Scout now lives near Mysuru and goes hiking every weekend.','adopted',5000,5000,'','','#37474f','#263238',1,1,1],
            ['Pepper','Border Collie','1.5 yrs','Female','Pepper was surrendered by a farmer who could no longer manage her boundless energy. Razor-sharp intelligence and a will to please make her an ideal companion for an active family.','available',5000,2800,'','','#263238','#1a237e',1,1,1],
            ['Bruno Jr','Indian Pariah Dog','8 mo','Male','Bruno Jr arrived as a tiny pup after being found in a drain pipe. Bottle-fed by our volunteers, he has grown into a cheerful, scruffy little fellow who loves everyone he meets.','available',5000,1100,'','','#4e342e','#3e2723',0,0,1],
            ['Hazel','Labrador Mix','3 yrs','Female','Hazel was found chained outside an abandoned house. After rehabilitation she blossomed into an affectionate, playful dog with a talent for stealing socks from unsuspecting visitors.','available',5000,3600,'','','#795548','#4e342e',1,1,1],
            ['Archie','Jack Russell Terrier','2 yrs','Male','Archie was surrendered because he "never stops moving". We love that about him. He has learned 12 tricks in 3 months and will have your whole family in stitches.','available',5000,1500,'','','#ff6f00','#e65100',1,0,1],
            ['Zara','Indie Greyhound Mix','3 yrs','Female','Zara was a racing dog discarded when she stopped winning. Long-legged and graceful, she is surprisingly calm indoors and needs only two good walks a day to be completely content.','available',5000,2900,'','','#37474f','#263238',1,1,1],
            ['Mango','Indian Pariah Dog','2 yrs','Male','Mango was found wandering near a fruit market in Jayanagar, cheerful and plump from kind vendors feeding him. He is the friendliest dog in the cafe and makes every guest feel welcome.','available',5000,1400,'','','#e65100','#bf360c',1,1,1],
            ['Cookie','Beagle Mix','1 yr','Female','Cookie was rescued from a hoarding situation along with 11 other dogs. Despite her rough start, she is impossibly sweet and has a nose that can sniff out treats from three rooms away.','available',5000,2100,'','','#c62828','#b71c1c',1,0,1],
            ['Shadow','Labrador Mix','4 yrs','Male','Shadow earned his name because he silently followed a volunteer home every evening for a week. Once you earn his trust, he will be your most devoted shadow too.','available',5000,3300,'','','#263238','#1a237e',1,1,1],
            ['Ginger','Indie Spitz Mix','1.5 yrs','Female','Ginger arrived with a litter of four pups and raised them all singlehandedly in our shelter. Now that her babies are adopted, it is her turn to find a forever family.','available',5000,1800,'','','#e65100','#bf360c',1,1,1],
            ['Theo','Golden Retriever Mix','2 yrs','Male','Theo was left at a petrol station in the rain. A fluffy, golden-hearted boy who greets strangers with immediate trust. He passed basic obedience training with flying colours.','available',5000,4100,'','','#f57f17','#e65100',1,1,1],
            ['Willow','Dalmatian Mix','3 yrs','Female','Willow was found severely malnourished near a construction site. Six months of dedicated care restored her spots and her sparkle. She is gentle, curious and obsessed with tennis balls.','available',5000,2700,'','','#37474f','#263238',1,1,1],
            ['Koda','Husky Mix','2 yrs','Male','Koda was imported and then given up when his owners realised the commitment involved. Intensely loyal and vocal, he will have full conversations with you if you give him the chance.','available',5000,3800,'','','#1a237e','#283593',1,0,0],
            ['Sable','Indian Pariah Dog','1 yr','Female','Sable is jet black from nose to tail and nearly invisible at night, but her personality shines brilliantly. She was rescued from a roadside accident and nursed back to full health.','available',5000,900,'','','#212121','#424242',1,0,1],
            ['Rufus','Dachshund Mix','3 yrs','Male','Rufus was surrendered by an elderly owner who moved into assisted living. He spent his first week missing his person deeply but has since adopted every staff member as family.','available',5000,2500,'','','#795548','#4e342e',1,1,1],
            ['Pearl','Poodle Mix','1.5 yrs','Female','Pearl was found in a shoebox outside a vet clinic with a note asking for help. Pure white and perfectly fluffy, she has the manners of a duchess and the energy of a puppy.','available',5000,3200,'','','#546e7a','#37474f',1,1,1],
            ['Bandit','Border Collie Mix','2 yrs','Male','Bandit was surrendered because he kept outsmarting the family baby gate. He needs a home that matches his intellect. He can open doors, sort toys by colour and count to three.','available',5000,1600,'','','#1b5e20','#2e7d32',1,1,1],
            ['Lola','Cocker Spaniel','2.5 yrs','Female','Lola arrived covered in matted fur that hid the most beautiful dog underneath. Post-groom she is unrecognisable — and absolutely radiant. She loves music and dozes near the cafe speaker.','available',5000,4000,'','','#6a1b9a','#4a148c',1,1,1],
            ['Rex','German Shepherd Mix','5 yrs','Male','Rex served as a security dog for five years before being surrendered when the company downsized. Disciplined, calm and deeply loyal, he simply needs someone to come home to.','available',5000,2200,'','','#37474f','#263238',1,1,0],
            ['Sunny','Labrador Retriever','1 yr','Female','Sunny was the last pup of a rescued litter to be adopted. She waited patiently while her siblings found homes one by one. Her optimism never wavered — and neither did ours.','available',5000,1300,'','','#f9a825','#f57f17',0,0,1],
            ['Mocha','Indian Pariah Dog','3 yrs','Male','Mocha is rich brown, warm and deeply comforting — just like the drink. Found near a coffee estate in Chikmagalur, he travelled all the way to Bengaluru and has never looked back.','available',5000,3000,'','','#4e342e','#3e2723',1,1,1],
            ['Ivy','Jack Russell Terrier','1.5 yrs','Female','Ivy is small, fast and absolutely relentless. Rescued from a hoarding house, she has channelled all that pent-up energy into zooming circles around the cafe to the delight of every visitor.','available',5000,1700,'','','#2e7d32','#1b5e20',1,0,1],
            ['Atlas','Rottweiler Mix','4 yrs','Male','Atlas carries the weight of a difficult past with quiet dignity. Rescued from a neglect case, he took months to trust humans again. Today he leans gently against anyone who sits beside him.','available',5000,2600,'','','#212121','#37474f',1,1,1],
            ['Flora','Pomeranian Mix','2 yrs','Female','Flora is a tiny tornado of fluff and affection. Rescued off a busy road by a delivery driver, she rode to safety in a cardboard box. She has been ruling hearts ever since.','available',5000,3500,'','','#ad1457','#880e4f',1,1,1],
            ['Jasper','Indie Lab Mix','3 yrs','Male','Jasper was found swimming alone in a flooded storm drain during the monsoon. Firefighters rescued him and brought him straight to us. He has never been afraid of water since.','available',5000,2000,'','','#1565c0','#0d47a1',1,1,1],
            ['Cleo','Greyhound Mix','4 yrs','Female','Cleo is elegance in motion. A retired track dog, she spent her first two years running for a crowd and her next two years learning to simply be loved. She is almost there.','available',5000,4400,'','','#4a148c','#6a1b9a',1,1,1],
        ];
        $stmt = $pdo->prepare("INSERT INTO rescue_dogs
            (name,breed,age,gender,story,status,sponsor_goal,sponsor_raised,photo_emoji,photo_url,color_from,color_to,vaccinated,neutered,good_with_dogs)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($dogs as $d) {
            if (!in_array(strtolower(trim($d[0])), $existing)) {
                try { $stmt->execute($d); } catch (Exception $e) {}
            }
        }
    }
} catch (Exception $e) {}

// ── RESOLVE USER ──────────────────────────────────────────────────────────────
$token   = isset($input['token'])  ? trim($input['token'])  : '';
$uid     = isset($input['userId']) ? intval($input['userId']) : 0;
$user_id = null;
if ($token) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE token=?"); $s->execute([$token]); $r=$s->fetch(); if($r) $user_id=$r['id']; } catch(Exception $e){}
}
if (!$user_id && $uid > 0) {
    try { $s=$pdo->prepare("SELECT id FROM users WHERE id=?"); $s->execute([$uid]); $r=$s->fetch(); if($r) $user_id=$r['id']; } catch(Exception $e){}
}

// ── LIST ──────────────────────────────────────────────────────────────────────
if ($action === 'list') {
    try {
        $rows = $pdo->query("SELECT * FROM rescue_dogs WHERE status != 'archived' ORDER BY
            CASE status WHEN 'available' THEN 1 WHEN 'sponsored' THEN 2 WHEN 'adopted' THEN 3 ELSE 4 END,
            id ASC")->fetchAll();
        foreach ($rows as &$d) {
            $goal   = floatval($d['sponsor_goal'] ?? 5000);
            $raised = floatval($d['sponsor_raised'] ?? 0);
            $d['sponsor_pct'] = ($goal > 0) ? min(100, round(($raised / $goal) * 100)) : 0;
        }
        ob_end_clean();
        echo json_encode(['success' => true, 'dogs' => $rows]);
    } catch (Exception $e) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── UPDATE STATUS ─────────────────────────────────────────────────────────────
if ($action === 'update_status') {
    $dog_id = intval($input['dogId'] ?? 0);
    $status = trim($input['status'] ?? '');
    if (!$dog_id || !in_array($status, ['available','sponsored','adopted'])) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'Valid dogId and status required']);
        exit;
    }
    try {
        $pdo->prepare("UPDATE rescue_dogs SET status=? WHERE id=?")->execute([$status, $dog_id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Status updated']);
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── ADD DOG ───────────────────────────────────────────────────────────────────
if ($action === 'add_dog') {
    $name   = trim($input['name']   ?? '');
    $breed  = trim($input['breed']  ?? '');
    $age    = trim($input['age']    ?? '');
    $gender = trim($input['gender'] ?? 'Male');
    $story  = trim($input['story']  ?? '');
    $goal   = floatval($input['sponsor_goal'] ?? 5000);
    $vacc   = intval($input['vaccinated']    ?? 0);
    $neut   = intval($input['neutered']      ?? 0);
    $gwd    = intval($input['good_with_dogs'] ?? 1);
    $cfrom  = trim($input['color_from'] ?? '#4e2e10');
    $cto    = trim($input['color_to']   ?? '#2e1600');

    if (!$name) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Name is required']); exit; }

    // Auto-derive photo_url from name — matches the frontend auto-path logic.
    // e.g. "Bruno Jr" → "images/dogs/bruno-jr.jpeg"
    // Admin just drops the file in images/dogs/ and it shows automatically.
    $auto_photo = 'images/dogs/' . strtolower(trim(preg_replace('/\s+/', '-', $name))) . '.jpeg';

    try {
        $stmt = $pdo->prepare("INSERT INTO rescue_dogs
            (name,breed,age,gender,story,status,sponsor_goal,sponsor_raised,photo_emoji,photo_url,color_from,color_to,vaccinated,neutered,good_with_dogs)
            VALUES (?,?,?,?,?,'available',?,0,'',?,?,?,?,?,?)");
        $stmt->execute([$name,$breed,$age,$gender,$story,$goal,$auto_photo,$cfrom,$cto,$vacc,$neut,$gwd]);
        $newId = $pdo->lastInsertId();
        ob_end_clean();
        echo json_encode(['success'=>true,'id'=>$newId,'photo_url'=>$auto_photo,'message'=>$name.' added! Drop '.$auto_photo.' to show the image.']);
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── DELETE / ARCHIVE DOG ──────────────────────────────────────────────────────
if ($action === 'delete_dog') {
    $dog_id  = intval($input['dogId'] ?? 0);
    $archive = ($input['archive'] ?? '') === true || ($input['archive'] ?? '') === 'true' || ($input['archive'] ?? 0) == 1;

    if (!$dog_id) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'dogId required']); exit; }

    try {
        if ($archive) {
            $pdo->prepare("UPDATE rescue_dogs SET status='archived' WHERE id=?")->execute([$dog_id]);
            ob_end_clean();
            echo json_encode(['success'=>true,'message'=>'Dog archived']);
        } else {
            $pdo->prepare("DELETE FROM rescue_dogs WHERE id=?")->execute([$dog_id]);
            $pdo->prepare("DELETE FROM dog_sponsors WHERE dog_id=?")->execute([$dog_id]);
            ob_end_clean();
            echo json_encode(['success'=>true,'message'=>'Dog deleted']);
        }
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── GET SPONSORS FOR A DOG ────────────────────────────────────────────────────
if ($action === 'get_sponsors') {
    $dog_id = intval($input['dogId'] ?? $_GET['dogId'] ?? 0);
    if (!$dog_id) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'dogId required']); exit; }
    try {
        $stmt = $pdo->prepare("SELECT sponsor_name, sponsor_email, amount, message, ref, created_at FROM dog_sponsors WHERE dog_id=? ORDER BY created_at DESC");
        $stmt->execute([$dog_id]);
        $rows  = $stmt->fetchAll();
        $total = array_sum(array_column($rows, 'amount'));
        ob_end_clean();
        echo json_encode(['success'=>true,'sponsors'=>$rows,'total'=>$total,'count'=>count($rows)]);
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── SPONSOR ───────────────────────────────────────────────────────────────────
if ($action === 'sponsor') {
    $dog_id = intval($input['dogId']      ?? 0);
    $name   = trim($input['sponsorName']  ?? '');
    $email  = trim($input['sponsorEmail'] ?? '');
    $amount = floatval($input['amount']   ?? 0);
    $msg    = trim($input['message']      ?? '');

    if (!$dog_id || !$name || !$email || $amount < 50) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'Dog, name, email and min Rs.50 required']);
        exit;
    }
    try {
        $s=$pdo->prepare("SELECT * FROM rescue_dogs WHERE id=?"); $s->execute([$dog_id]); $dogRow=$s->fetch();
        if (!$dogRow) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Dog not found']); exit; }

        $ref = 'SPON-'.rand(10000,99999);
        $pdo->prepare("INSERT INTO dog_sponsors (dog_id,user_id,sponsor_name,sponsor_email,amount,message,ref) VALUES (?,?,?,?,?,?,?)")
            ->execute([$dog_id,$user_id,$name,$email,$amount,$msg,$ref]);

        $new_raised = floatval($dogRow['sponsor_raised']) + $amount;
        $new_status = ($new_raised >= floatval($dogRow['sponsor_goal'])) ? 'sponsored' : 'available';
        $pdo->prepare("UPDATE rescue_dogs SET sponsor_raised=?, status=? WHERE id=?")->execute([$new_raised,$new_status,$dog_id]);

        ob_end_clean();
        echo json_encode(['success'=>true,'ref'=>$ref,'dogName'=>$dogRow['name'],'amount'=>$amount]);
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

// ── UPDATE PHOTO ──────────────────────────────────────────────────────────────
if ($action === 'update_photo') {
    $dog_id = intval($input['dogId']   ?? 0);
    $photo  = trim($input['photo_url'] ?? '');
    if (!$dog_id || !$photo) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'dogId and photo_url required']);
        exit;
    }
    try {
        $s=$pdo->prepare("SELECT name FROM rescue_dogs WHERE id=?"); $s->execute([$dog_id]); $dogRow=$s->fetch();
        if (!$dogRow) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Dog not found']); exit; }
        $pdo->prepare("UPDATE rescue_dogs SET photo_url=? WHERE id=?")->execute([$photo, $dog_id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'dogName'=>$dogRow['name'],'message'=>'Photo updated']);
    } catch(Exception $e) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

ob_end_clean();
echo json_encode(['success'=>false,'message'=>'Unknown action: '.$action]);