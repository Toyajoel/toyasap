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

// Vérifier si un fichier audio est envoyé
if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
    $file_name = $_FILES['audio']['name'];
    $file_tmp = $_FILES['audio']['tmp_name'];
    $file_type = $_FILES['audio']['type'];
    $file_size = $_FILES['audio']['size'];

    // Vérifier la taille du fichier (par exemple, 5 Mo maximum)
    $max_file_size = 5 * 1024 * 1024; // 5 Mo
    if ($file_size > $max_file_size) {
        die("Le fichier est trop volumineux. Taille maximale autorisée : 5 Mo.");
    }

    // Définir le dossier de destination
    $upload_folder = "php/uploads/voice_messages/"; // Chemin relatif à la racine du projet

    // Vérifiez si le dossier d'upload existe
    if (!is_dir($upload_folder)) {
        mkdir($upload_folder, 0755, true); // Créez le dossier si nécessaire
    }

    // Générer un nom de fichier unique
    $unique_file_name = uniqid() . "_" . basename($file_name);
    $file_path = $upload_folder . $unique_file_name;

    // Déplacer le fichier uploadé vers le dossier de destination
    if (move_uploaded_file($file_tmp, $file_path)) {
        // Enregistrer le fichier dans la base de données
        $sql = "INSERT INTO messages (group_id, outgoing_msg_id, msg, msg_type, file_name, date) 
                VALUES (?, ?, '', 'audio', ?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iis', $group_id, $outgoing_id, $unique_file_name);
        
        if (mysqli_stmt_execute($stmt)) {
            // Récupérer le nom de l'utilisateur pour l'affichage
            $user_sql = mysqli_query($conn, "SELECT fname, lname, img FROM users WHERE unique_id = '$outgoing_id'");
            
            if ($user_sql && mysqli_num_rows($user_sql) > 0) {
                $user = mysqli_fetch_assoc($user_sql);
                $sender_name = htmlspecialchars($user['fname'] . ' ' . $user['lname']);
                $message_date = date('d/m/Y H:i', time());

                // Retourner le message audio formaté
                echo '<div class="message right">
                        <audio controls>
                            <source src="' . htmlspecialchars($file_path) . '" type="' . $file_type . '">
                            Votre navigateur ne supporte pas l\'élément audio.
                        </audio>
                        <small class="timestamp">' . $message_date . '</small>
                      </div>';
            } else {
                echo "Erreur lors de la récupération des informations de l'utilisateur.";
            }
        } else {
            echo "Erreur lors de l'enregistrement du fichier dans la base de données : " . mysqli_error($conn);
        }
    } else {
        echo "Erreur lors de l'upload du fichier : " . $_FILES['audio']['error'];
    }
} else {
    echo "Aucun fichier audio reçu.";
}
?>