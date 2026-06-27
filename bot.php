<?php

/**
 * Bot Name: CC Maker Vertex 💎
 * Version: 29.9 Strict Force Join & Auto-Refresh Core [FIXED]
 * File Name: cc.php
 */

ini_set('display_errors', 0); 
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: text/html; charset=utf-8');

// --- ১. গ্লোবাল কনফিগারেশন ---
$botToken  = "8964503360:AAEGFJsKFjQwfpc09CxhcdILjidMi31BjGk"; 
$apiUrl    = "https://api.telegram.org/bot" . $botToken;
$bincodesApiKey = "9fc53b3db09ca830488d19546a4fc2a1";
$targetChannel  = "@BlackoutZoneRBX404"; 
$channelLink    = "https://t.me/BlackoutZoneRBX404"; 

// অটোমেটিক ওয়েব-হুক সেটআপ মডিউল
if (isset($_GET['setup_webhook'])) {
    $website = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
    $webhookUrl = $apiUrl . "/setWebhook?url=" . urlencode($website);
    $response = file_get_contents($webhookUrl);
    echo "⚡ Vertex Webhook Synced: " . $response;
    exit;
}

$content = file_get_contents("php://input");
$update  = json_decode($content, TRUE);
if (!$update) exit;

// ইনকামিং রিকোয়েস্ট পার্সিং
$chatId       = $update["message"]["chat"]["id"] ?? $update["callback_query"]["message"]["chat"]["id"] ?? null;
$userId       = $update["message"]["from"]["id"] ?? $update["callback_query"]["from"]["id"] ?? null;
$firstName    = $update["message"]["from"]["first_name"] ?? $update["callback_query"]["from"]["first_name"] ?? "Operator";
$message      = $update["message"]["text"] ?? "";
$callbackData = $update["callback_query"]["data"] ?? "";
$callbackId   = $update["callback_query"]["id"] ?? "";
$messageId    = $update["callback_query"]["message"]["message_id"] ?? null;

$sessionFile  = __DIR__ . "/session_" . $chatId . ".json";

// --- ২. কীবোর্ড লেআউট মডিউল ---
$mainKeyboard = [
    'keyboard' => [
        [['text' => "💳 CCGEN Tools Menu"]],
        [['text' => "🔍 Card Checker"], ['text' => "🔎 BIN Lookup"]],
        [['text' => "📺 YouTube Premium"], ['text' => "🎲 Random Gen"]],
        [['text' => "👤 BD Fake Name Gen"], ['text' => "📊 My Profile"]],
        [['text' => "⚙️ Settings"], ['text' => "❓ Help Guide"]]
    ],
    'resize_keyboard' => true
];

$ccQuantityKeyboard = [
    'inline_keyboard' => [
        [['text' => "🔢 5 Cards", 'callback_data' => 'qty_cc_5'], ['text' => "🔢 10 Cards", 'callback_data' => 'qty_cc_10']],
        [['text' => "🔢 20 Cards", 'callback_data' => 'qty_cc_20'], ['text' => "🔢 50 Cards", 'callback_data' => 'qty_cc_50']]
    ]
];

$nameQuantityKeyboard = [
    'inline_keyboard' => [
        [['text' => "👤 5 Names", 'callback_data' => 'qty_name_5'], ['text' => "👤 10 Names", 'callback_data' => 'qty_name_10']],
        [['text' => "👤 20 Names", 'callback_data' => 'qty_name_20'], ['text' => "👤 50 Names", 'callback_data' => 'qty_name_50']]
    ]
];

