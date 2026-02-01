<?php 
session_start();
include_once "php/config.php";
if (!isset($_SESSION['unique_id'])) {
    header("location: login.php");
}
?>
<?php include_once "header.php"; ?>
<body>
  <div class="wrapper">
    <section class="chat-area">
      <header>
      <a href="users.php" class="back-icon"><i class="fas fa-arrow-left"></i></a>
        <?php 
          $group_id = null; // Initialiser le group_id
          if (isset($_GET['group_id']) && is_numeric($_GET['group_id'])) {
              $group_id = mysqli_real_escape_string($conn, $_GET['group_id']);
              
              // Requête pour récupérer les informations du groupe
              $query = "SELECT * FROM groupes WHERE group_id = {$group_id}";
              $sql = mysqli_query($conn, $query);
              
              // Vérifiez si la requête a réussi
              if (!$sql) {
                  die("Erreur dans la requête : " . mysqli_error($conn));
              }

              if (mysqli_num_rows($sql) > 0) {
                  $row = mysqli_fetch_assoc($sql);
                  if (isset($row['nom_groupe']) && isset($row['avatar'])) {
                      // Afficher le nom du groupe et l'avatar
                      echo '<img src="' . htmlspecialchars($row['avatar']) . '" alt="Avatar du groupe" style="width: 50px; height: 50px;">';
                      echo '<span>' . htmlspecialchars($row['nom_groupe']) . '</span>';
                  } else {
                      echo "Le champ 'nom_groupe' ou 'avatar' est manquant.";
                  }
              } else {
                  echo "Aucun groupe trouvé avec l'ID : {$group_id}.";
              }
          } else {
              die("ID de groupe non valide.");
          }
        ?>
        
        <div class="discussion-title">
          <h4>Discussion de groupe</h4>
        </div>
      </header>
      <div class="chat-box" id="messageList">
        <!-- Les messages apparaîtront ici -->
      </div>
      <form id="messageForm" class="typing-area" enctype="multipart/form-data">
    <input type="hidden" name="group_id" value="<?php echo $group_id; ?>">

    <!-- Bouton fichier -->
    <button type="button" class="file-btn" id="fileButton"><i class="fas fa-paperclip"></i></button>
    <div class="file-options" style="display: none;">
        <button type="button" id="documentButton">Document</button>
        <button type="button" id="photoButton">Photo</button>
        <input type="file" id="fileInput" name="file" style="display: none;" />
    </div>

    <!-- Champ message -->
    <input type="text" name="message" class="input-field" id="messageInput" placeholder="Taper un message ici..." autocomplete="off">
    
    <!-- Bouton envoi -->
    <button type="submit"><i class="fab fa-telegram-plane"></i></button>
    
    <!-- Enregistrement vocal -->
    <button type="button" id="voiceButton"><i class="fas fa-microphone"></i></button>
    
    <!-- Interface enregistrement vocal -->
    <div id="voiceRecorder" style="display: none;">
        <div class="recorder-controls">
            <button type="button" id="cancelButton"><i class="fas fa-trash"></i></button>
            <button type="button" id="pauseButton"><i class="fas fa-pause"></i></button>
            <span id="timer">00:00</span>
            <button type="button" id="sendButton"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    
    <!-- Prévisualisation audio -->
    <audio id="audioPlayback" controls style="display: none;"></audio>
</form>

    </section>
  </div>

  <script src="javascript/group-chat.js"></script> <!-- Fichier JS pour la logique de groupe -->
  <script src="javascript/audio.js"></script>

</body>
</html>