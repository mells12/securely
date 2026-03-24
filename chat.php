<?php
error_reporting(E_ALL); // Enable error reporting
ini_set('display_errors', 1); // Display errors
require_once 'includes/config.php';
require_once 'includes/functions.php';
// Generate CSRF token if not already set
if (empty($_SESSION['csrf_token'])) {
 $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
 header("Location: index.php");
 exit();
}
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
// Get the recipient ID from the URL
$recipient_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
if ($recipient_id === 0) {
 header("Location: inbox.php");
 exit();
}
// Fetch recipient's username and profile picture
$stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
$stmt->execute([$recipient_id]);
$recipient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$recipient) {
    header("Location: inbox.php");
    exit();
}
$recipient_username = $recipient['username'];
$recipient_profile_picture = $recipient['profile_picture'];
// List of inappropriate keywords
$inappropriate_keywords = ['badword1', 'badword2', 'badword3'];
// Function to check for inappropriate keywords
function containsInappropriateKeywords($message, $keywords) {
 foreach ($keywords as $keyword) {
 if (stripos($message, $keyword) !== false) {
 return true;
 }
 }
 return false;
}
// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 // Validate CSRF token
 if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
 die("CSRF token validation failed.");
 }
 // Handle text message
 if (isset($_POST['message'])) {
 $message = trim($_POST['message']);
 $reply_to = isset($_POST['reply_to']) ? intval($_POST['reply_to']) : null;
 if (!empty($message)) {
    // Check for inappropriate keywords
    if (containsInappropriateKeywords($message, $inappropriate_keywords)) {
    // Flag the message
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id,
   message, reply_to, is_flagged) VALUES (?, ?, ?, ?, 1)");
    $stmt->execute([$user_id, $recipient_id, $message, $reply_to]);
   
    // Log the flagged message
    $message_id = $pdo->lastInsertId();
    $reason = "Automatically flagged for containing inappropriate content.";
    $stmt = $pdo->prepare("INSERT INTO flagged_messages (message_id,
   flagged_by, reason) VALUES (?, ?, ?)");
    $stmt->execute([$message_id, $user_id, $reason]);
   
    echo "<script>alert('Your message contains inappropriate content and has been
   flagged.');</script>";
    } else {
    // Insert the message without flagging
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id,
   message, reply_to, is_flagged) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$user_id, $recipient_id, $message, $reply_to]);
    }
    }
    }
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    $file_name = basename($_FILES['image']['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
 if (in_array($file_ext, $allowed_extensions)) {
 $file_path = $upload_dir . uniqid() . '_' . $file_name;
 if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
 $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id,
message, image_path) VALUES (?, ?, ?, ?)");
 $stmt->execute([$user_id, $recipient_id, 'Image Message', $file_path]);
 }
 } else {
 echo "<script>alert('Invalid file type. Only JPG, JPEG, PNG, and GIF are
allowed.');</script>";
 }
 }
 // Handle audio upload
 if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
 $upload_dir = 'uploads/';
 $file_name = basename($_FILES['audio']['name']);
 $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
 $allowed_extensions = ['mp3', 'wav', 'ogg'];
 if (in_array($file_ext, $allowed_extensions)) {
 $file_path = $upload_dir . uniqid() . '_' . $file_name;
 if (move_uploaded_file($_FILES['audio']['tmp_name'], $file_path)) {
 $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id,
message, audio_path) VALUES (?, ?, ?, ?)");
 $stmt->execute([$user_id, $recipient_id, 'Audio Message', $file_path]);
 }
} else {
    echo "<script>alert('Invalid file type. Only MP3, WAV, and OGG are
   allowed.');</script>";
    }
    }
    // Redirect to prevent form resubmission
    header("Location: chat.php?user_id=" . $recipient_id);
    exit();
   }
   // Fetch messages between the current user and the recipient
   $stmt = $pdo->prepare("
    SELECT m.*, u.username as sender_username
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
    AND m.is_deleted = 0
    AND m.is_flagged = 0
    ORDER BY m.created_at ASC
   ");
   $stmt->execute([$user_id, $recipient_id, $recipient_id, $user_id]);
   $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
   ?>
   <!DOCTYPE html>
   <html lang="en">
   <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SECURELY - Chat with <?php echo htmlspecialchars($recipient_username);
?></title>
 <script src="https://cdn.tailwindcss.com"></script>
 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
 <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
rel="stylesheet">
</head>
<body class="bg-pink-900 text-white">
 <div class="flex h-screen">
 <!-- Chat Area -->
 <div class="flex-1 flex flex-col">
 <!-- Chat Header -->
 <div class="p-4 border-b border-pink-700">
 <div class="flex items-center justify-between">
 <!-- Back Arrow -->
 <a href="inbox.php" class="p-2 bg-red-400 rounded-lg hover:bg-red-600
transition duration-300">
 <i class="fas fa-arrow-left"></i>
 </a>
 <!-- Recipient Info -->
 <div class="flex items-center space-x-4">
 <img src="<?php echo htmlspecialchars($recipient_profile_picture ??
'uploads/profile_pictures/default.png'); ?>" alt="Profile Picture" class="w-12 h-12 roundedfull">
 <h2 class="text-xl font-bold"> <?php echo