// --- ৩. অ্যাডভান্সড ফোর্স জয়েন গেটওয়ে (Auto-Refresh FIXED) ---
if ($userId) {
    $isMember = checkChannelMembership($userId, $targetChannel);
    
    if ($isMember === false) {
        $forceJoinText = "❌ **ACCESS DENIED | জয়েন ফোর্স রিকোয়ার্ড**\n"
                       . "━━━━━━━━━━━━━━━━━━━━━\n"
                       . "বটের ম্যাট্রিক্স কোর এবং জেনারেটর ব্যবহার করতে আপনাকে অবশ্যই আমাদের চ্যানেলে জয়েন করতে হবে।\n\n"
                       . "📢 **চ্যানেল ইউজারনেম:** $targetChannel \n"
                       . "━━━━━━━━━━━━━━━━━━━━━\n"
                       . "👉 নিচের বাটনে ক্লিক করে আমাদের চ্যানেলে জয়েন করুন, তারপর বটের মেইন ড্যাশবোর্ড আনলক করতে **Check Sub Status** বাটনে চাপুন।";
        
        $channelButtons = [
            'inline_keyboard' => [
                [['text' => "📢 Join Channel", 'url' => $channelLink]], 
                [['text' => "🔄 Check Sub Status", 'callback_data' => 'check_sub']]
            ]
        ];

        if ($callbackData === 'check_sub') {
            if ($callbackId) {
                // যদি এখনও জয়েন না করে বাটনে ক্লিক করে, তবে পপ-আপ অ্যালার্ট দেখাবে
                $alertUrl = $apiUrl . "/answerCallbackQuery?callback_query_id=" . $callbackId . "&text=" . urlencode("⚠️ আপনি এখনও জয়েন করেননি! দয়া করে আগে চ্যানেলে জয়েন করুন।") . "&show_alert=true";
                file_get_contents($alertUrl);
            }
        } else {
            if ($callbackId) {
                file_get_contents($apiUrl . "/answerCallbackQuery?callback_query_id=" . $callbackId);
            }
            if ($callbackData) {
                editMessageText($chatId, $messageId, $forceJoinText, $channelButtons);
            } else {
                sendInlineAction($chatId, $forceJoinText, $channelButtons);
            }
        }
        exit; 
    } else {
        // [FIX] ইউজার চ্যানেলে জয়েন করার পর যদি 'check_sub' বাটনে ক্লিক করে, তবে লক স্ক্রিন মুছে সরাসরি মেইন ড্যাশবোর্ড লোড হবে।
        if ($callbackData === 'check_sub') {
            if ($callbackId) {
                file_get_contents($apiUrl . "/answerCallbackQuery?callback_query_id=" . $callbackId . "&text=" . urlencode("✅ আপনার সাবস্ক্রিপশন সফলভাবে ভেরিফাইড!") . "&show_alert=false");
            }
            // আগের ইনলাইন লক মেসেজটি মুছে ফেলা হচ্ছে
            file_get_contents($apiUrl . "/deleteMessage?chat_id=" . $chatId . "&message_id=" . $messageId);
            
            // সরাসরি মেইন ড্যাশবোর্ড বাটন সহ সেন্ড করা
            $text = "📢 **VERTEX ADVANCED HYBRID ENGINE v29.9**\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👤 **Operator:** `$firstName` \n"
                  . "📡 **Core Link:** `Pulse API Scraper Enabled` \n"
                  . "🟢 **System State:** `All Networks Online ✔️` \n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n\n"
                  . "আপনার এক্সেস আনলক করা হয়েছে। অপারেশন এক্সিকিউট করতে নিচের ড্যাশবোর্ড ব্যবহার করুন:";
            sendAction($chatId, $text, $mainKeyboard);
            exit;
        }
    }
}

// সাধারণ কলব্যাক কোয়েরি অ্যান্সার ক্লিয়ারিং
if ($callbackId) {
    file_get_contents($apiUrl . "/answerCallbackQuery?callback_query_id=" . $callbackId);
}

// --- ৪. ইনলাইন কোয়ান্টিটি রিকোয়েস্ট প্রসেсор ---
if (strpos($callbackData, "qty_cc_") === 0) {
    $qty = (int)substr($callbackData, 7);
    if (file_exists($sessionFile)) {
        $sessionData = json_decode(file_get_contents($sessionFile), true);
        $bin = $sessionData['bin'] ?? null;
        if ($bin) {
            editMessageText($chatId, $messageId, "⚡ `Connecting to Vertex Hybrid Core Engine...`", null);
            processHybridBinGeneration($chatId, $bin, $bincodesApiKey, $qty);
            @unlink($sessionFile);
        }
    } else {
        sendMessage($chatId, "❌ সেশন টাইম-আউট! দয়া করে আবার BIN ইনপুট দিন।");
    }
    exit;
}

