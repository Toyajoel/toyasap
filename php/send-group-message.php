<?php
session_start();
include_once "config.php"; // Assurez-vous que le chemin est correct

if (!isset($_SESSION['unique_id'])) {
    die("Utilisateur non connecté.");
}

if (!isset($_POST['group_id'])) {
    die("ID de groupe manquant.");
}

$group_id = mysqli_real_escape_string($conn, $_POST['group_id']);
$outgoing_id = $_SESSION['unique_id'];

// Vérifier si un fichier est envoyé
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file_name = $_FILES['file']['name'];
    $file_tmp = $_FILES['file']['tmp_name'];
    $file_type = $_FILES['file']['type'];
    $file_size = $_FILES['file']['size'];

    // Vérifier la taille du fichier (par exemple, 5 Mo maximum)
    $max_file_size = 5 * 1024 * 1024; // 5 Mo
    if ($file_size > $max_file_size) {
        die("Le fichier est trop volumineux. Taille maximale autorisée : 5 Mo.");
    }

    // Définir le dossier de destination
    $upload_folder = "uploads/"; // Chemin relatif à la racine du projet

    // Vérifiez si le dossier d'upload existe
    if (!is_dir($upload_folder)) {
        die("Le dossier d'upload n'existe pas.");
    }

    // Générer un nom de fichier unique
    $unique_file_name = uniqid() . "_" . basename($file_name);
    $file_path = $upload_folder . $unique_file_name;

    // Déplacer le fichier uploadé vers le dossier de destination
    if (move_uploaded_file($file_tmp, $file_path)) {
        // Déterminer le type de message en fonction du type de fichier
        $msg_type = (strpos($file_type, 'image') !== false) ? 'image' : 'file';

        // Enregistrer le fichier dans la base de données
        $sql = "INSERT INTO messages (group_id, outgoing_msg_id, msg, msg_type, file_name, date) 
                VALUES (?, ?, '', ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iiss', $group_id, $outgoing_id, $msg_type, $unique_file_name);
        
        if (mysqli_stmt_execute($stmt)) {
            // Récupérer le nom de l'utilisateur pour l'affichage
            $user_sql = mysqli_query($conn, "SELECT fname, lname, img FROM users WHERE unique_id = '$outgoing_id'");
            
            if ($user_sql && mysqli_num_rows($user_sql) > 0) {
                $user = mysqli_fetch_assoc($user_sql);
                $sender_name = htmlspecialchars($user['fname'] . ' ' . $user['lname']);
                $message_date = date('d/m/Y H:i', time());

                // Retourner le message formaté
                if ($msg_type === 'image') {
                    echo '<div class="message right">
                            <img src="' . htmlspecialchars($file_path) . '" alt="Image envoyée" class="chat-image">
                            <small class="timestamp">' . $message_date . '</small>
                          </div>';
                } else {
                    echo '<div class="message right">
                            <a href="download.php?file=' . urlencode($unique_file_name) . '" download="' . htmlspecialchars($file_name) . '" class="file-link">
                                <i class="fas fa-file-download"></i> Télécharger le fichier : ' . htmlspecialchars($file_name) . '
                            </a>
                            <small class="timestamp">' . $message_date . '</small>
                          </div>';
                }
            } else {
                echo "Erreur lors de la récupération des informations de l'utilisateur.";
            }
        } else {
            echo "Erreur lors de l'enregistrement du fichier dans la base de données : " . mysqli_error($conn);
        }
    } else {
        echo "Erreur lors de l'upload du fichier : " . $_FILES['file']['error'];
    }
} elseif (isset($_POST['message'])) {
    // Envoyer un message texte
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    // Insertion du message dans la base de données
    $sql = "INSERT INTO messages (group_id, outgoing_msg_id, msg, msg_type, date) 
            VALUES (?, ?, ?, 'text', NOW())";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iis', $group_id, $outgoing_id, $message);
    
    if (mysqli_stmt_execute($stmt)) {
        // Récupérer le nom de l'utilisateur pour l'affichage
        $user_sql = mysqli_query($conn, "SELECT fname, lname, img FROM users WHERE unique_id = '$outgoing_id'");
        
        if ($user_sql && mysqli_num_rows($user_sql) > 0) {
            $user = mysqli_fetch_assoc($user_sql);
            $sender_name = htmlspecialchars($user['fname'] . ' ' . $user['lname']);
            $message_date = date('d/m/Y H:i', time());
            // Retourner le message formaté
            echo '<div class="message right">
                    <strong>' . $sender_name . ':</strong> ' . htmlspecialchars($message) . '<br>
                    <small class="timestamp">' . $message_date . '</small>
                  </div>';
        } else {
            echo "Erreur lors de la récupération des informations de l'utilisateur.";
        }
    } else {
        echo "Erreur lors de l'envoi du message : " . mysqli_error($conn);
    }
} else {
    echo "Aucun message ou fichier reçu.";
}
?>