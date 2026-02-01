<?php 
  session_start();
  if(isset($_SESSION['unique_id'])){
    header("location: users.php");
  }
?>

<?php include_once "header.php"; ?>
<body>
  <div class="wrapper">
    <section class="form login">
      <header>Appli messagerie
        <img src="startech.jpg" alt="">
      </header>
      <form action="#" method="POST" enctype="multipart/form-data" autocomplete="off">
        <div class="error-text"></div>
        <div class="field input">
          <label>Email Address</label>
          <input type="text" name="email" placeholder="Entrer votre email" required>
        </div>
        <div class="field input">
          <label>Password</label>
          <input type="password" name="password" placeholder="Entrer votre mot de pass" required>
          <i class="fas fa-eye"></i>
          
        </div>
        <div>
          <a href="request_code.php">mot de passe oublier</a>
        </div>
        <div class="field button">
          <input type="submit" name="submit" value="Continue to Chat">
        </div>
      </form>
      <div class="link">avez-vous un compte? <a href="index.php">s'inscrire</a></div>
    </section>
  </div>
  
  <script src="javascript/pass-show-hide.js"></script>
  <script src="javascript/login.js"></script>
<style>
  a{
    color:white;
    padding-top:15px;

}
img{
  height: 140px;
  width: 140px;
  border-radius:50px;
}

</style>
</body>

</html>
