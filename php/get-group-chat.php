<?php
session_start();
include_once "config.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_POST['group_id'])) {
    die(json_encode(['status' => 'error', 'message' => 'ID de groupe non spécifié']));
}

$group_id = mysqli_real_escape_string($conn, $_POST['group_id']);
$current_user_id = $_SESSION['unique_id'] ?? null;

if (!$current_user_id) {
    die(json_encode(['status' => 'error', 'message' => 'Utilisateur non authentifié']));
}

// Récupérer les messages du groupe avec une seule requête
$sql = "SELECT m.*, u.fname, u.lname, u.img
        FROM messages m
        LEFT JOIN users u ON m.outgoing_msg_id = u.unique_id
        WHERE m.group_id = '$group_id'
        ORDER BY m.date ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die(json_encode(['status' => 'error', 'message' => 'Erreur dans la requête : ' . mysqli_error($conn)]));
}

if (mysqli_num_rows($result) == 0) {
    echo '<div class="message">Aucun message dans ce groupe.</div>';
    exit;
}

// Chemin de base pour les fichiers uploadés
$base_upload_path = 'php/uploads/';
$voice_upload_path = 'php/uploads/voice_messages/';

while ($message = mysqli_fetch_assoc($result)) {
    $sender_id = $message['outgoing_msg_id'];

    // Données de l'expéditeur
    $sender_name = htmlspecialchars(trim($message['fname'] . ' ' . $message['lname']));
    $sender_photo = !empty($message['img']) 
        ? 'php/images/' . htmlspecialchars($message['img']) 
        : 'php/images/default-avatar.png';

    // Formatage des dates
    $message_time = date('H:i', strtotime($message['date']));
    $message_date = date('d/m/Y', strtotime($message['date']));

    $is_outgoing = ($sender_id === $current_user_id);
    $message_class = $is_outgoing ? 'outgoing' : 'incoming';

    // Début du message
    echo '<div class="chat ' . $message_class . '">';

    if (!$is_outgoing) {
        echo '<div class="user-info">
                <img src="' . $sender_photo . '" alt="Photo de ' . $sender_name . '" class="user-photo">
                <span class="user-name">' . $sender_name . '</span>
              </div>';
    }

    echo '<div class="details">';

    // Gestion des types de messages
    switch ($message['msg_type']) {
        case 'audio':
            $audio_file = htmlspecialchars($message['file_name']);
            $audio_path = $voice_upload_path . $audio_file;

            // Vérification de l'existence du fichier
            if (!file_exists($audio_path)) {
                echo '<p class="error">Fichier audio introuvable</p>';
                break;
            }

            // Détection du type MIME
            $file_ext = pathinfo($audio_file, PATHINFO_EXTENSION);
            $mime_type = getAudioMimeType($file_ext);

            echo '<div class="audio-message">
                    <audio controls preload="metadata" style="margin-right: 10px;">
                        <source src="' . $audio_path . '" type="' . $mime_type . '">
                        Votre navigateur ne supporte pas l\'élément audio.
                    </audio>
                    <a href="' . $audio_path . '" download class="download-audio" title="Télécharger">
                        <i class="fas fa-download"></i>
                    </a>
                  </div>';
            break;

        case 'file':
            $file_name = htmlspecialchars(basename($message['file_name']));
            $file_path = $base_upload_path . $file_name;

            echo '<a href="' . $file_path . '" download="' . $file_name . '" class="file-message">
                    <i class="fas fa-file-download"></i> ' . $file_name . '
                  </a>';
            break;

        case 'image':
            $image_file = htmlspecialchars($message['file_name']);
            $image_path = $base_upload_path . $image_file;

            echo '<div class="image-message">
                    <img src="' . $image_path . '" alt="Image envoyée" loading="lazy">
                    <a href="' . $image_path . '" download class="download-image" title="Télécharger">
                        <i class="fas fa-download"></i>
                    </a>
                  </div>';
            break;

        default:
            // Message texte
            echo '<p>' . nl2br(htmlspecialchars($message['msg'])) . '
                <span class="timestamp">' . $message_time . '</span>
                </p>';
            break;
    }

    echo '<small class="timestamp">' . $message_date . '</small>';
    echo '</div></div>'; // Fermeture des div details et chat
}

/**
 * Détermine le type MIME en fonction de l'extension du fichier audio
 */
function getAudioMimeType($extension) {
    $types = [
        'webm' => 'audio/webm',
        'mp3'  => 'audio/mpeg',
        'ogg'  => 'audio/ogg',
        'wav'  => 'audio/wav',
        'mp4'  => 'audio/mp4',
        'm4a'  => 'audio/mp4'
    ];
    
    return $types[strtolower($extension)] ?? 'audio/webm';
}
?>