<?php
// === CONFIG ===
$botToken = "8455766340:AAGOg8y-Y22wtsLdOpF4tBCzsA8G0e4Nwus"; // Your bot token
$apiURL = "https://api.telegram.org/bot$8455766340:AAGOg8y-Y22wtsLdOpF4tBCzsA8G0e4Nwus/";
$allowedUsers = []; // Add user IDs to restrict access, or leave empty for public
$maxPromptLength = 1000; // Maximum allowed prompt length

// === Error logging ===
function logError($message) {
    file_put_contents('bot_errors.log', date('[Y-m-d H:i:s] ') . $message . PHP_EOL, FILE_APPEND);
}

// === Get incoming update ===
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!$update) {
    logError("No valid update received: " . $content);
    exit("No update received");
}

// Validate update structure
if (!isset($update["message"]["chat"]["id"]) || !isset($update["message"]["text"])) {
    logError("Invalid update structure: " . json_encode($update));
    exit("Invalid update structure");
}

// Get chat id and user info
$chatId = $update["message"]["chat"]["id"];
$userId = $update["message"]["from"]["id"];
$userName = $update["message"]["from"]["first_name"] ?? "User";
$userText = trim($update["message"]["text"]);

// Check if user is allowed (if restrictions are set)
if (!empty($allowedUsers) && !in_array($userId, $allowedUsers)) {
    $message = "⛔ Sorry, you're not authorized to use this bot.";
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($message));
    exit;
}

// Handle start command
if ($userText == "/start") {
    $welcome = "👋 Hello $userName! Welcome to AI Image Generator.\n\n";
    $welcome .= "Send me a text prompt and I will create an image for you using Pollinations AI.\n\n";
    $welcome .= "Examples:\n• 'a beautiful sunset over mountains'\n• 'futuristic city with flying cars'\n• 'cute kitten wearing a hat'";
    
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($welcome));
    exit;
}

// Handle help command
if ($userText == "/help") {
    $help = "🤖 <b>How to use this bot:</b>\n\n";
    $help .= "1. Simply send me a description of what you want to see\n";
    $help .= "2. I'll generate an image based on your prompt\n";
    $help .= "3. Please be patient as generation can take 10-30 seconds\n\n";
    $help .= "<b>Tips:</b>\n• Be specific with your descriptions\n• Add style references (e.g., 'in the style of Van Gogh')\n• Keep prompts under $maxPromptLength characters";
    
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($help) . "&parse_mode=HTML");
    exit;
}

// Validate prompt length
if (strlen($userText) > $maxPromptLength) {
    $message = "❌ Your prompt is too long. Please keep it under $maxPromptLength characters.\n\n";
    $message .= "Your prompt length: " . strlen($userText) . " characters.";
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($message));
    exit;
}

// Check for empty prompt after commands
if (empty($userText)) {
    $message = "Please provide a description of the image you want to generate.";
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($message));
    exit;
}

// Send "typing" action
file_get_contents($apiURL . "sendChatAction?chat_id=$chatId&action=upload_photo");

// Generate image using Pollinations API
try {
    $encodedPrompt = urlencode($userText);
    $imageUrl = "https://image.pollinations.ai/prompt/$encodedPrompt?width=1024&height=1024&nologo=true&model=flux";
    
    // Check if URL is valid
    $headers = get_headers($imageUrl);
    if (!$headers || strpos($headers[0], '200') === false) {
        throw new Exception("Pollinations API returned an error");
    }
    
    // Send the image to user with improved caption
    $caption = "🖼️ <b>Your Generated Image</b>\n\n";
    $caption .= "<i>Prompt:</i> " . htmlspecialchars($userText) . "\n\n";
    $caption .= "💡 <i>Tip: Use /help for guidance</i>";
    
    $sendPhoto = $apiURL . "sendPhoto?chat_id=$chatId&photo=" . urlencode($imageUrl) . 
                 "&caption=" . urlencode($caption) . "&parse_mode=HTML";
    
    $result = file_get_contents($sendPhoto);
    
    if ($result === false) {
        throw new Exception("Failed to send image to Telegram");
    }
    
} catch (Exception $e) {
    logError("Error for user $userId: " . $e->getMessage());
    
    $errorMsg = "❌ Sorry, I encountered an error while generating your image.\n\n";
    $errorMsg .= "Please try again with a different prompt or try again later.";
    
    file_get_contents($apiURL . "sendMessage?chat_id=$chatId&text=" . urlencode($errorMsg));
}
?>