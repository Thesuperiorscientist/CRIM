<?php
session_start();
include("connect.php");

$emailError = $subjectError = $messageError = "";


$isLoggedIn = isset($_SESSION['user_id']);

$userAvatar = $isLoggedIn && isset($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : './default_avatar.png';
if ($isLoggedIn) {
    $user_id = $_SESSION['user_id'];
    $user_query = mysqli_query($dbconnection, "SELECT username, profile_picture FROM users WHERE user_id = '$user_id'");
    if ($row = mysqli_fetch_assoc($user_query)) {
        if (!empty($row['username'])) {
            $userName = $row['username'];
            $_SESSION['user_name'] = $userName; 
        }
        if (!empty($row['profile_picture']) && file_exists($row['profile_picture'])) {
            $userAvatar = $row['profile_picture'];
            $_SESSION['user_avatar'] = $userAvatar; 
        }
    }
}
if (isset($_POST["sendmsg"])) {
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    if (empty($email)) $emailError = 'Email is required';
    if (empty($subject)) $subjectError = 'Subject is required';
    if (empty($message)) $messageError = 'Message is required';
    
    if (!$emailError && !$subjectError && !$messageError) {
        
        $query = "INSERT INTO contact(email, subject, message, created_at) VALUES('$email', '$subject','$message', NOW())";
        
        $result = mysqli_query($dbconnection, $query);

        if ($result) {
            echo "<script>alert('You have successfully sent a message, Thank you for your suggestion and response to us.');</script>";
        } else {
            die('Error: ' . mysqli_error($dbconnection));
        }
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: mainpage.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>CRIM</title>
    <script src='https://kit.fontawesome.com/a076d05399' crossorigin='anonymous'></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            list-style: none;
            text-decoration: none;
            scroll-behavior: smooth;
        }

        :root {
            --lime-green: #32CD32;
            --royal-blue: #0077B6;
            --aquatic-blue: #00BFFF;
            --white: #FFFFFF;
            --dark-bg: #000000;
            --text-color: #000000;
            --light-text-color: #FFFFFF;
        }

        body {
            background: var(--white);
            min-height: 100vh;
            color: var(--text-color);
            overflow-x: hidden;
        }

        .logo img{
            height: 40px; 
            width: auto;
            margin-right: 10px;
            display: block;
        }

        .header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 80px;
            padding: 10px 5%;
            background: linear-gradient(135deg, var(--royal-blue), var(--lime-green));
            position: sticky;
            top: 0;
            z-index: 999;
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .logo {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            color: var(--light-text-color);
        }

        .logo i {
            margin-right: 10px;
        }

        .navbar {
            display: flex;
            gap: 1rem;
        }

        .navbar a {
            color: var(--light-text-color);
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            padding: 10px;
            position: relative;
        }

        .navbar a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -5px;
            width: 0;
            height: 2px;
            background-color: var(--white);
            transition: width 0.3s;
        }

        .navbar a:hover::after {
            width: 100%;
        }

        .btnsignup {
            position: relative;
            padding: 8px 16px;
            background-color: var(--white);
            color: var(--royal-blue);
            border: none;
            font-weight: bold;
            border-radius: 20px;
            cursor: pointer;
            transition: background 0.3s, color 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            font-size: 0.9rem;
        }
        
        .btnsignup::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 2px solid var(--royal-blue);
            transform: translate(6px, 6px);
            z-index: -1;
            border-radius: 20px;
            transition: transform 0.3s ease;
        }
        
        .btnsignup:hover {
            background-color: var(--royal-blue);
            color: white;
            box-shadow: inset 0 0 0 50px transparent;
            transition: 0.5s;
        }

        .btnsignup:hover::before {
            transform: translate(0, 0);
        }

        .menu-toggle {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: var(--light-text-color);
        }

        .heading {
            max-width: 960px;
            margin: 40px auto 20px auto;
            font-size: 1.8rem;
            text-transform: uppercase;
            border-bottom: 3px solid var(--royal-blue);
            text-align: center;
            color: var(--dark-bg);
            padding-bottom: 10px;
            letter-spacing: 1px;
        }

        .bgimg {
            position: relative;
            width: 100%;
            height: 90vh;
            min-height: 500px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background-color: var(--white);
            padding-top: 20px;
        }

        .bgimg img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
            opacity: 0.7;
            will-change: transform, filter;
            transition: transform 0.1s linear, filter 0.1s linear;
            transform-origin: center center;
        }

        .bgimg .text {
            position: relative;
            z-index: 3;
            font-size: 1.8rem;
            color: white;
            font-weight: bold;
            text-align: center;
            padding: 0 20px;
            margin-bottom: 100px;
            line-height: 1.3;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
        }

        .bgimg .btnstt,
        .bgimg .btnstd {
            position: relative;
            z-index: 3;
            font-size: 1rem;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            border-width: 2px;
            border-style: solid;
            cursor: pointer;
            margin: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
        }

        .bgimg .btnstt {
            background: var(--white);
            color: var(--royal-blue);
            border-color: var(--royal-blue);
        }

        .bgimg .btnstt:hover {
            background-color: var(--royal-blue);
            color: var(--white);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-3px);
        }

        .bgimg .btnstd{
            background-color: var(--lime-green);
            color: var(--white);
            border-color: var(--lime-green);
        }

        .bgimg .btnstd:hover {
            background-color: var(--royal-blue);
            color: var(--white);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transform: translateY(-3px);
        }

        #particles-about,
        #particles-models {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
        }

        .about-us-section,
        .models-section {
            position: relative; 
            z-index: 1;
        }

        .about-us-content,
        .models-wrapper {
            position: relative;
            z-index: 2; 
        }
        
        .about-us-section {
            padding: 3rem 1rem;
            background: linear-gradient(135deg, #f9f9ff 0%, #f0f4ff 100%);
            position: relative;
            overflow: hidden;
        }

        .mission-statement {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            font-size: 1rem;
            line-height: 1.6;
            color: #444;
            border-left: 4px solid var(--royal-blue);
        }

        .vision-mission {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-bottom: 30px;
        }

        .vm-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            position: relative;
            overflow: hidden;
        }

        .vm-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--royal-blue), var(--lime-green));
        }

        .vm-icon {
            font-size: 2rem;
            color: var(--royal-blue);
            margin-bottom: 15px;
        }

        .vm-card h3 {
            color: var(--royal-blue);
            margin-bottom: 15px;
            font-size: 1.3rem;
        }

        .vm-card p, .vm-card li {
            color: #555;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .vm-card ul {
            padding-left: 20px;
        }

        .vm-card li {
            margin-bottom: 8px;
        }

        .strategic-pillars {
            margin-bottom: 30px;
        }

        .strategic-pillars h3 {
            color: var(--royal-blue);
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
            position: relative;
            padding-bottom: 10px;
        }

        .strategic-pillars h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, var(--royal-blue), var(--lime-green));
        }

        .pillars-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .pillar-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .pillar-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 119, 182, 0.1);
        }

        .pillar-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .pillar-header i {
            font-size: 1.8rem;
            color: var(--royal-blue);
            margin-right: 10px;
        }

        .pillar-header h4 {
            color: var(--royal-blue);
            font-size: 1.2rem;
            margin: 0;
        }

        .pillar-card p {
            color: #555;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .our-values {
            margin-bottom: 20px;
        }

        .our-values h3 {
            color: var(--royal-blue);
            font-size: 1.5rem;
            margin-bottom: 20px;
            text-align: center;
            position: relative;
            padding-bottom: 10px;
        }

        .our-values h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, var(--royal-blue), var(--lime-green));
        }

        .values-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .value-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .value-item:hover {
            transform: translateY(-10px);
        }

        .value-item i {
            font-size: 2rem;
            color: var(--royal-blue);
            margin-bottom: 10px;
            display: inline-block;
        }

        .value-item h4 {
            color: var(--royal-blue);
            margin-bottom: 8px;
            font-size: 1.1rem;
        }

        .value-item p {
            color: #555;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        
        .contact {
            max-width: 100%;
            margin: 40px auto;
            text-align: center;
            background: linear-gradient(to right, #4169e1, lime);
            color: white;
            padding: 30px 20px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }
        
        .contact h3 {
            color: var(--dark-bg);
        }

        .contact input.txt {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: var(--white);
            color: var(--dark-bg);
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s ease;
        }
            
        .contact input.txt:focus {
            border-color: var(--royal-blue);
        }

        .contact input.txt::placeholder {
            color: #aaa;
        }
            
        .contact input.snd {
            padding: 10px 25px;
            background: var(--royal-blue);
            color: var(--white);
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.3s ease;
            display: block;
            margin: 0 auto;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
        }
            
        .contact input.snd:hover {
            background: var(--lime-green);
            transform: translateY(-2px);
        }
            
        .follow {
            margin: 40px 0 0;
            background: linear-gradient(to right, var(--royal-blue), var(--lime-green));
            padding: 20px 5%;
            color: var(--light-text-color);
            font-weight: bold;
            text-align: center;
        }
            
        .follow-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }
            
        .follow-wrapper h3,
        .follow-wrapper p {
            margin: 0;
        }
            
        .socialcontact {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }
            
        .socialcontact #facebook{
            background-color: var(--white);
            color: var(--royal-blue);
            font-size: 1.5rem;
            padding: 8px;
            border-radius: 10%;
            transition: 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .socialcontact #facebook:hover{
            background-color: #00BFFF;
            color: white;
        }
            
        .socialcontact #instagram{
            background-color: var(--white);
            color: var(--royal-blue);
            font-size: 1.5rem;
            padding: 8px;
            border-radius: 10%;
            transition: 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .socialcontact #instagram:hover{
            background-color: #dd2a7b;
            color: white;
        }

        .socialcontact #linkedin{
            background-color: var(--white);
            color: var(--royal-blue);
            font-size: 1.5rem;
            padding: 8px;
            border-radius: 10%;
            transition: 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .socialcontact #linkedin:hover{
            background-color: royalblue;
            color: white;
        }

        .socialcontact a {
            transition: transform 0.3s ease;
        }

        .socialcontact a:hover {
            animation: bounce 0.5s;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .footer {
            background: var(--dark-bg);
            text-align: center;
            padding: 15px;
            font-weight: 400;
            color: var(--white);
            font-size: 0.8rem;
        }

        
        .models-section {
            min-height: auto;
            background: var(--white);
            color: var(--text-color);
            display: flex;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .models-wrapper {
            display: flex;
            flex-direction: column;
            gap: 30px;
            align-items: center;
            justify-content: center;
            width: 100%;
        }
        
        .models-heading {
            text-align: center;
        }

        .models-heading h2 {
            margin: 0;
            font-size: 1.8rem;
            color: var(--royal-blue);
            padding-bottom: 10px;
            max-width: 100%;
            line-height: 1.2;
            border-bottom: 3px solid var(--lime-green);
        }
        
        .models-heading button {
            padding: 10px 20px;
            margin-top: 20px;
            background-color: var(--lime-green);
            color: var(--white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
        }

        .models-heading button:hover {
            background-color: var(--royal-blue);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btnsignup:hover, .btnstt:hover, .btnstd:hover, .contact input.snd:hover {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(0, 119, 182, 0.5);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(0, 119, 182, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(0, 119, 182, 0);
            }
        }
        
        .cube-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            perspective: 800px;
            margin: 20px 0;
        }
        
        .cube {
            display: flex;
            justify-content: center;
            align-items: center;
            transform-style: preserve-3d;
            animation: rotate3d 12s infinite linear;
            width: 150px;  
            height: 150px; 
        }
        
        .cube .box-card {
            width: 100%;
            height: 100%;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 1s ease;
            cursor: pointer;
        }
        
        .box-card .face {
            position: absolute;
            width: 150px;  
            height: 150px; 
            background: linear-gradient(to right, var(--royal-blue), var(--lime-green)); 
            color: var(--light-text-color);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            backface-visibility: hidden;
            border: 1px solid #eee;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            font-size: 1rem; 
            padding: 10px;   
            text-align: center;
        }
        
        .face.front { transform: rotateY(0deg) translateZ(75px); }   
        .face.back { transform: rotateY(180deg) translateZ(75px); }  
        .face.right { transform: rotateY(90deg) translateZ(75px); }  
        .face.left { transform: rotateY(-90deg) translateZ(75px); }  
        .face.top { transform: rotateX(90deg) translateZ(75px); }    
        .face.bottom { transform: rotateX(-90deg) translateZ(75px); }
        
        @keyframes rotate3d {
            0% {
                transform: rotateX(0) rotateY(0);
            }
            25% {
                transform: rotateX(90deg) rotateY(90deg);
            }
            50% {
                transform: rotateX(180deg) rotateY(180deg);
            }
            75% {
                transform: rotateX(270deg) rotateY(270deg);
            }
            100% {
                transform: rotateX(360deg) rotateY(360deg);
            }
        }

        .quick-links-section {
            padding: 20px;
            background: #f5f5f5;
        }

        .quick-links-section .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .quick-links-section .section-heading {
            text-align: center;
            color: var(--royal-blue);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .links-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .link-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            text-align: center;
        }

        .link-card h3 {
            color: var(--royal-blue);
            margin: 0;
            font-size: 1.1rem;
        }

        .link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .map-container {
            width: 100%;
            margin-top: 20px;
        }

        .map-container iframe {
            width: 100%;
            height: 300px;
            border: 0;
        }

        .chat-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0077cc;
            color: white;
            border: none;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            font-size: 28px;
            cursor: pointer;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            z-index: 1000;
        }

        .chat-popup {
            display: none;
            position: fixed;
            bottom: 90px;
            right: 20px;
            width: 300px;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            z-index: 1000;
        }

        .chat-header {
            background: #0077cc;
            color: white;
            padding: 10px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }

        .chat-body {
            max-height: 250px;
            overflow-y: auto;
            padding: 10px;
        }

        .chat-body .message {
            margin-bottom: 10px;
        }

        .chat-body .bot {
            color: #333;
        }

        .chat-body .user {
            text-align: right;
            color: #0077cc;
        }

        .chat-input {
            display: flex;
            padding: 10px;
            border-top: 1px solid #ccc;
        }

        .chat-input input {
            flex: 1;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .chat-input button {
            margin-left: 5px;
            padding: 8px 10px;
            background: #0077cc;
            color: white;
            border: none;
            border-radius: 5px;
        }

        .suggestions {
            display: flex;
            flex-direction: column;
            margin-top: 10px;
        }

        .suggestions button {
            margin: 3px 0;
            background: #f0f0f0;
            border: none;
            padding: 6px;
            text-align: left;
            border-radius: 5px;
            cursor: pointer;
        }
        
        @media (min-width: 576px) {
            .values-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .links-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 768px) {
            .header {
                height: 100px;
            }
            
            .logo {
                font-size: 1.8rem;
            }
            
            .navbar {
                gap: 1.5rem;
            }
            
            .navbar a {
                font-size: 1.1rem;
                padding: 15px;
            }
            
            .btnsignup {
                padding: 10px 20px;
                font-size: 1rem;
            }
            
            .heading {
                font-size: 2rem;
                margin: 60px auto 20px auto;
            }
            
            .bgimg .text {
                font-size: 2.2rem;
            }
            
            .bgimg .btnstt,
            .bgimg .btnstd {
                font-size: 1.1rem;
                padding: 12px 25px;
            }

            #particles-about,
            #particles-research,
            #particles-models {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 0;
            }

            .about-us-section,
            .research-section,
            .models-section {
                position: relative; 
            }

            .about-us-section {
                padding: 4rem 2rem;
            }
            
            .mission-statement {
                padding: 2rem;
                font-size: 1.1rem;
            }
            
            .vision-mission {
                flex-direction: row;
                gap: 20px;
            }
            
            .vm-card {
                min-width: calc(50% - 10px);
            }
            
            .pillars-container {
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .pillar-card {
                min-width: calc(50% - 10px);
                max-width: calc(50% - 10px);
            }
            
            .values-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .contact {
                max-width: 600px;
                padding: 40px;
            }
            
            .models-wrapper {
                flex-direction: row;
                gap: 40px;
                text-align: left;
            }
            
            .models-heading {
                padding: 100px;
                text-align: left;
            }
            
            .models-heading h2 {
                max-width: 250px;
            }
            
            .links-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .follow-wrapper {
                flex-direction: row;
                justify-content: space-between;
                text-align: left;
            }
        }

        @media (min-width: 992px) {
            .vision-mission {
                gap: 30px;
            }
            
            .vm-card {
                min-width: calc(50% - 15px);
            }
            
            .pillars-container {
                gap: 30px;
            }
            
            .pillar-card {
                min-width: calc(33.333% - 20px);
                max-width: calc(33.333% - 20px);
            }
            
            .values-grid {
                grid-template-columns: repeat(5, 1fr);
            }
        }

        @media (max-width: 991px) {
            .navbar {
                display: none;
                flex-direction: column;
                background: var(--royal-blue);
                position: absolute;
                right: 5%;
                top: 80px;
                width: 220px;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            }
            
            .navbar.active {
                display: flex;
            }
            
            .menu-toggle {
                display: block;
            }
        }

        #poster-container {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            padding: 0 20px;
            margin: 0 auto;
            max-width: 1200px;
        }

        .poster-wrapper {
            perspective: 1200px;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 360px;
        }

        
        .poster {
            width: 100%;
            text-align: center;
            border-radius: 20px;
            transform-style: preserve-3d;
            transition: transform 1s ease;
            background: white;
            box-shadow: 0 0 25px rgba(0,0,0,0.1);
            animation: float 3s ease-in-out infinite;
            position: relative;
            overflow: hidden;
        }

        .poster {
    transition: transform 0.6s;
    transform-style: preserve-3d;
}


        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        .poster img {
            width: 100%;
            border-radius: 20px 20px 0 0;
            object-fit: cover;
            background: #fff;
            display: block;
        }

        .poster-desc {
            margin-top: 10px;
            font-size: 1.1em;
            color: #555;
            background: #fafafa;
            padding: 8px;
            border-radius: 0 0 20px 20px;
            box-shadow: inset 0 0 10px rgba(0,0,0,0.05);
        }

        

        .poster-controls {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 15px;
            width: 100%;
        }

        button.nav-btn {
            background: white;
            border: 1px solid #ccc;
            color: #555;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 50%;
            font-size: 24px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            transition: background 0.3s, transform 0.2s;
        }

        button.nav-btn:hover {
            background: #e0e0e0;
            transform: scale(1.1);
        }

        .research-areas-section {
            text-align: center;
            padding: 20px;
            margin-top: 30px;
        }

        .research-areas-section h2 {
            margin-bottom: 20px;
            font-size: 1.4rem;
            border-bottom: 3px solid var(--royal-blue);
            padding-bottom: 10px;
            display: inline-block;
        }

        .research-areas-section p {
            margin: 20px 0;
            line-height: 1.6;
        }

        .research-areas-section button {
            border-radius: 10px;
            background-color: var(--royal-blue);
            padding: 10px 20px;
            border: none;
        }

        .research-areas-section a {
            color: white;
            font-size: 1.1rem;
            text-decoration: none;
        }

        .partners-section {
            padding: 50px 20px;
            text-align: center;
            background: #f9f9f9;
        }
        .featured-highlights {
    padding: 60px 20px;
    background: linear-gradient(to bottom, #f9f9ff 0%, #f0f4ff 100%);
    position: relative;
    overflow: hidden;
}

.flip-card-container {
    display: flex;
    flex-direction: row;
    align-items: flex-start;
    justify-content: center;
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    position: relative;
}

.poster-wrapper {
    position: relative;
    flex: 0 0 45%;
    perspective: 1200px;
    transition: all 0.4s ease;
}

.poster {
    width: 100%;
    height: 400px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
    transition: all 0.4s ease;
    transform-style: preserve-3d;
    position: relative;
}

.poster img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.poster-desc {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
    color: white;
    padding: 20px;
    font-size: 1.1em;
    transform: translateY(100%);
    transition: transform 0.3s ease;
}

.poster:hover .poster-desc {
    transform: translateY(0);
}

.poster:hover img {
    transform: scale(1.05);
}

.info-box-container {
    flex: 0 0 45%;
    position: relative;
}

.info-box {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    opacity: 0;
    visibility: hidden;
    transform: translateX(20px);
    transition: all 0.4s ease;
    z-index: 10;
    max-height: 400px;
    overflow-y: auto;
}

.poster-wrapper:hover {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
}



.poster-controls {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 20px;
    width: 100%;
}

.nav-btn {
    background: white;
    border: none;
    color: var(--royal-blue);
    width: 45px;
    height: 45px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nav-btn:hover {
    background: var(--royal-blue);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 119, 182, 0.3);
}

.research-areas-section {
    text-align: center;
    padding: 30px 20px;
    margin-top: 40px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
}

.research-areas-section h2 {
    margin-bottom: 20px;
    font-size: 1.8em;
    color: var(--royal-blue);
    border-bottom: 3px solid var(--lime-green);
    padding-bottom: 10px;
    display: inline-block;
}

.research-areas-section p {
    margin: 20px 0;
    line-height: 1.6;
    color: #555;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
}

.research-areas-section button {
    border-radius: 50px;
    background: linear-gradient(to right, var(--royal-blue), var(--lime-green));
    padding: 12px 30px;
    border: none;
    color: white;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 5px 15px rgba(0, 119, 182, 0.2);
}

.research-areas-section button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 119, 182, 0.3);
}

.research-areas-section a {
    color: white;
    font-size: 1.1em;
    text-decoration: none;
}

/* Responsive adjustments */
@media (max-width: 991px) {
    .flip-card-container {
        flex-direction: column;
        align-items: center;
    }
    
    .poster-wrapper, .info-box-container {
        flex: 0 0 100%;
        max-width: 100%;
    }

    
    .poster {
        height: 350px;
    }
}

@media (max-width: 575px) {
    .poster {
        height: 300px;
    }
    
    .poster-desc {
        padding: 15px;
        font-size: 1em;
    }
    
    .research-areas-section {
        padding: 20px 15px;
    }
    
    .research-areas-section h2 {
        font-size: 1.5em;
    }
}
        .partners-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            justify-items: center;
            align-items: center;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .partner-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
            height: 150px;
        }

        .partner-card:hover {
            transform: scale(1.05);
        }

        .partner-logo img {
            width: 100%;
            max-height: 100px;
            object-fit: contain;
            display: block;
        }

        
        .profile-container {
            position: relative;
            display: inline-block;
        }
        
        .profile-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid var(--white);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .profile-btn:hover {
            border-color: var(--lime-green);
            transform: scale(1.05);
        }
        
        .profile-btn img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            width: 200px;
            background: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 10px 0;
            z-index: 1000;
            display: none;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        .profile-dropdown.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }
        
        .profile-dropdown a {
            display: block;
            padding: 10px 20px;
            color: var(--dark-bg);
            transition: all 0.3s ease;
        }
        
        .profile-dropdown a:hover {
            background: rgba(0, 119, 182, 0.1);
            color: var(--royal-blue);
        }
        
        .profile-dropdown a i {
            margin-right: 10px;
            color: var(--royal-blue);
        }
        
        .profile-dropdown .divider {
            height: 1px;
            background: #eee;
            margin: 5px 0;
        }
        
        .profile-dropdown .logout {
            color: #e74c3c;
        }
        
        .profile-dropdown .logout i {
            color: #e74c3c;
        }
        
        .profile-dropdown .logout:hover {
            background: rgba(231, 76, 60, 0.1);
        }

        @media (max-width: 575px) {
            .header {
                padding: 10px 15px;
            }
            
            .logo {
                font-size: 1.2rem;
            }
            
            .logo img {
                height: 30px;
            }
            
            .btnsignup {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
            
            .bgimg .text {
                font-size: 1.5rem;
                margin-bottom: 80px;
            }
            
            .bgimg .btnstt,
            .bgimg .btnstd {
                font-size: 0.9rem;
                padding: 8px 15px;
            }
            
            .heading {
                font-size: 1.5rem;
                margin: 30px auto 15px auto;
            }
            
            .mission-statement {
                padding: 1rem;
                font-size: 0.9rem;
            }
            
            .vm-card {
                padding: 1rem;
            }
            
            .vm-icon {
                font-size: 1.5rem;
            }
            
            .vm-card h3 {
                font-size: 1.1rem;
            }
            
            .vm-card p, .vm-card li {
                font-size: 0.85rem;
            }
            
            .strategic-pillars h3,
            .our-values h3 {
                font-size: 1.3rem;
            }
            
            .pillar-header i {
                font-size: 1.5rem;
            }
            
            .pillar-header h4 {
                font-size: 1.1rem;
            }
            
            .pillar-card p {
                font-size: 0.9rem;
            }
            
            .value-item {
                padding: 1rem;
            }
            
            .value-item i {
                font-size: 1.5rem;
            }
            
            .value-item h4 {
                font-size: 1rem;
            }
            
            .value-item p {
                font-size: 0.8rem;
            }
            
            .contact {
                padding: 20px 15px;
            }
            
            .contact h3 {
                font-size: 1.2rem;
            }
            
            .contact input.txt {
                font-size: 0.9rem;
            }
            
            .contact input.snd {
                font-size: 0.9rem;
            }
            
            .follow-wrapper {
                gap: 15px;
            }
            
            .socialcontact a {
                font-size: 1.2rem;
                padding: 6px;
            }
            
            .footer {
                font-size: 0.7rem;
            }
            
            .models-heading h2 {
                font-size: 1.5rem;
            }
            
            .models-heading button {
                font-size: 0.9rem;
                padding: 8px 15px;
            }
            
            .cube {
                width: 120px;
                height: 120px;
            }
            
            .box-card .face {
                width: 120px;
                height: 120px;
                font-size: 0.8rem;
            }
            
            .face.front { transform: rotateY(0deg) translateZ(60px); }
            .face.back { transform: rotateY(180deg) translateZ(60px); }
            .face.right { transform: rotateY(90deg) translateZ(60px); }
            .face.left { transform: rotateY(-90deg) translateZ(60px); }
            .face.top { transform: rotateX(90deg) translateZ(60px); }
            .face.bottom { transform: rotateX(-90deg) translateZ(60px); }
        }
    </style>
</head>
<body>

    <section class="header" id="navbar">
        <a href="#" class="logo"><img src="./bgimgs/aiulogo.png" alt=""> CRIM</a>
        <div class="menu-toggle" id="menu-toggle"><i class='bx bx-menu'></i></div>
        <ul class="navbar" id="navbar-links">
            <li><a href="#hme">Home</a></li>
            <li><a href="#about-us">About Us</a></li>
            <li><a href="#researchareas">Research Areas</a></li>
            <li><a href="#models">Publications</a></li> 
            <li><a href="#contact">Contact us</a></li>
        </ul>
        
        <div class="btn">
            <?php if ($isLoggedIn): ?>
                <div class="profile-container">
                    <div class="profile-btn" id="profileBtn">
                        <img src="<?php echo $userAvatar; ?>" alt="Profile">
                    </div>
                    <div class="profile-dropdown" id="profileDropdown">
                        <ul>
                            <li><a href="./dashboard.php">Your Profile</a></li>
                            
                            <li><a href="?logout=true">Logout</a></li>
                        </ul>
                    </div>
                </div>
            <?php else: ?>
                
                <a href="./signuplogin.php" id="loginButton" class="btnsignup">Register/Login</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="bgimg" id="hme">
        <div><img src="./bgimgs/bg.jpg" alt="" id="bgImage"></div> 
        <div><p class="text">"Fostering Breakthroughs and Driving Impactful Innovation."</p></div>
        <div>
    <a href="#models"><button class="btnstd">Explore Innovations</button></a>
    <a href="<?php echo $isLoggedIn ? './researchpage.php' : './signuplogin.php'; ?>">
        <button class="btnstt">Get Involved</button>
    </a>
</div>
    </section>

    <section class="about-us-section" id="about-us">
        <div id="particles-about"></div>
        <h2 class="heading">About Us</h2>
        <div class="about-us-content">
            <div class="about-text">
                <div class="mission-statement">
                    <p>The Centre for Research and Innovation Management (CRIM) is a department in AIU committed to transforming society through inclusive, sustainable, and purpose-driven innovation. Inspired by the principles of Social Business and the vision of achieving Three Zeros - Zero Poverty, Zero Unemployment, and Zero Carbon Emissions - we serve as a catalyst for change, empowering communities and reshaping economies.</p>
                </div>
                
                <div class="vision-mission">
                    <div class="vm-card">
                        <div class="vm-icon"><i class='bx bxs-bulb'></i></div>
                        <h3>Our Vision</h3>
                        <p>To be a global leader in social innovation, driving systemic change through research, entrepreneurship, and collaboration toward a world free from poverty, unemployment, and environmental degradation.</p>
                    </div>
                    
                    <div class="vm-card">
                        <div class="vm-icon"><i class='bx bxs-rocket'></i></div>
                        <h3>Our Mission</h3>
                        <ul>
                            <li>To promote and support social business models that prioritize human and environmental well-being over profit.</li>
                            <li>To conduct interdisciplinary research that addresses root causes of poverty, joblessness, and climate change.</li>
                            <li>To foster inclusive innovation ecosystems that empower marginalized communities and youth.</li>
                            <li>To collaborate with academia, industry, government, and civil society to scale impactful solutions.</li>
                        </ul>
                    </div>
                </div>
                
                <div class="strategic-pillars">
                    <h3>Our Strategic Pillars</h3>
                    <div class="pillars-container">
                        <div class="pillar-card">
                            <div class="pillar-header">
                                <i class='bx bxs-heart'></i>
                                <h4>Zero Poverty</h4>
                            </div>
                            <p>Research and initiatives focused on financial inclusion, education access, and community empowerment.</p>
                        </div>
                        
                        <div class="pillar-card">
                            <div class="pillar-header">
                                <i class='bx bxs-briefcase'></i>
                                <h4>Zero Unemployment</h4>
                            </div>
                            <p>Programs that promote entrepreneurship, skill development, and job creation through social enterprises.</p>
                        </div>
                        
                        <div class="pillar-card">
                            <div class="pillar-header">
                                <i class='bx bxs-leaf'></i>
                                <h4>Zero Carbon Emissions</h4>
                            </div>
                            <p>Innovations in sustainable development, sustainable business adaptation and management, smart technology and blockchains for sustainability and education for sustainable development.</p>
                        </div>
                    </div>
                </div>
                
                <div class="our-values">
                    <h3>Our Core Values</h3>
                    <div class="values-grid">
                        <div class="value-item">
                            <h4>Empowerment</h4>
                            <p>Enabling individuals and communities to lead change.</p>
                        </div>
                        <div class="value-item">
                            <h4>Sustainability</h4>
                            <p>Committing to long-term environmental and social responsibility.</p>
                        </div>
                        <div class="value-item">
                            <h4>Equity</h4>
                            <p>Ensuring fair access to opportunities and resources.</p>
                        </div>
                        <div class="value-item">
                            <h4>Collaboration</h4>
                            <p>Building bridges across sectors and disciplines.</p>
                        </div>
                        <div class="value-item">
                            <h4>Integrity</h4>
                            <p>Upholding transparency, ethics, and accountability.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="featured-highlights">
    <h2 class="heading">Featured Highlights</h2>
    
    <div class="flip-card-container" id="poster-container">
        <div class="poster-wrapper">
            <div class="poster">
                <img id="poster-img" src="" alt="">
                <div id="poster-desc" class="poster-desc"></div>
            </div>
            
            <div class="poster-controls">
                <button class="nav-btn" id="prevBtn">&#10094;</button>
                <button class="nav-btn" id="nextBtn">&#10095;</button>
            </div>
        </div>
        
        <div class="info-box-container">
            <div id="info-box" class="info-box"></div>
        </div>
        
        <div class="research-areas-section" id="researchareas">
            <h2>Our AIU|CRIM Research Areas</h2>
            <p>Advancing knowledge in Computing through innovative studies, data-driven analysis, and evidence-based approaches to Applications.</p>
            <button>
                <a href="./researchclusters.html" target="_blank">Click Here</a>
            </button>
        </div>
    </div>
</section>

    <section class="models-section" id="models">
        <div id="particles-about"></div>
        <div class="models-wrapper">
            
            <div class="models-heading">
                <h2>Publication Highlights</h2>
                <a href="./researchpage.php" target="_blank"><button>View All Publications>></button></a>
            </div>
            
            <div class="cube-container">
                <div class="cube">
                    <div class="box-card">
                        <div class="face front">Machine Learning</div>
                        <div class="face back">Data Science</div>
                        <div class="face right">Cyber Security</div>
                        <div class="face left">IoT</div>
                        <div class="face top">Bioinformatics</div>
                        <div class="face bottom">Partnerships</div>
                    </div>
                </div>
            </div>
            
            <div class="description">
                <p>
                    Dive into the groundbreaking innovations and impactful projects nurtured by our center.
                </p>
            </div>
        </div>
    </section>

    <section class="partners-section" id="partners">
        <h2 class="heading">Our Partners & Collaborators</h2>
        <div class="partners-container">
            <div class="partner-card">
                <div class="partner-logo">
                    <img src="./unis/logo_uum.png" alt="Universiti Utara Malaysia">
                </div>
                
            </div>
            
            <div class="partner-card">
                <div class="partner-logo">
                    <img src="./unis/usimlogo.png" alt="Universiti Sains Islam Malaysia">
                </div>
                
            </div>
            
            <div class="partner-card">
                <div class="partner-logo">
                    <img src="./unis/umklogo.jpg" alt="Universiti Malaysia Kelantan">
                </div>
                
            </div>
            
            <div class="partner-card">
                <div class="partner-logo">
                    <img src="./unis/unimap.jpeg" alt="Universiti Malaysia Perlis">
                </div>
                
            </div>
            
            <div class="partner-card">
                <div class="partner-logo">
                    <img src="./unis/uokayama.png" alt="Okayama University">
                </div>
                
            </div>
        </div>
    </section>

    <section class="contact" id="contact">
        <form action="mainpage.php" method="POST">
            <h2 class="heading">Get in Touch</h2>
            <br>
            <input type="email" class="txt" name="email" placeholder="Enter your email" required />
            <input type="text" name="subject" class="txt" placeholder="Subject" />
            <input style="height: 100px;" name="message" class="txt" placeholder="Your Message..." required></input>
            <br>
            <input type="submit" name="sendmsg" value="Send Message" class="snd" />
        </form>
    </section>

    <section class="follow">
        <div class="follow-wrapper">
            <h3>Connect with us on</h3>
            
            <div class="socialcontact">
                <a href="#" id="facebook"><i class='bx bxl-facebook'></i></a>
                <a href="#" id="instagram"><i class='bx bxl-instagram'></i></a>
                <a href="#" id="linkedin"><i class='bx bxl-linkedin'></i></a>
            </div>
            
            <div>
                <center><h5 class="heading" style="font-size: 18px; color:white;">Address</h5></center>
                <p>Jln Tun Razak, Bandar Alor Setar, 05200 Alor Setar, Kedah</p>
                <p>Phone: 04-774 7300</p>
                <p>Email: info@aiu.edu.my</p>
            </div>
        </div>
    </section>

    <section id="quick-links" class="quick-links-section">
        <div class="container">
            <h3 class="section-heading">Quick Links</h3>
            <div class="links-grid">
                <a href="./researchclusters.html" class="link-card">
                    <h3>Research Clusters</h3>
                </a>
                <a href="./researchpage.php" class="link-card">
                    <h3>Publications</h3>
                </a>
                <a href="" class="link-card">
                    <h3>Fundings and Opportunities</h3>
                </a>
            </div>
        </div>
    </section>

    <div class="map-container">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.978061939676!2d100.38381680881484!3d6.133649793827545!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x304b5ac489a998b9%3A0x3fa53e13f07fbb01!2sAlbukhary%20International%20University%20(AIU)!5e0!3m2!1sen!2smy!4v1753840392099!5m2!1sen!2smy" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>

    <footer class="footer">
        <p>AIU CRIM | Advancing Research and Driving Innovation for a Better Future.</p>
    </footer>

    
    <button class="chat-btn" onclick="toggleChat()"><i class="fas fa-robot"></i></button>

    <div class="chat-popup" id="chatPopup">
        <div class="chat-header">
            CRIM Chat Assistant
        </div>
        <div class="chat-body" id="chatBody">
            <div class="message bot">Hello! How can I help you today?</div>

            <div class="suggestions">
                <button onclick="sendScripted('How to apply for research grants?')">How to apply for research grants?</button>
                <button onclick="sendScripted('How do i showcase my research?')">How do i showcase my research?</button>
                <button onclick="sendScripted('Who to contact for proposal help?')">Who to contact for proposal help?</button>
            </div>
        </div>
        
    </div>

    <script>
        let scrollPos = window.pageYOffset;

        window.onscroll = function () {
            
            let currentScrollPos = window.pageYOffset;
            if (scrollPos > currentScrollPos) {
                document.getElementById("navbar").style.top = "0";
            } else {
                document.getElementById("navbar").style.top = "-80px";
            }
            scrollPos = currentScrollPos;

            
            const bgImage = document.getElementById('bgImage');
            if (bgImage) { 
                const documentScrollHeight = document.documentElement.scrollHeight - window.innerHeight;
                const scrollPercent = currentScrollPos / documentScrollHeight;
                const scaleValueMain = 1 + (scrollPercent * 0.5);
                const blurValueMain = scrollPercent * 10;
                bgImage.style.transform = `scale(${scaleValueMain})`;
                bgImage.style.filter = `blur(${blurValueMain}px)`;
            }
        };

        document.getElementById("menu-toggle").onclick = function () {
            document.getElementById("navbar-links").classList.toggle("active");
        };

        document.getElementById("loginButton")?.addEventListener("click", function(event) {
            event.preventDefault(); 
            window.location.href = "signuplogin.php"; 
        });

        
        const profileBtn = document.getElementById('profileBtn');
        const profileDropdown = document.getElementById('profileDropdown');
        
        if (profileBtn && profileDropdown) {
            profileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                profileDropdown.classList.toggle('active');
            });
            
            document.addEventListener('click', function(e) {
                if (!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
                    profileDropdown.classList.remove('active');
                }
            });
        }
        
        function toggleChat() {
            const chat = document.getElementById("chatPopup");
            chat.style.display = chat.style.display === "block" ? "none" : "block";
        }

        function sendScripted(userText) {
            const chatBody = document.getElementById("chatBody");

            chatBody.innerHTML += `<div class="message user">${userText}</div>`;

            
            let response = "Sorry, I don't understand that.";

            if (userText.includes("apply for research grants")) {
                response = "You can apply for research grants by visiting the 'Publications' section and be a member of CRIM and submit your project proposal in the dashboard. Make sure you're logged in.";
            } else if (userText.includes("How do i showcase my research?")) {
                response = "After submitting the proposal, wait for CRIM's approval and proceed.";
            } else if (userText.includes("contact")) {
                response = "You can contact Dr. Suraya Hanim Mokhtar for proposal guidance.";
            }

            setTimeout(() => {
                chatBody.innerHTML += `<div class="message bot">${response}</div>`;
                chatBody.scrollTop = chatBody.scrollHeight;
            }, 600);
        }

        function sendMessage() {
        }

        
        document.addEventListener('DOMContentLoaded', function() {
            
            if (document.getElementById('particles-about')) {
                particlesJS('particles-about', {
                    "particles": {
                        "number": {
                            "value": 40,
                            "density": {
                                "enable": true,
                                "value_area": 150
                            }
                        },
                        "color": {
                            "value": ["#32CD32", "#0077B6", "#00BFFF"]
                        },
                        "shape": {
                            "type": "circle",
                            "stroke": {
                                "width": 0,
                                "color": "#000000"
                            },
                            "polygon": {
                                "nb_sides": 5
                            }
                        },
                        "opacity": {
                            "value": 0.3,
                            "random": false,
                            "anim": {
                                "enable": false,
                                "speed": 1,
                                "opacity_min": 0.1,
                                "sync": false
                            }
                        },
                        "size": {
                            "value": 3,
                            "random": true,
                            "anim": {
                                "enable": false,
                                "speed": 40,
                                "size_min": 0.1,
                                "sync": false
                            }
                        },
                        "line_linked": {
                            "enable": true,
                            "distance": 150,
                            "color": "#0077B6",
                            "opacity": 0.2,
                            "width": 1
                        },
                        "move": {
                            "enable": true,
                            "speed": 2,
                            "direction": "none",
                            "random": false,
                            "straight": false,
                            "out_mode": "out",
                            "bounce": false,
                            "attract": {
                                "enable": false,
                                "rotateX": 600,
                                "rotateY": 1200
                            }
                        }
                    },
                    "interactivity": {
                        "detect_on": "canvas",
                        "events": {
                            "onhover": {
                                "enable": true,
                                "mode": "grab"
                            },
                            "onclick": {
                                "enable": true,
                                "mode": "push"
                            },
                            "resize": true
                        },
                        "modes": {
                            "grab": {
                                "distance": 140,
                                "line_linked": {
                                    "opacity": 1
                                }
                            },
                            "bubble": {
                                "distance": 400,
                                "size": 40,
                                "duration": 2,
                                "opacity": 8,
                                "speed": 3
                            },
                            "repulse": {
                                "distance": 200,
                                "duration": 0.4
                            },
                            "push": {
                                "particles_nb": 4
                            },
                            "remove": {
                                "particles_nb": 2
                            }
                        }
                    },
                    "retina_detect": true
                });
            }

            if (window.innerWidth < 768) {
                config.particles.number.value = 20; 
            }
        });

        const posters = [
            { 
                src: "./posters/Poster-Launching AIU Research Grant (Cycle 3)- 6 December 2024.jpeg", 
                desc: "Launching – AIU Research Grants: Cycle 3: 6 December 2024",
                },
            { 
                src: "./posters/Poster-Talk-Prof. Dr. Samsilah-20 June 2025.jpeg", 
                desc: "WORKSHOP-Helix Models in Fostering Impactful Community Engagement and Social Innovation- 13 December 2024",
            },
            { 
                src: "./posters/Poster-Workshop Helix models - AP Dr. Suraya-13 Dec 2024.png", 
                desc: "WORKSHOP-SERIES 1: Effective Academic Writing and Publication Strategies - 20 December 2024",
            },
            { 
                src: "./posters/Poster-Workshop Series 1-Prof. Azam Khan-20 December 2024.jpeg", 
                desc: "WORKSHOP-SERIES 2: Strategies and Tips for Writing Grant Proposals for MoHE’s Fundamental Research Grant Scheme - 22 January 2025",
                },
            { 
                src: "./posters/Poster-Workshop Series 2-AP Dr. Tengku-22 January 2025.jpeg", 
                desc: "AIU Research Grant Giving Ceremony-13 June 2025",
            },
            { 
                src: "./posters/Poster AIU Research Grant Giving Ceremony - 13 June 2025 (1).png", 
                desc: "Talk: The Journey from R&D to Commercialisation-Innovation and Start-up in Academia - 20 June 2025",
            }
        ];

        let current = 0;
        let autoSlide;
        const posterElement = document.querySelector('.poster');
        const posterImg = document.getElementById('poster-img');
        const posterDesc = document.getElementById('poster-desc');
        const infoBox = document.getElementById('info-box');
        const nextBtn = document.getElementById('nextBtn');
        const prevBtn = document.getElementById('prevBtn');

        function updatePoster(index, direction) {
            posterElement.style.transform = `rotateY(${direction === 'next' ? '-' : ''}180deg)`;
            setTimeout(() => {
                posterImg.src = posters[index].src;
                posterDesc.textContent = posters[index].desc;
                infoBox.textContent = posters[index].brief;
                posterElement.style.transform = 'rotateY(0deg)';
            }, 100);
        }

        function startAutoSlide() {
            autoSlide = setInterval(() => {
                current = (current + 1) % posters.length;
                updatePoster(current, 'next');
            }, 3000);
        }

        function stopAutoSlide() {
            clearInterval(autoSlide);
        }

        posterElement.addEventListener('mouseenter', stopAutoSlide);
        posterElement.addEventListener('mouseleave', startAutoSlide);
        nextBtn.addEventListener('mouseenter', stopAutoSlide);
        prevBtn.addEventListener('mouseenter', stopAutoSlide);
        nextBtn.addEventListener('mouseleave', startAutoSlide);
        prevBtn.addEventListener('mouseleave', startAutoSlide);

        nextBtn.addEventListener('click', () => {
            current = (current + 1) % posters.length;
            updatePoster(current, 'next');
        });

        prevBtn.addEventListener('click', () => {
            current = (current - 1 + posters.length) % posters.length;
            updatePoster(current, 'prev');
        });

        updatePoster(current, 'next');
        startAutoSlide();
    </script>

</body>
</html>