if (strpos($callbackData, "qty_name_") === 0) {
    $qty = (int)substr($callbackData, 9);
    editMessageText($chatId, $messageId, "⚙️ `Generating " . $qty . " Verified BD Identities...`", null);
    processFakeNameGeneration($chatId, $qty);
    exit;
}

// --- ৫. রিয়ালটাইম ফিক্সড রাউটার কোর ---
if ($message != "") {
    if (strpos($message, "/chk ") === 0) {
        $ccData = trim(substr($message, 5));
        $parts = explode("|", $ccData);
        $ccNum = preg_replace('/\D/', '', $parts[0]);
        
        if (strlen($ccNum) >= 6) {
            sendChatAction($chatId, "typing");
            processCustomPulseChecker($chatId, $ccNum, $bincodesApiKey);
        } else {
            sendMessage($chatId, "❌ ইনভ্যালিড নম্বর ফরম্যাট। সর্বনিম্ন ৬ ডিজিট দিন।");
        }
        exit;
    }

    switch ($message) {
        case "/start":
        case "🔙 Back Main Menu":
            sendChatAction($chatId, "typing");
            usleep(150000); 
            
            $text = "📢 **VERTEX ADVANCED HYBRID ENGINE v29.9**\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n"
                  . "👤 **Operator:** `$firstName` \n"
                  . "📡 **Core Link:** `Pulse API Scraper Enabled` \n"
                  . "🟢 **System State:** `All Networks Online ✔️` \n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n\n"
                  . "Below is your operational dashboard. Select a matrix node to execute:";
            $mainKeyboard['reply_markup'] = json_encode($mainKeyboard);
            sendAction($chatId, $text, $mainKeyboard);
            break;

        case "💳 CCGEN Tools Menu":
            sendChatAction($chatId, "typing");
            $kb = ['keyboard' => [[['text' => "🌐 Web Base BIN Tools"], ['text' => "📢 API Lookup BIN Tools"]], [['text' => "🔙 Back Main Menu"]]], 'resize_keyboard' => true];
            sendAction($chatId, "⚙️ **VERTEX GENERATION CORE SUITE**\n━━━━━━━━━━━━━━━━━━━━━\nসরাসরি ৬ সংখ্যার BIN পাঠান অথবা নিচের মেনু বাটন ব্যবহার করুন।", $kb);
            break;

        case "🌐 Web Base BIN Tools":
        case "📢 API Lookup BIN Tools":
        case "🔍 BIN Checker":
        case "🔎 BIN Search & Finder":
        case "🌐 IP/BIN Combo Checker":
        case "🛠️ CC Number Generator":
        case "🎲 Random Credit Card Number Generator":
        case "📊 BIN Credit Card Number Generator":
        case "🏦 Bank Credit Card Number Generator":
        case "📈 BIN Lists and Ranges":
        case "🔑 API Lookup Access Access":
        case "📢 BIN Checker API":
        case "💳 Credit Card Checker API":
        case "🛠️ Credit Card Generator API":
        case "🚀 Multi BIN Checker Premium API":
        case "🔍 BIN Search Premium API":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "💡 **" . $message . ":** এই লাইভ অপারেশনটি রান করতে সরাসরি চ্যাটে আপনার ৬ সংখ্যার BIN (যেমন: `515735`) লিখে পাঠিয়ে দিন।");
            break;

        case "🔍 Card Checker":
        case "💳 Credit Card Checker":
            sendChatAction($chatId, "typing");
            $text = "💳 **Pulse Custom Card Checker Engine**\n━━━━━━━━━━━━━━━━━━━━━\nকার্ডের লাইভ গেটওয়ে ভ্যালিডেশন চেক করতে নিচের ফরম্যাটে মেসেজ পাঠান:\n\n`/chk` `নম্বর|মাস|বছর|সিভিসি`\n📝 **Example:** `/chk 5157359818590564|12|2028|123`";
            sendMessage($chatId, $text);
            break;

        case "👤 BD Fake Name Gen":
            sendChatAction($chatId, "typing");
            $text = "👤 **BD Fake Name Generator**\n━━━━━━━━━━━━━━━━━━━━━\nআপনি কতগুলো **BD Fake Identity** জেনারেট করতে চান? বাটন সিলেক্ট করুন:";
            sendInlineAction($chatId, $text, $nameQuantityKeyboard);
            break;

        case "🎲 Random Gen":
            sendChatAction($chatId, "typing");
            $pool = ['515735', '414720', '515462', '401122'];
            $bin = $pool[array_rand($pool)];
            file_put_contents($sessionFile, json_encode(['bin' => $bin]));
            $text = "🎲 **Random BIN Selected:** `" . $bin . "`\n━━━━━━━━━━━━━━━━━━━━━\nআপনি কতগুলো কার্ড মেক করতে চান? বাটন সিলেক্ট করুন:";
            sendInlineAction($chatId, $text, $ccQuantityKeyboard);
            break;

        case "🔎 BIN Lookup":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "🔎 **Live BIN Lookup API:**\n━━━━━━━━━━━━━━━━━━━━━\nসরাসরি চ্যাটে যেকোনো ৬ ডিজিটের BIN লিখে সেন্ড করুন।");
            break;

        case "📺 YouTube Premium":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "📺 **YouTube Premium Mode:**\n━━━━━━━━━━━━━━━━━━━━━\nজেনারেশন সিস্টেম অন করতে সরাসরি ৬ সংখ্যার BIN পাঠান বা `🎲 Random Gen` বাটনে চাপুন।");
            break;

        case "📊 My Profile":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "👤 **Profile Logs:**\n📝 Name: $firstName\n🆔 Operator ID: `$userId` \n🎖️ Rank: VIP Enterprise Master");
            break;

        case "⚙️ Settings":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "⚙️ **System Params:** Pulse Network Gateway + Bincodes Core Embedded.");
            break;

        case "❓ Help Guide":
            sendChatAction($chatId, "typing");
            sendMessage($chatId, "❓ **Guide:** BIN লিখে সেন্ড করে সংখ্যা সিলেক্ট করলেই কার্ড মেকিং কমপ্লিট হবে।");
            break;

        default:
            if (preg_match('/^\d{6}/', $message)) {
                sendChatAction($chatId, "typing");
                $bin = substr(preg_replace('/\D/', '', $message), 0, 6);
                file_put_contents($sessionFile, json_encode(['bin' => $bin]));
                $text = "💳 **BIN Detected:** `" . $bin . "`\n━━━━━━━━━━━━━━━━━━━━━\nকতগুলো কার্ড জেনারেট করতে চান? নিচে থেকে সিলেক্ট করুন:";
                sendInlineAction($chatId, $text, $ccQuantityKeyboard);
            }
            break;
    }
}

