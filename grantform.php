<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: signuplogin.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$name = $mykad = $staffId = $position = $otherPosition = $school = $officePhone = $mobilePhone = $email = $qualification = $employment = $contractDate = $appointmentDate = "";
$success_message = $error_message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $name = mysqli_real_escape_string($dbconnection, $_POST['name']);
    $mykad = mysqli_real_escape_string($dbconnection, $_POST['mykad']);
    $staffId = mysqli_real_escape_string($dbconnection, $_POST['staffId']);
    $position = mysqli_real_escape_string($dbconnection, $_POST['position']);
    $otherPosition = isset($_POST['otherPosition']) ? mysqli_real_escape_string($dbconnection, $_POST['otherPosition']) : "";
    $school = mysqli_real_escape_string($dbconnection, $_POST['school']);
    $officePhone = mysqli_real_escape_string($dbconnection, $_POST['officePhone']);
    $mobilePhone = mysqli_real_escape_string($dbconnection, $_POST['mobilePhone']);
    $email = mysqli_real_escape_string($dbconnection, $_POST['email']);
    $qualification = mysqli_real_escape_string($dbconnection, $_POST['qualification']);
    $employment = mysqli_real_escape_string($dbconnection, $_POST['employment']);
    $contractDate = isset($_POST['contractDate']) ? mysqli_real_escape_string($dbconnection, $_POST['contractDate']) : NULL;
    $appointmentDate = mysqli_real_escape_string($dbconnection, $_POST['appointmentDate']);
    
    
    $sql = "INSERT INTO grant_form (user_id, name, mykad_passport_no, staff_id, position, other_position, school_centre, office_phone_no, mobile_phone_no, email, qualification, employment, contract_end_date, appointment_date) 
            VALUES ('$user_id', '$name', '$mykad', '$staffId', '$position', '$otherPosition', '$school', '$officePhone', '$mobilePhone', '$email', '$qualification', '$employment', " . 
            ($contractDate ? "'$contractDate'" : "NULL") . ", '$appointmentDate')";
    
    
    if (mysqli_query($dbconnection, $sql)) {
        $success_message = "Research Grant Application has submitted successfully! Wait for Admin's Approval.";
        
        $name = $mykad = $staffId = $position = $otherPosition = $school = $officePhone = $mobilePhone = $email = $qualification = $employment = $contractDate = $appointmentDate = "";
    } else {
        $error_message = "Error: " . mysqli_error($dbconnection);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Research Grant Application</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7f9;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        
        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            text-align: center;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="date"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .col {
            flex: 1;
            padding: 0 10px;
            min-width: 200px;
        }
        
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 5px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
        }
        
        .checkbox-item input {
            margin-right: 5px;
        }
        
        .divider {
            height: 1px;
            background: #ddd;
            margin: 20px 0;
        }
        
        .required {
            color: #e74c3c;
        }
        
        button {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            display: block;
            margin: 30px auto 0;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #2980b9;
        }
        
        @media (max-width: 600px) {
            .col {
                flex: 100%;
            }
            
            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Research Grant Application Form</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="message success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            
            <div class="section">
                <div class="form-group">
                    <label for="name">1. Name: <span class="required">*</span></label>
                    <input type="text" id="name" name="name" value="<?php echo $name; ?>" required>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label for="mykad">2. Mykad/Passport No: <span class="required">*</span></label>
                            <input type="text" id="mykad" name="mykad" value="<?php echo $mykad; ?>" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label for="staffId">3. Staff ID: <span class="required">*</span></label>
                            <input type="text" id="staffId" name="staffId" value="<?php echo $staffId; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>4. Position: <span class="required">*</span></label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="radio" id="professor" name="position" value="Professor" <?php if($position=="Professor") echo "checked"; ?> required>
                            <label for="professor">Professor</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="radio" id="associateProfessor" name="position" value="Associate Professor" <?php if($position=="Associate Professor") echo "checked"; ?>>
                            <label for="associateProfessor">Associate Professor</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="radio" id="seniorLecturer" name="position" value="Senior Lecturer" <?php if($position=="Senior Lecturer") echo "checked"; ?>>
                            <label for="seniorLecturer">Senior Lecturer</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="radio" id="lecturer" name="position" value="Lecturer" <?php if($position=="Lecturer") echo "checked"; ?>>
                            <label for="lecturer">Lecturer</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="radio" id="otherPosition" name="position" value="Other" <?php if($position=="Other") echo "checked"; ?>>
                            <label for="otherPosition">Others (Please state)</label>
                        </div>
                    </div>
                    <input type="text" id="otherPositionInput" name="otherPosition" value="<?php echo $otherPosition; ?>" style="margin-top: 10px; display: <?php echo ($position=="Other") ? 'block' : 'none'; ?>;" placeholder="Please specify">
                </div>
            </div>
            
            <div class="divider"></div>
            
            
            <div class="section">
                <div class="form-group">
                    <label for="school">5. School/Centre: <span class="required">*</span></label>
                    <input type="text" id="school" name="school" value="<?php echo $school; ?>" required>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label for="officePhone">6. Office Phone No: <span class="required">*</span></label>
                            <input type="tel" id="officePhone" name="officePhone" value="<?php echo $officePhone; ?>" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label for="mobilePhone">7. Mobile Phone No: <span class="required">*</span></label>
                            <input type="tel" id="mobilePhone" name="mobilePhone" value="<?php echo $mobilePhone; ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">8. E-mail Address: <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo $email; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="qualification">9. Academic Qualification/ Highest Professional Qualification: <span class="required">*</span></label>
                    <input type="text" id="qualification" name="qualification" value="<?php echo $qualification; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>10. Employment: <span class="required">*</span></label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="radio" id="permanent" name="employment" value="Permanent" <?php if($employment=="Permanent") echo "checked"; ?> required>
                            <label for="permanent">Permanent</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="radio" id="contract" name="employment" value="Contract" <?php if($employment=="Contract") echo "checked"; ?>>
                            <label for="contract">Contract</label>
                        </div>
                    </div>
                    <input type="date" id="contractDate" name="contractDate" value="<?php echo $contractDate; ?>" style="margin-top: 10px; display: <?php echo ($employment=="Contract") ? 'block' : 'none'; ?>;" placeholder="Contract end date">
                </div>
            </div>
            
            <div class="divider"></div>
            
            
            <div class="section">
                <div class="form-group">
                    <label for="appointmentDate">11. Date of Appointment to Academic Position: <span class="required">*</span></label>
                    <input type="date" id="appointmentDate" name="appointmentDate" value="<?php echo $appointmentDate; ?>" required>
                </div>
            </div>
            
            <button type="submit">Submit Form</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            const positionRadios = document.querySelectorAll('input[name="position"]');
            const otherPositionInput = document.getElementById('otherPositionInput');
            
            positionRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.value === 'Other') {
                        otherPositionInput.style.display = 'block';
                        otherPositionInput.setAttribute('required', 'required');
                    } else {
                        otherPositionInput.style.display = 'none';
                        otherPositionInput.removeAttribute('required');
                    }
                });
            });
            
            const employmentRadios = document.querySelectorAll('input[name="employment"]');
            const contractDateInput = document.getElementById('contractDate');
            
            employmentRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.value === 'Contract') {
                        contractDateInput.style.display = 'block';
                        contractDateInput.setAttribute('required', 'required');
                    } else {
                        contractDateInput.style.display = 'none';
                        contractDateInput.removeAttribute('required');
                    }
                });
            });
        });
    </script>
</body>
</html>