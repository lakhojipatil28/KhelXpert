<?php
session_start();
require_once 'connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (isset($_POST['login'])) {
        $enrollmentNo = $_POST['loginEnrollment'];
        $password = $_POST['loginPassword'];

        if ($enrollmentNo === '2201172025' && $password === '12345678') {
            $_SESSION['user_id'] = 'admin';
            $_SESSION['user_name'] = 'Administrator';
            $_SESSION['is_admin'] = true;
            header("Location: admin.php");
            exit();
        }

        $sql = "SELECT * FROM students WHERE enrollment_no = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $enrollmentNo, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['login_error'] = "Invalid enrollment number or password";
        }
        $stmt->close();
    }

    if (isset($_POST['register'])) {
        $name = $_POST['name'];
        $enrollmentNo = $_POST['enrollmentNo'];
        $contactNo = $_POST['contactNo'];
        $studyYear = $_POST['studyYear'];
        $password = $_POST['password'];

        if ($enrollmentNo === '2201172025') {
            $_SESSION['registration_errors'] = ["This enrollment number is reserved for administrative use"];
        } else {
            $checkEnrollment = $conn->prepare("SELECT id FROM students WHERE enrollment_no = ?");
            $checkEnrollment->bind_param("s", $enrollmentNo);
            $checkEnrollment->execute();
            $checkEnrollment->store_result();

            if ($checkEnrollment->num_rows > 0) {
                $_SESSION['registration_errors'] = ["Enrollment number already registered"];
            } else {
                $insertSql = "INSERT INTO students (name, enrollment_no, contact_no, study_year, password) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insertSql);
                $stmt->bind_param("sssss", $name, $enrollmentNo, $contactNo, $studyYear, $password);

                if ($stmt->execute()) {
                    $_SESSION['registration_success'] = "";
                    header("Location: login_registration.php");
                    exit();
                } else {
                    $_SESSION['registration_errors'] = ["Registration failed: " . $stmt->error];
                }
                $stmt->close();
            }
            $checkEnrollment->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SportsPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Project CSS/login_registration.css">
</head>

<body>
    <div class="container">
        <div id="loginForm">
            <div class="form-header">
                <h2>Login to SportPro</h2>
            </div>
            <?php
            if (isset($_SESSION['registration_success'])) {
                echo '<div class="success-message">' . $_SESSION['registration_success'] . '</div>';
                unset($_SESSION['registration_success']);
            }
            ?>
            <form id="login" method="POST" action="">
                <input type="hidden" name="login" value="1">
                <div class="form-group">
                    <label for="loginEnrollment">Enrollment Number</label>
                    <input type="text" id="loginEnrollment" name="loginEnrollment" maxlength="10" required>
                    <div id="loginEnrollmentError" class="error-message">Enrollment number must be exactly 10 digits</div>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="loginPassword" maxlength="8" required>
                    <div id="loginPasswordError" class="error-message">Password must be exactly 8 digits</div>
                </div>
                <?php
                if (isset($_SESSION['login_error'])) {
                    echo '<div class="error-message">' . $_SESSION['login_error'] . '</div>';
                    unset($_SESSION['login_error']);
                }
                ?>
                <button type="submit" class="btn">Login</button>
            </form>
            <div class="toggle-form">
                <p>Don't have an account? <a href="#" id="showRegistration">Register here</a></p>
            </div>
        </div>

        <div id="registrationForm" style="display: none;">
            <div class="form-header">
                <h2>Register for SportPro</h2>
            </div>
            <?php
            if (isset($_SESSION['registration_errors'])) {
                echo '<div class="error-message">';
                foreach ($_SESSION['registration_errors'] as $error) {
                    echo $error . '<br>';
                }
                echo '</div>';
                unset($_SESSION['registration_errors']);
            }
            ?>
            <form id="registration" method="POST" action="">
                <input type="hidden" name="register" value="1">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" required>
                    <div id="nameError" class="error-message">Please enter a valid name</div>
                </div>
                <div class="form-group">
                    <label for="enrollmentNo">Enrollment Number</label>
                    <input type="text" id="enrollmentNo" name="enrollmentNo" maxlength="10" required>
                    <div id="enrollmentNoError" class="error-message">Enrollment number must be exactly 10 digits</div>
                </div>
                <div class="form-group">
                    <label for="contactNo">Contact Number</label>
                    <input type="text" id="contactNo" name="contactNo" maxlength="10" required>
                    <div id="contactNoError" class="error-message">Contact number must be 10 digits</div>
                </div>
                <div class="form-group">
                    <label>Study Year</label>
                    <div class="study-year-container">
                        <div class="study-year-option">
                            <input type="radio" id="firstYear" name="studyYear" value="first" required>
                            <label for="firstYear">First Year</label>
                        </div>
                        <div class="study-year-option">
                            <input type="radio" id="secondYear" name="studyYear" value="second">
                            <label for="secondYear">Second Year</label>
                        </div>
                        <div class="study-year-option">
                            <input type="radio" id="thirdYear" name="studyYear" value="third">
                            <label for="thirdYear">Third Year</label>
                        </div>
                    </div>
                    <div id="studyYearError" class="error-message">Please select a study year</div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" maxlength="8" required>
                    <div id="passwordError" class="error-message">Password must be exactly 8 digits</div>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" maxlength="8" required>
                    <div id="confirmPasswordError" class="error-message">Passwords do not match</div>
                </div>
                <button type="submit" class="btn">Register</button>
            </form>
            <div class="toggle-form">
                <p>Already have an account? <a href="#" id="showLogin">Login here</a></p>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const validateName = (value) => /^[A-Za-z\s]+$/.test(value.trim());
            const validateEnrollment = (value) => /^\d{10}$/.test(value);
            const validateContactNo = (value) => /^\d{10}$/.test(value);
            const validatePassword = (value) => /^\d{8}$/.test(value);


            const loginForm = document.getElementById('login');
            const registrationForm = document.getElementById('registration');
            const loginFormContainer = document.getElementById('loginForm');
            const registrationFormContainer = document.getElementById('registrationForm');
            const showRegistration = document.getElementById('showRegistration');
            const showLogin = document.getElementById('showLogin');

            const nameInput = document.getElementById('name');
            const nameError = document.getElementById('nameError');
            const enrollmentInput = document.getElementById('enrollmentNo');
            const enrollmentError = document.getElementById('enrollmentNoError');
            const contactInput = document.getElementById('contactNo');
            const contactError = document.getElementById('contactNoError');
            const passwordInput = document.getElementById('password');
            const passwordError = document.getElementById('passwordError');
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const confirmPasswordError = document.getElementById('confirmPasswordError');
            const studyYearError = document.getElementById('studyYearError');

            const loginEnrollmentInput = document.getElementById('loginEnrollment');
            const loginEnrollmentError = document.getElementById('loginEnrollmentError');
            const loginPasswordInput = document.getElementById('loginPassword');
            const loginPasswordError = document.getElementById('loginPasswordError');

            function validateInput(input, validationFunc, errorElement) {
                input.addEventListener('input', function() {
                    if (validationFunc(this.value)) {
                        this.classList.remove('invalid-input');
                        this.classList.add('valid-input');
                        errorElement.style.display = 'none';
                    } else {
                        this.classList.remove('valid-input');
                        this.classList.add('invalid-input');
                        errorElement.style.display = 'block';
                    }
                });
            }


            validateInput(nameInput, validateName, nameError);
            validateInput(enrollmentInput, validateEnrollment, enrollmentError);
            validateInput(contactInput, validateContactNo, contactError);
            validateInput(passwordInput, validatePassword, passwordError);
            validateInput(loginEnrollmentInput, validateEnrollment, loginEnrollmentError);
            validateInput(loginPasswordInput, validatePassword, loginPasswordError);


            confirmPasswordInput.addEventListener('input', function() {
                if (this.value === passwordInput.value) {
                    this.classList.remove('invalid-input');
                    this.classList.add('valid-input');
                    confirmPasswordError.style.display = 'none';
                } else {
                    this.classList.remove('valid-input');
                    this.classList.add('invalid-input');
                    confirmPasswordError.style.display = 'block';
                }
            });

            registrationForm.addEventListener('submit', function(e) {
                let isValid = true;

                if (!validateName(nameInput.value)) {
                    nameInput.classList.add('invalid-input');
                    nameError.style.display = 'block';
                    isValid = false;
                }

                if (!validateEnrollment(enrollmentInput.value)) {
                    enrollmentInput.classList.add('invalid-input');
                    enrollmentError.style.display = 'block';
                    isValid = false;
                }


                if (!validateContactNo(contactInput.value)) {
                    contactInput.classList.add('invalid-input');
                    contactError.style.display = 'block';
                    isValid = false;
                }

                if (!validatePassword(passwordInput.value)) {
                    passwordInput.classList.add('invalid-input');
                    passwordError.style.display = 'block';
                    isValid = false;
                }

                if (passwordInput.value !== confirmPasswordInput.value) {
                    confirmPasswordInput.classList.add('invalid-input');
                    confirmPasswordError.style.display = 'block';
                    isValid = false;
                }

                const studyYearSelected = document.querySelector('input[name="studyYear"]:checked');
                if (!studyYearSelected) {
                    studyYearError.style.display = 'block';
                    isValid = false;
                } else {
                    studyYearError.style.display = 'none';
                }

                if (!isValid) {
                    e.preventDefault();
                }
            });

            showRegistration.addEventListener('click', (e) => {
                e.preventDefault();
                loginFormContainer.style.display = 'none';
                registrationFormContainer.style.display = 'block';
            });

            showLogin.addEventListener('click', (e) => {
                e.preventDefault();
                registrationFormContainer.style.display = 'none';
                loginFormContainer.style.display = 'block';
            });
        });
    </script>
</body>

</html>
<?php
$conn->close();
?>