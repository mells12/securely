<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User Not logged in']);
    exit();
}

// List of banned words (as a hash table for faster lookups)
$banned_words = [
    "2g1c" => true,
    "2 girls 1 cup" => true,
    "acrotomophilia" => true,
    "alabama hot pocket" => true,
"alaskan pipeline" => true,
"anal" => true,
"anilingus" => true,
"anus" => true,
"apeshit" => true,
"arsehole" => true,
"ass" => true,
"asshole" => true,
"assmunch" => true,
"auto erotic" => true,
"autoerotic" => true,
"babeland" => true,
"baby batter" => true,
"baby juice" => true,
"ball gag" => true,
"ball gravy" => true,
"ball kicking" => true,
"ball licking" => true,
"ball sack" => true,
"ball sucking" => true,
"bangbros" => true,
"bareback" => true,
"barely legal" => true,
"barenaked" => true,
"bastard" => true,
"bastardo" => true,
"bastinado" => true,
"bbw" => true,
"bdsm" => true,
"beaner" => true,
"beaners" => true,
"beaver cleaver" => true,
"beaver lips" => true,
"bestiality" => true,
"big black" => true,
"big breasts" => true,
"big knockers" => true,
"big tits" => true,
"bimbos" => true,
"birdlock" => true,
"bitch" => true,
"bitches" => true,
"black cock" => true,
"blonde action" => true,
"blonde on blonde action" => true,
"blowjob" => true,
"blow job" => true,
"blow your load" => true,
"blue waffle" => true,
"blumpkin" => true,
"bollocks" => true,
"bondage" => true,
"boner" => true,
"boob" => true,
"boobs" => true,
"booty call" => true,
"brown showers" => true,
"brunette action" => true,
"bukkake" => true,
"bulldyke" => true,
"bullet vibe" => true,
"bullshit" => true,
"bung hole" => true,
"bunghole" => true,
"busty" => true,
"butt" => true,
"buttcheeks" => true,
"butthole" => true,
"camel toe" => true,
"camgirl" => true,
"camslut" => true,
"camwhore" => true,
"carpet muncher" => true,
"carpetmuncher" => true,
"chocolate rosebuds" => true,
"circlejerk" => true,
"cleveland steamer" => true,
"clit" => true,
"clitoris" => true,
"clover clamps" => true,
"clusterfuck" => true,
"cock" => true,
"cocks" => true,
"coprolagnia" => true,
"coprophilia" => true,
"cornhole" => true,
"coon" => true,
"coons" => true,
"creampie" => true,
"cum" => true,
"cumming" => true,
"cunnilingus" => true,
"cunt" => true,
"darkie" => true,
"date rape" => true,
"daterape" => true,
"deep throat" => true,
"deepthroat" => true,
"dendrophilia" => true,
"dick" => true,
"dildo" => true,
"dingleberry" => true,
"dingleberries" => true,
"dirty pillows" => true,
"dirty sanchez" => true,
"doggie style" => true,
"doggiestyle" => true,
"doggy style" => true,
"doggystyle" => true,
"dog style" => true,
"dolcett" => true,
"domination" => true,
"dominatrix" => true,
"dommes" => true,
"donkey punch" => true,
"double dong" => true,
"double penetration" => true,
"dp action" => true,
"dry hump" => true,
"dvda" => true,
"eat my ass" => true,
"ecchi" => true,
"ejaculation" => true,
"erotic" => true,
"erotism" => true,
"escort" => true,
"eunuch" => true,
"faggot" => true,
"fecal" => true,
"felch" => true,
"fellatio" => true,
"feltch" => true,
"female squirting" => true,
"femdom" => true,
"figging" => true,
"fingerbang" => true,
"fingering" => true,
"fisting" => true,
"foot fetish" => true,
"footjob" => true,
"frotting" => true,
"fuck" => true,
"fuck buttons" => true,
"fuckin" => true,
"fucking" => true,
"fucktards" => true,
"fudge packer" => true,
"fudgepacker" => true,
"futanari" => true,
"gang bang" => true,
"gay sex" => true,
"genitals" => true,
"giant cock" => true,
"girl on" => true,
"girl on top" => true,
"girls gone wild" => true,
"goatcx" => true,
"goatse" => true,
"god damn" => true,
"gokkun" => true,
"golden shower" => true,
"goodpoop" => true,
"goo girl" => true,
"goregasm" => true,
"grope" => true,
"group sex" => true,
"g-spot" => true,
"guro" => true,
"hand job" => true,
"handjob" => true,
"hard core" => true,
"hardcore" => true,
"hentai" => true,
"homoerotic" => true,
"honkey" => true,
"hooker" => true,
"hot carl" => true,
"hot chick" => true,
"how to kill" => true,
"how to murder" => true,
"huge fat" => true,
"humping" => true,
"incest" => true,
"intercourse" => true,
"jack off" => true,
"jail bait" => true,
"jailbait" => true,
"jelly donut" => true,
"jerk off" => true,
"jigaboo" => true,
"jiggaboo" => true,
"jiggerboo" => true,
"jizz" => true,
"juggs" => true,
"kike" => true,
"kinbaku" => true,
"kinkster" => true,
"kinky" => true,
"knobbing" => true,
"leather restraint" => true,
"leather straight jacket" => true,
"lemon party" => true,
"lolita" => true,
"lovemaking" => true,
"make me come" => true,
"male squirting" => true,
"masturbate" => true,
"menage a trois" => true,
"milf" => true,
"missionary position" => true,
"motherfucker" => true,
"mound of venus" => true,
"mr hands" => true,
"muff diver" => true,
"muffdiving" => true,
"nambla" => true,
"nawashi" => true,
"negro" => true,
"neonazi" => true,
"nigga" => true,
"nigger" => true,
"nig nog" => true,
"nimphomania" => true,
"nipple" => true,
"nipples" => true,
"nsfw images" => true,
"nude" => true,
"nudity" => true,
"nympho" => true,
"nymphomania" => true,
"octopussy" => true,
"omorashi" => true,
"one cup two girls" => true,
"one guy one jar" => true,
"orgasm" => true,
"orgy" => true,
"paedophile" => true,
"paki" => true,
"panties" => true,
"panty" => true,
"pedobear" => true,
"pedophile" => true,
"pegging" => true,
"penis" => true,
"phone sex" => true,
"piece of shit" => true,
"pissing" => true,
"piss pig" => true,
"pisspig" => true,
"playboy" => true,
"pleasure chest" => true,
"pole smoker" => true,
"ponyplay" => true,
"poof" => true,
"poon" => true,
"poontang" => true,
"punany" => true,
"poop chute" => true,
"poopchute" => true,
"porn" => true,
"porno" => true,
"pornography" => true,
"prince albert piercing" => true,
"pthc" => true,
"pubes" => true,
"pussy" => true,
"queaf" => true,
"queef" => true,
"quim" => true,
"raghead" => true,
"raging boner" => true,
"rape" => true,
"raping" => true,
"rapist" => true,
"rectum" => true,
"reverse cowgirl" => true,
"rimjob" => true,
"rimming" => true,
"rosy palm" => true,
"rosy palm and her 5 sisters" => true,
"rusty trombone" => true,
"sadism" => true,
"santorum" => true,
"scat" => true,
"schlong" => true,
"scissoring" => true,
"semen" => true,
"sex" => true,
"sexo" => true,
"sexy" => true,
"shaved beaver" => true,
"shaved pussy" => true,
"shemale" => true,
"shibari" => true,
"shit" => true,
"shitblimp" => true,
"shitty" => true,
"shota" => true,
"shrimping" => true,
"skeet" => true,
"slanteye" => true,
"slut" => true,
"s&m" => true,
"smut" => true,
"snatch" => true,
"snowballing" => true,
"sodomize" => true,
"sodomy" => true,
"spic" => true,
"splooge" => true,
"splooge moose" => true,
"spooge" => true,
"spread legs" => true,
"spunk" => true,
"strap on" => true,
"strapon" => true,
"strappado" => true,
"strip club" => true,
"style doggy" => true,
"suck" => true,
"sucks" => true,
"suicide girls" => true,
"sultry women" => true,
"swastika" => true,
"swinger" => true,
"tainted love" => true,
"taste my" => true,
"tea bagging" => true,
"threesome" => true,
"throating" => true,
"tied up" => true,
"tight white" => true,
"tit" => true,
"tits" => true,
"titties" => true,
"titty" => true,
"tongue in a" => true,
"topless" => true,
"tosser" => true,
"towelhead" => true,
"tranny" => true,
"tribadism" => true,
"tub girl" => true,
"tubgirl" => true,
"tushy" => true,
"twat" => true,
"twink" => true,
"twinkie" => true,
"two girls one cup" => true,
"undressing" => true,
"upskirt" => true,
"urethra play" => true,
"urophilia" => true,
"vagina" => true,
"venus mound" => true,
"vibrator" => true,
"violet wand" => true,
"vorarephilia" => true,
"voyeur" => true,
"vulva" => true,
"wank" => true,
"wetback" => true,
"wet dream" => true,
"white power" => true,
"wrapping men" => true,
"wrinkled starfish" => true,
"xx" => true,
"xxx" => true,
"yaoi" => true,
"yellow showers" => true,
"yiffy" => true,
"zoophilia" => true,
"🖕" => true

    // Add all other banned words here
];