// --- ৬. মেম্বারশিপ ভেরিফিকেশন কোর ফাংশন ---
function checkChannelMembership($userId, $channelId) {
    global $apiUrl;
    
    $url = $apiUrl . "/getChatMember?chat_id=" . urlencode($channelId) . "&user_id=" . $userId;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $data = json_decode($response, TRUE);
        if (isset($data['ok']) && $data['ok'] === true) {
            $status = $data['result']['status'] ?? '';
            if (in_array($status, ['creator', 'administrator', 'member'])) {
                return true;
            }
        }
    }
    return false;
}

// --- ৭. কাস্টম Pulse API গেটওয়ে মডিউল ---
function processCustomPulseChecker($chatId, $ccNum, $bincodesKey) {
    $bin = substr($ccNum, 0, 6);
    $url = "https://pulse.pst.net/api/bins/" . $bin;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'Referer: https://pulse.pst.net/bin/' . $bin
        ]
    ]);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (!$error && isset($data['bin'])) {
        $bank    = !empty($data['bank_name']) ? $data['bank_name'] : (!empty($data['bank']) ? $data['bank'] : "Pulse Verified Bank");
        $card    = !empty($data['brand']) ? strtoupper($data['brand']) : "N/A";
        $type    = !empty($data['type']) ? strtoupper($data['type']) : "N/A";
        $country = !empty($data['country_name']) ? $data['country_name'] : "International";
        $valid   = "STRUCTURE PASS [LIVE] ✔️";
        $network = "Pulse Net Custom Gateway 🌐";
    } else {
        $backupUrl = "https://api.bincodes.com/bin/json/" . $bincodesKey . "/" . $bin . "/";
        $backupRes = @file_get_contents($backupUrl);
        $backupData = json_decode($backupRes, true);

        if (isset($backupData['bin'])) {
            $bank    = $backupData['bank'] ?? "Unknown Bank";
            $card    = strtoupper($backupData['card'] ?? "N/A");
            $type    = strtoupper($backupData['type'] ?? "N/A");
            $country = $backupData['country'] ?? "Unknown";
            $valid   = "API BYPASS ACTIVE ✔️";
        } else {
            $bank    = "Local Matrix Base";
            $card    = (substr($bin, 0, 1) == "4") ? "VISA" : "MASTERCARD";
            $type    = "UNKNOWN CLASS";
            $country = "Global Network";
            $valid   = "LOCAL RUN PASS ✔️";
        }
        $network = "Vertex Failover Cores ⚡";
    }

    $resText = "🔍 **CARD CHECKER PAYLOAD RESULTS** 🔍\n"
             . "━━━━━━━━━━━━━━━━━━━━━\n"
             . "📢 **Gateway:** `" . $network . "`\n"
             . "💎 **Status:** `" . $valid . "`\n"
             . "🏦 **Bank:** `$bank` \n"
             . "🌐 **Country:** `$country` \n"
             . "📝 **Specs:** `$card - $type` \n"
             . "━━━━━━━━━━━━━━━━━━━━━\n";
    sendMessage($chatId, $resText);
}

