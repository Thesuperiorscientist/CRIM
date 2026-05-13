<?php
include("connect.php");

$usernameError = $emailError = $passwordError = $confirmedPasswordError = $loginError = "";

if (isset($_POST["register_button"])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmed_password = $_POST['confirmed_password'];


    if (empty($username)) {
        $usernameError = 'Name is required';
    }
    if (empty($email)) {
        $emailError = 'Email is required';
    }
    if (empty($password)) {
        $passwordError = 'Password is required';
    }
    if (empty($confirmed_password)) {
        $confirmedPasswordError = 'Confirmation is required';
    }
    if ($confirmed_password !== $password) {
        $confirmedPasswordError = 'Passwords do not match';
    }

    $checkEmail = mysqli_query($dbconnection, "SELECT email FROM users WHERE email = '$email'");
    if (mysqli_num_rows($checkEmail) > 0) {
        $emailError = 'Email already registered';
    }

    if (empty($usernameError) && empty($emailError) && empty($passwordError) && empty($confirmedPasswordError)) {
        $encryptedPassword = md5($password);
        
        $stmt = $dbconnection->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $encryptedPassword);
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            session_start();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['username'] = $username;
            
            header('Location: signuplogin.php?registration=success');
            exit();
        } else {
            die('Error: ' . mysqli_error($dbconnection));
        }
        $stmt->close();
    }
}

if (isset($_GET['registration']) && $_GET['registration'] === 'success') {
    echo "<script>alert('Registration Successful');</script>";
}

if (isset($_POST["login_button"])) {
    $email = trim($_POST["email"]);
    $password = md5(trim($_POST["password"]));
    
    $stmt = $dbconnection->prepare("SELECT user_id, username, email, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if ($password === $user['password']) {
            session_start();
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['username'] = $user['username'];
            
            header('Location: dashboard.php');
            exit();
        } else {
            $loginError = "Invalid email or password";
        }
    } else {
        $loginError = "Invalid email or password";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>AIU CRIM Auth</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Rajdhani:wght@500&display=swap');

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Rajdhani', sans-serif;
    }

    html, body {
      width: 100%;
      min-height: 100vh;
      background: linear-gradient(to right, royalblue , limegreen);
      display: flex;
      justify-content: center;
      padding-top: 40px;
    }

    .card {
      width: 1100px;
      height: 600px; 
      position: relative;
      transform-style: preserve-3d;
      transition: transform 0.8s ease-in-out;
      perspective: 1000px;
    }

    .card.flipped {
      transform: rotateY(180deg);
    }

    .face {
      position: absolute;
      width: 100%;
      height: 100%;
      backface-visibility: hidden;
      background: #f7f9fb;
      border-radius: 16px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
      color: #333;
      border: 1px solid #e0e6ed;
      display: flex;
      overflow: hidden;
    }

    .back {
      transform: rotateY(180deg);
    }

    .image-side {
      flex: 1;
      background-size: cover;
      background-position: center;
    }

    .form-side {
      flex: 1;
      padding: 40px 30px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    h1, h2 {
      text-align: center;
      color: #007a7a;
      margin-bottom: 20px;
    }

    .input-box {
      margin-bottom: 20px;
    }

    input {
      width: 100%;
      padding: 12px;
      font-size: 15px;
      background: #fff;
      border: 1px solid #dbe4ea;
      border-radius: 6px;
      color: #333;
      transition: box-shadow 0.3s ease;
    }

    input:focus {
      outline: none;
      border-color: #00b7b7;
      box-shadow: 0 0 6px rgba(0, 183, 183, 0.2);
    }

    button, .input-box.button input {
      background: linear-gradient(to right, #00c6c6, #007a7a);
      color: #fff;
      font-weight: bold;
      text-transform: uppercase;
      padding: 12px;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      width: 100%;
      box-shadow: 0 4px 12px rgba(0, 183, 183, 0.2);
      transition: all 0.3s ease;
    }

    button:hover, .input-box.button input:hover {
      transform: translateY(-1px);
      box-shadow: 0 8px 18px rgba(0, 183, 183, 0.25);
    }

    .text {
      text-align: center;
      font-size: 14px;
      color: #555;
    }

    .text a {
      color: #007a7a;
      font-weight: bold;
      text-decoration: none;
      cursor: pointer;
    }

    .text a:hover {
      text-decoration: underline;
    }

    .error-text, .error {
      color: #d9534f;
      font-size: 13px;
      text-align: center;
      margin: 5px 0;
    }

    form {
      display: flex;
      flex-direction: column;
    }

    @media (max-width: 900px) {
      .card {
        width: 90%;
        height: auto;
      }

      .face {
        flex-direction: column;
      }

      .image-side {
        height: 200px;
      }
    }
  </style>
</head>
<body>
  <div class="card" id="card">
    <!-- Login Form -->
    <div class="face front">
      <div class="image-side" style="background-image: url('./bgimgs/loginimg.jpg');"></div>
      <div class="form-side">
        <form action="signuplogin.php" method="POST">
          <?php if ($loginError): ?>
            <div class="error"><?php echo $loginError; ?></div>
          <?php endif; ?>
          <h1>Welcome Back</h1>
          <div class="input-box">
            <input type="text" name="username" placeholder="Username" required>
          </div>
          <div class="input-box">
            <input type="email" name="email" placeholder="Email" required>
          </div>
          <div class="input-box">
            <input type="password" name="password" placeholder="Password" required>
          </div>
          <div class="input-box button">
            <input type="submit" name="login_button" value="Login">
          </div>
          <div class="text">Don't have an account? <a onclick="flipCard()">Register</a></div>
        </form>
      </div>
    </div>

    <!-- Sign Up form -->
    <div class="face back">
      <div class="form-side">
        <form action="signuplogin.php" method="POST">
          <h2>Register</h2>
          <div class="input-box">
            <input type="text" name="username" placeholder="Your Name" required>
            <span class="error-text"><?php echo $usernameError; ?></span>
          </div>
          <div class="input-box">
            <input type="email" name="email" placeholder="Your Email" required>
            <span class="error-text"><?php echo $emailError; ?></span>
          </div>
          <div class="input-box">
            <input type="password" name="password" placeholder="Create Password" required>
            <span class="error-text"><?php echo $passwordError; ?></span>
          </div>
          <div class="input-box">
            <input type="password" name="confirmed_password" placeholder="Confirm Password" required>
            <span class="error-text"><?php echo $confirmedPasswordError; ?></span>
          </div>
          <div class="input-box button">
            <input type="submit" name="register_button" value="Register">
          </div>
          <div class="text">Already have an account? <a onclick="flipCard()">Login</a></div>
        </form>
      </div>
      <div class="image-side" style="background-image: url('./bgimgs/signupimg.jpg');"></div>
    </div>
  </div>

  <script>
    const card = document.getElementById('card');
    function flipCard() {
      card.classList.toggle('flipped');
    }
  </script>
</body>
</html>