// Handle the POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    if (empty($_POST['receiver_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid input: Receiver ID is required']);
        exit();
    }

    $receiver_id = intval($_POST['receiver_id']);
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $sender_id = $_SESSION['user_id'];

    // Handle file uploads
    $image_path = null;
    $audio_path = null;

    // Process image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        $file_name = basename($_FILES['image']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed_extensions)) {
            $file_path = $upload_dir . uniqid() . '_' . $file_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_path = $file_path;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to upload image']);
                exit();
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid image file type']);
            exit();
        }
    }

    // Process audio upload
    if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        $file_name = basename($_FILES['audio']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_extensions = ['mp3', 'wav', 'ogg'];

        if (in_array($file_ext, $allowed_extensions)) {
            $file_path = $upload_dir . uniqid() . '_' . $file_name;

            if (move_uploaded_file($_FILES['audio']['tmp_name'], $file_path)) {
                $audio_path = $file_path;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to upload audio']);
                exit();
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid audio file type']);
            exit();
        }
    }

    // Check for banned words
    $is_flagged = containsBannedWords($message, $banned_words) ? 1 : 0;

    // Insert the message into the database
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, image_path, audio_path, is_flagged) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $message, $image_path, $audio_path, $is_flagged]);

        if ($is_flagged) {
            // Automatically flag the message in the flagged_messages table
            $message_id = $pdo->lastInsertId(); // Get the ID of the inserted message
            $reason = "Automatically flagged for containing inappropriate content.";

            $stmt = $pdo->prepare("INSERT INTO flagged_messages (message_id, flagged_by, reason) VALUES (?, ?, ?)");
            $stmt->execute([$message_id, $sender_id, $reason]);

            echo json_encode(['status' => 'error', 'message' => 'Your message contains inappropriate language and has been flagged.']);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'Message sent successfully!']);
        }
    } catch (PDOException $e) {
        error_log('Failed to send message: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Failed to send message.']);
    }
} else {
    // Handle invalid request method
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>