htmlspecialchars($recipient_username); ?></h2>
 </div>
 <!-- Profile Information Icon -->
 <a href="profile_info.php?user_id=<?php echo $recipient_id; ?>" class="p-2 bgred-400 rounded-lg hover:bg-red-600 transition duration-300">
 <i class="fas fa-user-circle"></i>
 </a>
 </div>
 </div>
 <!-- Messages Container -->
 <div class="flex-1 overflow-y-auto p-4" id="messagesContainer">
 <?php foreach ($messages as $message): ?>
 <?php if ($message['is_deleted'] == 0 && $message['is_flagged'] == 0): ?>
 <div class="message mb-4 <?php echo $message['sender_id'] === $user_id ?
'text-right' : 'text-left'; ?>" data-id="<?php echo $message['id']; ?>">
 <div class="inline-block max-w-2/3 bg-pink-700 rounded-lg p-3">
 <?php if (!empty($message['reply_to'])): ?>
 <?php
 $stmt = $pdo->prepare("SELECT message FROM messages WHERE
id = ?");
 $stmt->execute([$message['reply_to']]);
 $replied_message = $stmt->fetch(PDO::FETCH_ASSOC);
 ?>
 <div class="replied-message bg-pink-600 p-2 rounded-lg mb-2">
 <p><?php echo htmlspecialchars($replied_message['message']);
?></p>
 </div>
 <?php endif; ?>
 <?php if (!empty($message['image_path'])): ?>
 <img src="<?php echo htmlspecialchars($message['image_path']); ?>"
alt="Image" class="max-w-full h-auto rounded-lg">
 <?php elseif (!empty($message['audio_path'])): ?>
    <audio controls class="mt-2">
 <source src="<?php echo htmlspecialchars($message['audio_path']);
?>" type="audio/mpeg">
 Your browser does not support the audio element.
 </audio>
 <?php else: ?>
 <p><?php echo htmlspecialchars($message['message']); ?></p>
 <?php endif; ?>
 <small class="text-gray-400 block mt-1">
 <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
 <?php if ($message['sender_id'] === $user_id): ?>
 <button class="unsend-button ml-2 text-red-500 hover:text-red-400"
data-id="<?php echo $message['id']; ?>">
 <i class="fas fa-trash"></i>
 </button>
 <?php else: ?>
 <button class="reply-button ml-2 text-blue-500 hover:text-blue-400"
data-message-id="<?php echo $message['id']; ?>">
 <i class="fas fa-reply"></i>
 </button>
 <?php endif; ?>
 </small>
 </div>
 </div>
 <?php endif; ?>
 <?php endforeach; ?>
 </div>
 <!-- Typing Indicator -->
 <div id="typingIndicator" class="p-2 text-gray-400 italic hidden">
 <?php echo htmlspecialchars($recipient_username); ?> is typing...
 </div>
 <!-- Attachments Container -->
 <div id="attachmentsContainer" class="p-2 border-b border-gray-700 hidden">
 <div id="attachments" class="flex space-x-2"></div>
 </div>
 <!-- Message Input Area -->
 <div class="p-4 border-t border-pink-700">
 <form id="messageForm" method="POST" enctype="multipart/form-data"
class="flex items-center space-x-2">
 <input type="hidden" name="csrf_token" value="<?php echo
$_SESSION['csrf_token']; ?>">
 <input type="hidden" id="reply-to" name="reply_to" value="">
 <input type="text" id="message-input" name="message" placeholder="Type a
message..." class="flex-1 p-2 bg-gray-800 rounded-lg focus:outline-none"
autocomplete="off">
 <label for="imageUpload" class="cursor-pointer text-red-400 hover:text-red600">
 <i class="fas fa-image"></i>
 <input type="file" id="imageUpload" name="image" accept="image/*"
class="hidden">
 </label>
 <label for="audioUpload" class="cursor-pointer text-red-400 hover:text-red600">
 <i class="fas fa-microphone"></i>
 <input type="file" id="audioUpload" name="audio" accept="audio/*"
class="hidden">
 </label>
 <button type="submit" class="p-2 bg-red-400 rounded-lg hover:bg-red-600">
 <i class="fas fa-paper-plane"></i>
 </button>
 </form>
 </div>
 </div>
 </div>
 <!-- JavaScript for Chat Functionality -->
 <script>
 $(document).ready(function() {
 // Scroll to the bottom of the messages container
 $('#messagesContainer').scrollTop($('#messagesContainer')[0].scrollHeight);
 // Handle flagging a message
 $(document).on('click', '.flag-button', function() {
 const id = $(this).data('id');
 if (confirm("Are you sure you want to flag this message as inappropriate?")) {
 $.post('flag_message.php', { id: id }, function(response) {
 alert("Message flagged successfully.");
 });
 }
 });
 // Handle unsend message
 $(document).on('click', '.unsend-button', function() {
 const id = $(this).data('id');
 if (confirm("Are you sure you want to unsend this message?")) {
 unsendMessage(id);
 }
 });
 //handle message
 $(document).on('click', '.reply-button', function() {
 const messageId = $(this).data('id');
 $('#reply-to').val(messageId);
 $('#message-input').focus();
 });
 // Typing indicator
 let typingTimer;
 const typingInterval = 3000; // 3 seconds
 $('#message-input').on('input', function() {
 $.post('typing_status.php', { recipient_id: <?php echo $recipient_id; ?>, is_typing:
true });
 clearTimeout(typingTimer);
 typingTimer = setTimeout(() => {
 $.post('typing_status.php', { recipient_id: <?php echo $recipient_id; ?>,
is_typing: false });
 }, typingInterval);
 });
 // Check for typing status
 setInterval(() => {
 $.get('typing_status.php', { recipient_id: <?php echo $recipient_id; ?> },
function(response) {
 if (response.is_typing) {
 $('#typingIndicator').show();
 } else {
 $('#typingIndicator').hide();
 }
 });
}, 1000);
 // Auto-refresh messages every 5 seconds
 setInterval(fetchMessages, 5000);
 // Fetch messages when the page loads
 fetchMessages();
 });
 // Function to send a message
 async function sendMessage(receiverId, message, imageFile = null, audioFile = null) {
 try {
 const formData = new FormData();
 formData.append('receiver_id', receiverId);
 formData.append('message', message);
 if (imageFile) formData.append('image', imageFile);
 if (audioFile) formData.append('audio', audioFile);
 const response = await fetch('send_messages.php', {
 method: 'POST',
 body: formData,
 });
 if (!response.ok) {
 throw new Error(`HTTP error! Status: ${response.status}`);
 }
 const data = await response.json();
 if (data.status === 'success') {
 document.getElementById('message-input').value = '';
 document.getElementById('imageUpload').value = ''; // Clear the image file input
 document.getElementById('audioUpload').value = ''; // Clear the audio file input
 // Clear the attachments preview
 document.getElementById('attachments').innerHTML = '';
 document.getElementById('attachmentsContainer').classList.add('hidden');
 fetchMessages();
 } else {
 alert('Error: ' + data.message);
 }
 } catch (error) {
 console.error('Error:', error);
 alert('Failed to send message. Please try again.');
 }
 }
 // Add event listener to the send button
 document.getElementById('messageForm').addEventListener('submit', function (e) {
 e.preventDefault();
 const message = document.getElementById('message-input').value;
 const receiverId = <?php echo $recipient_id; ?>;
 const imageFile = document.getElementById('imageUpload').files[0];
 const audioFile = document.getElementById('audioUpload').files[0];
 if (message.trim() || imageFile || audioFile) {
 sendMessage(receiverId, message, imageFile, audioFile);
 } else {
 alert('Please enter a message or upload a file.');
 }
 });
 // Function to fetch messages
 async function fetchMessages() {
 try {
 const response = await fetch(`get_messages.php?user_id=<?php echo
$recipient_id; ?>`);
 if (!response.ok) {
 throw new Error(`HTTP error! Status: ${response.status}`);
 }
 const data = await response.json();
 if (data.status === 'success') {
 const messagesContainer = document.getElementById('messagesContainer');
 messagesContainer.innerHTML = '';
 data.messages.forEach(message => {
 const messageElement = document.createElement('div');
 messageElement.className = `message mb-4 ${message.sender_id ===
<?php echo $user_id; ?> ? 'text-right' : 'text-left'}`;
 messageElement.setAttribute('data-id', message.id);
 const messageContent = document.createElement('div');
 messageContent.className = 'inline-block max-w-2/3 bg-gray-700 roundedlg p-3';
 if (message.image_path) {
 const image = document.createElement('img');
 image.src = message.image_path;
 image.alt = 'Image';
 image.className = 'max-w-full h-auto rounded-lg';
 messageContent.appendChild(image);
} else if (message.audio_path) {
 const audio = document.createElement('audio');
 audio.controls = true;
 const source = document.createElement('source');
 source.src = message.audio_path;
 source.type = 'audio/mpeg';
 audio.appendChild(source);
 messageContent.appendChild(audio);
 } else {
 const text = document.createElement('p');
 text.textContent = message.message;
 messageContent.appendChild(text);
 }
 const timestamp = document.createElement('small');
 timestamp.className = 'text-gray-400 block mt-1';
 timestamp.textContent = new Date(message.created_at).toLocaleString();
 if (message.sender_id !== <?php echo $user_id; ?>) {
 const flagButton = document.createElement('button');
 flagButton.className = 'flag-button ml-2 text-red-500 hover:text-red-400';
 flagButton.innerHTML = '<i class="fas fa-flag"></i>';
 flagButton.dataset.messageId = message.id;
 flagButton.addEventListener('click', () => flagMessage(message.id));
 timestamp.appendChild(flagButton);
 }
 if (message.sender_id === <?php echo $user_id; ?>) {
 const unsendButton = document.createElement('button');
 unsendButton.className = 'unsend-button ml-2 text-red-500 hover:textred-400';
 unsendButton.innerHTML = '<i class="fas fa-trash"></i>';
 unsendButton.dataset.messageId = message.id;
 unsendButton.addEventListener('click', () => unsendMessage(message.id));
 timestamp.appendChild(unsendButton);
 }
 messageContent.appendChild(timestamp);
 messageElement.appendChild(messageContent);
 messagesContainer.appendChild(messageElement);
 });
 messagesContainer.scrollTop = messagesContainer.scrollHeight;
 } else {
 alert('Error: ' + data.message);
 }
 } catch (error) {
 console.error('Error:', error);
 alert('Failed to fetch messages. Please try again.');
 }
 }
 // Function to flag a message
 async function flagMessage(id) {
 const reason = prompt("Please enter a reason for flagging this message:");
 if (!reason) {
 alert("You must provide a reason to flag the message.");
 return;
 }
 try {
 const response = await fetch('flag_message.php', {
 method: 'POST',
 headers: {
 'Content-Type': 'application/json',
 },
 body: JSON.stringify({ id: id, reason: reason }),
 });
 const data = await response.json();
 if (data.status === 'success') {
 alert('Message flagged successfully!');
 } else {
 alert('Error: ' + data.message);
 }
 } catch (error) {
 console.error('Error:', error);
 alert('Failed to flag message. Please try again.');
 }
 }
 // Function to unsend a message
 async function unsendMessage(id) {
 if (!confirm("Are you sure you want to unsend this message?")) {
 return; // Exit if the user cancels the confirmation
 }
 try {
 const response = await fetch('unsend_message.php', {
 method: 'POST',
 headers: {
 'Content-Type': 'application/json',
 },
 body: JSON.stringify({ id: id }),
});
 // Check if the response is OK
 if (!response.ok) {
 throw new Error(`HTTP error! Status: ${response.status}`);
 }
 // Parse the response as JSON
 const data = await response.json();
 if (data.status === 'success') {
 alert('Message unsent successfully!');
 removeMessageFromUI(id); // Remove the message from the UI
 } else {
 alert('Error: ' + data.message);
 }
 } catch (error) {
 console.error('Error:', error);
 alert('Failed to unsend message. Please try again.');
 }
 }
 // Function to remove the message from the UI
 function removeMessageFromUI(messageId) {
 const messageElement = document.querySelector(`.message[dataid="${messageId}"]`);
 if (messageElement) {
 messageElement.remove(); // Remove the message element from the DOM
 }
 }
 </script>
</body>
</html>