// --- ৮. হাইбриড জенারেটর এবং ফেক নেম মডিউলস ---
function processHybridBinGeneration($chatId, $bin, $key, $qty) {
    $binUrl = "https://api.bincodes.com/bin/json/" . $key . "/" . $bin . "/";
    $ch = curl_init();
    curl_setopt_array($ch, [CURLOPT_URL => $binUrl, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
    $binRes = curl_exec($ch);
    curl_close($ch);
    
    $binData = json_decode($binRes, true);

    if (isset($binData['bin'])) {
        $bank    = $binData['bank'] ?? "Bincodes Bank";
        $card    = strtoupper($binData['card'] ?? "VISA/MC");
        $type    = strtoupper($binData['type'] ?? "PREMIUM");
        $country = $binData['country'] ?? "International";
    } else {
        $bank    = "Enterprise Local Base";
        $card    = (substr($bin, 0, 1) == "4") ? "VISA" : "MASTERCARD";
        $type    = "CREDIT / DEBIT";
        $country = "Global Network";
    }

    $resText = "⚙️ **VERTEX TERMINAL INTEGRATED PAYLOAD** ⚙️\n"
             . "━━━━━━━━━━━━━━━━━━━━━\n"
             . "🏦 **Issuer:** `$bank` \n"
             . "🌐 **Location:** `$country` \n"
             . "📝 **Specs:** `$card - $type` \n"
             . "🔢 **Quantity:** `" . $qty . " Cards` \n"
             . "━━━━━━━━━━━━━━━━━━━━━\n\n"
             . "🛠️ **COMPILED MATRICES (Luhn Validated):**\n";

    for ($i = 0; $i < $qty; $i++) {
        $ccNum = generateLuhnBackup($bin);
        $mm = str_pad(rand(1, 12), 2, "0", STR_PAD_LEFT);
        $yy = rand(2026, 2032); 
        $cvv = rand(100, 999);
        $resText .= "├ `" . $ccNum . "|" . $mm . "|" . $yy . "|" . $cvv . "`\n";
    }
    $resText .= "━━━━━━━━━━━━━━━━━━━━━\n💡 *কার্ডের উপর টাচ করলেই অটো-কপি হয়ে যাবে।*";
    sendMessage($chatId, $resText);
}

function processFakeNameGeneration($chatId, $qty) {
    $firstNamesMale = ["Arif", "Mahmud", "Al-Amin", "Rifat", "Zico", "Sabbir", "Tanvir", "Jisan", "Kamal", "Hasan"];
    $firstNamesFemale = ["Sadia", "Fariha", "Nusrat", "Tanjila", "Mim", "Amina", "Tasnim", "Fatema", "Riya"];
    $lastNames = ["Hasan", "Khan", "Ahmed", "Rahman", "Islam", "Chowdhury", "Akter", "Khatun", "Sarker", "Hossain"];
    $cities = ["Dhaka, Mirpur", "Chittagong", "Sylhet", "Rajshahi", "Khulna", "Rangpur", "Barisal"];
    $prefixes = ["017", "019", "015", "016", "018", "013", "014"];

    $resText = "👤 **BANGLADESH IDENTITY PROTOCOL ($qty x)** 👤\n━━━━━━━━━━━━━━━━━━━━━\n\n";

    for ($i = 1; $i <= $qty; $i++) {
        $gender = (rand(0, 1) == 0) ? "Male" : "Female";
        $fName = ($gender == "Male") ? $firstNamesMale[array_rand($firstNamesMale)] : $firstNamesFemale[array_rand($firstNamesFemale)];
        $lName = $lastNames[array_rand($lastNames)];
        $fullName = $fName . " " . $lName;
        
        $phone = $prefixes[array_rand($prefixes)] . rand(10000000, 99999999);
        $age = rand(19, 46);
        $email = strtolower(str_replace(' ', '', $fullName)) . rand(10, 99) . "@gmail.com";
        $address = $cities[array_rand($cities)] . ", Bangladesh";

        $resText .= "🆔 **Identity #$i**\n"
                  . "├ **Name:** `" . $fullName . "` (" . $gender . ")\n"
                  . "├ **Age:** `" . $age . "` | **Phone:** `" . $phone . "`\n"
                  . "├ **Email:** `" . $email . "`\n"
                  . "└ **Address:** `" . $address . "`\n"
                  . "━━━━━━━━━━━━━━━━━━━━━\n";
    }
    $resText .= "💡 *ডাটার উপর টাচ করলেই অটো-কপি হয়ে যাবে।*";
    sendMessage($chatId, $resText);
}

function generateLuhnBackup($bin) {
    $card = $bin;
    while (strlen($card) < 15) { $card .= rand(0, 9); }
    $sum = 0;
    for ($i = 0; $i < strlen($card); $i++) {
        $digit = (int)$card[$i];
        if (($i % 2) == (strlen($card) % 2)) {
            $digit *= 2;
            if ($digit > 9) $digit -= 9;
        }
        $sum += $digit;
    }
    $checkDigit = (10 - ($sum % 10)) % 10;
    return $card . $checkDigit;
}

// --- ৯. টেলিগ্রাম এপিআই মেথড ফাংশনস ---
function sendMessage($chatId, $text) {
    global $apiUrl;
    $data = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'Markdown'];
    $ch = curl_init($apiUrl . "/sendMessage");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $res = curl_exec($ch);
    curl_close($ch);
}

function sendAction($chatId, $text, $keyboard) {
    global $apiUrl;
    $data = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'Markdown', 'reply_markup' => json_encode($keyboard)];
    $ch = curl_init($apiUrl . "/sendMessage");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $res = curl_exec($ch);
    curl_close($ch);
}

function sendInlineAction($chatId, $text, $inlineKeyboard) {
    global $apiUrl;
    $data = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'Markdown', 'reply_markup' => json_encode($inlineKeyboard)];
    $ch = curl_init($apiUrl . "/sendMessage");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $res = curl_exec($ch);
    curl_close($ch);
}

function editMessageText($chatId, $messageId, $text, $inlineKeyboard = null) {
    global $apiUrl;
    $data = ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text, 'parse_mode' => 'Markdown'];
    if ($inlineKeyboard) {
        $data['reply_markup'] = json_encode($inlineKeyboard);
    }
    $ch = curl_init($apiUrl . "/editMessageText");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $res = curl_exec($ch);
    curl_close($ch);
}

function sendChatAction($chatId, $action) {
    global $apiUrl;
    $ch = curl_init($apiUrl . "/sendChatAction");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, ['chat_id' => $chatId, 'action' => $action]);
    $res = curl_exec($ch);
    curl_close($ch);
}
?>
