<?php
require_once 'connection.php';

function sanitizeInput($conn, $input)
{
    return $conn->real_escape_string(trim($input));
}

function logError($message)
{
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, 'registration_errors.log');
}

function getGameRegistrationCounts($conn)
{
    $branchGameGenderCounts = [];
    $query = "SELECT branch, game, gender, COUNT(*) as count FROM sport_registrations GROUP BY branch, game, gender";
    $result = $conn->query($query);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (!isset($branchGameGenderCounts[$row['branch']])) {
                $branchGameGenderCounts[$row['branch']] = [];
            }
            if (!isset($branchGameGenderCounts[$row['branch']][$row['gender']])) {
                $branchGameGenderCounts[$row['branch']][$row['gender']] = [];
            }
            $branchGameGenderCounts[$row['branch']][$row['gender']][$row['game']] = $row['count'];
        }
    }

    return $branchGameGenderCounts;
}

$gameLimits = [
    'Boy' => [
        'Chess' => 3,
        'Carrom' => 3,
        'Cricket' => 15,
        'Kabaddi' => 8,
        'Volleyball' => 7,
        'Badminton' => 5
    ],
    'Girl' => [
        'Chess' => 3,
        'Carrom' => 3,
        'Cricket' => 15,
        'Kabaddi' => 8,
        'Volleyball' => 7,
        'Badminton' => 5
    ]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    logError("POST Request Received: " . print_r($_POST, true));

    $full_name = sanitizeInput($conn, $_POST['full_name'] ?? '');
    $enrollment_number = sanitizeInput($conn, $_POST['enrollment_number'] ?? '');
    $contact_number = sanitizeInput($conn, $_POST['contact_number'] ?? '');
    $year_of_study = sanitizeInput($conn, $_POST['year_of_study'] ?? '');
    $gender = sanitizeInput($conn, $_POST['gender'] ?? '');
    $branch = sanitizeInput($conn, $_POST['branch'] ?? '');
    $game = sanitizeInput($conn, $_POST['game'] ?? '');


    $errors = [];

    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($enrollment_number)) $errors[] = "Enrollment number is required";
    if (empty($contact_number)) $errors[] = "Contact number is required";
    if (empty($year_of_study)) $errors[] = "Year of study is required";
    if (empty($gender)) $errors[] = "Gender is required";
    if (empty($branch)) $errors[] = "Branch is required";
    if (empty($game)) $errors[] = "Game is required";

    $response = [];

    if (empty($errors)) {
        try {

            $conn->begin_transaction();

            $check_query = "SELECT * FROM sport_registrations WHERE enrollment_number = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("s", $enrollment_number);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $errors[] = "Enrollment number already registered";
                throw new Exception("Duplicate enrollment number");
            }
            $check_stmt->close();

            $branchGameGenderCounts = getGameRegistrationCounts($conn);
            $current_count = $branchGameGenderCounts[$branch][$gender][$game] ?? 0;

            if ($current_count >= $gameLimits[$gender][$game]) {
                $errors[] = "Registration limit for this game has been reached for your branch and gender";
                throw new Exception("Game registration limit reached for branch and gender");
            }

            $stmt = $conn->prepare("INSERT INTO sport_registrations (
                full_name, 
                enrollment_number,
                contact_number, 
                year_of_study, 
                gender, 
                branch, 
                game
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");

            if (!$stmt) {
                logError("Prepare statement failed: " . $conn->error);
                throw new Exception("Prepare statement failed: " . $conn->error);
            }

            $stmt->bind_param(
                "sssssss",
                $full_name,
                $enrollment_number,
                $contact_number,
                $year_of_study,
                $gender,
                $branch,
                $game
            );

            if (!$stmt->execute()) {
                logError("Execute failed: " . $stmt->error);
                throw new Exception("Execute failed: " . $stmt->error);
            }

            $conn->commit();

            $branchGameGenderCounts = getGameRegistrationCounts($conn);
            $remaining_slots = [];

            $branches = ['Computer', 'Civil', 'Electrical', 'Electronics', 'Mechanical', 'Food'];
            $genders = ['Boy', 'Girl'];
            
            foreach ($branches as $branch_name) {
                $remaining_slots[$branch_name] = [];
                foreach ($genders as $gender_type) {
                    $remaining_slots[$branch_name][$gender_type] = [];
                    foreach ($gameLimits[$gender_type] as $game_name => $limit) {
                        $remaining_slots[$branch_name][$gender_type][$game_name] = $limit - ($branchGameGenderCounts[$branch_name][$gender_type][$game_name] ?? 0);
                    }
                }
            }

            $response['status'] = 'success';
            $response['message'] = 'Registration successful!';
            $response['details'] = [
                'Full Name' => $full_name,
                'Enrollment Number' => $enrollment_number,
                'Contact Number' => $contact_number,
                'Year of Study' => $year_of_study,
                'Gender' => $gender,
                'Branch' => $branch,
                'Game' => $game
            ];
            $response['remaining_slots'] = $remaining_slots;

            $stmt->close();

            logError("Successful Registration: $enrollment_number");
        } catch (Exception $e) {

            $conn->rollback();

            $response['status'] = 'error';
            $response['message'] = $e->getMessage();

            logError("Registration Error: " . $e->getMessage());
        }
    } else {

        $response['status'] = 'error';
        $response['message'] = implode(', ', $errors);

        logError("Validation Errors: " . implode(', ', $errors));
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

$branchGameGenderCounts = getGameRegistrationCounts($conn);
$remainingSlots = [];

$branches = ['Computer', 'Civil', 'Electrical', 'Electronics', 'Mechanical', 'Food'];
$genders = ['Boy', 'Girl'];

foreach ($branches as $branch_name) {
    $remainingSlots[$branch_name] = [];
    foreach ($genders as $gender_type) {
        $remainingSlots[$branch_name][$gender_type] = [];
        foreach ($gameLimits[$gender_type] as $game_name => $limit) {
            $remainingSlots[$branch_name][$gender_type][$game_name] = $limit - ($branchGameGenderCounts[$branch_name][$gender_type][$game_name] ?? 0);
        }
    }
}

$user_data = [];
session_start();
if (isset($_SESSION['user_id'])) {
    require_once 'connection.php';
    $userId = $_SESSION['user_id'];
    $query = "SELECT name, enrollment_no, contact_no FROM students WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>SportsPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Project CSS/sport_registration.css">
</head>

<body>
    <div class="registration-container">
        <div class="progress-bar">
            <div class="progress-dot active" data-step="0"></div>
            <div class="progress-dot" data-step="1"></div>
            <div class="progress-dot" data-step="2"></div>
            <div class="progress-dot" data-step="3"></div>
            <div class="progress-dot" data-step="4"></div>
        </div>

        <div class="error-message" id="errorMessage"></div>

        <div id="genderStep" class="step active">
            <h2 class="step-title">Select Your Gender</h2>
            <div class="options-grid">
                <button class="option-btn gender-btn" data-gender="Boy">Boy</button>
                <button class="option-btn gender-btn" data-gender="Girl">Girl</button>
            </div>
        </div>

        <div id="branchStep" class="step">
            <h2 class="step-title">Select Your Branch</h2>
            <div class="options-grid">
                <button class="option-btn branch-btn" data-branch="Computer">Computer</button>
                <button class="option-btn branch-btn" data-branch="Civil">Civil</button>
                <button class="option-btn branch-btn" data-branch="Electrical">Electrical</button>
                <button class="option-btn branch-btn" data-branch="Electronics">Electronics</button>
                <button class="option-btn branch-btn" data-branch="Mechanical">Mechanical</button>
                <button class="option-btn branch-btn" data-branch="Food">Food</button>
            </div>
        </div>

        <div id="gameTypeStep" class="step">
            <h2 class="step-title">Select Game Type</h2>
            <div class="options-grid">
                <button class="option-btn game-type-btn" data-game-type="Indoor">Indoor Games</button>
                <button class="option-btn game-type-btn" data-game-type="Outdoor">Outdoor Games</button>
            </div>
        </div>

        <div id="indoorGameStep" class="step">
            <h2 class="step-title">Indoor Games</h2>
            <div class="options-grid">
                <button class="option-btn game-btn" data-game="Chess" data-limit="3">Chess <span class="game-limit">3</span></button>
                <button class="option-btn game-btn" data-game="Carrom" data-limit="3">Carrom <span class="game-limit">3</span></button>
            </div>
        </div>

        <div id="outdoorGameStep" class="step">
            <h2 class="step-title">Outdoor Games</h2>
            <div class="options-grid">
                <button class="option-btn game-btn" data-game="Cricket" data-limit="15">Cricket <span class="game-limit">15</span></button>
                <button class="option-btn game-btn" data-game="Kabaddi" data-limit="8">Kabaddi <span class="game-limit">8</span></button>
                <button class="option-btn game-btn" data-game="Volleyball" data-limit="7">Volleyball <span class="game-limit">7</span></button>
                <button class="option-btn game-btn" data-game="Badminton" data-limit="5">Badminton <span class="game-limit">5</span></button>
            </div>
        </div>

        <div id="registrationStep" class="step">
            <h2 class="step-title">Registration Form</h2>
            <form class="registration-form" id="registrationForm">
                <input type="text" name="full_name" id="full_name" placeholder="Full Name" value="<?php echo $user_data['name'] ?? ''; ?>" required>
                <input type="text" name="enrollment_number" id="enrollment_number" placeholder="Enrollment Number" value="<?php echo $user_data['enrollment_no'] ?? ''; ?>" required>
                <input type="text" name="contact_number" id="contact_number" placeholder="Contact Number" value="<?php echo $user_data['contact_no'] ?? ''; ?>" required>
                <select name="year_of_study" required>
                    <option value="">Select Year of Study</option>
                    <option value="First Year">First Year</option>
                    <option value="Second Year">Second Year</option>
                    <option value="Third Year">Third Year</option>
                </select>
                <input type="hidden" name="gender" id="selectedGender">
                <input type="hidden" name="branch" id="selectedBranch">
                <input type="hidden" name="game" id="selectedGame">
                <input type="text" id="selectedGameDisplay" readonly placeholder="Selected Game">
                <button type="submit" class="submit-btn">Submit Registration</button>
            </form>
        </div>

        <div class="navigation-btns">
            <button id="prevBtn" class="nav-btn prev-btn" style="display:none;">Previous</button>
            <button id="nextBtn" class="nav-btn next-btn">Next</button>
        </div>
    </div>

    <div id="successModal" class="success-modal">
        <div class="success-modal-content">
            <h2>Registration Successful!</h2>
            <p>You will be redirected to homepage in <span id="countdown">5</span> seconds...</p>
            <div id="registrationDetails" class="success-details"></div>
        </div>
    </div>

    <script>
        class GameRegistrationPortal {
            constructor() {
                this.config = {
                    steps: [
                        'genderStep',
                        'branchStep',
                        'gameTypeStep',
                        'indoorGameStep',
                        'outdoorGameStep',
                        'registrationStep'
                    ],
                    gameLimits: <?php echo json_encode($remainingSlots); ?>
                };

                this.state = {
                    currentStep: 0,
                    selectedData: {},
                    registeredGames: {},
                    remainingLimits: {
                        ...this.config.gameLimits
                    }
                };

                this.initializePortal();
            }

            initializePortal() {
                this.cacheDOM();
                this.bindEvents();
                this.updateProgressBar();
            }

            cacheDOM() {
                this.elements = {
                    progressDots: document.querySelectorAll('.progress-dot'),
                    steps: this.config.steps.map(stepId => document.getElementById(stepId)),
                    nextBtn: document.getElementById('nextBtn'),
                    prevBtn: document.getElementById('prevBtn'),
                    errorMessage: document.getElementById('errorMessage'),

                    registrationForm: document.querySelector('.registration-form'),
                    selectedGameDisplay: document.getElementById('selectedGameDisplay'),
                    successModal: document.getElementById('successModal'),
                    registrationDetails: document.getElementById('registrationDetails'),
                    countdownElement: document.getElementById('countdown'),

                    indoorGameStep: document.getElementById('indoorGameStep'),
                    outdoorGameStep: document.getElementById('outdoorGameStep')
                };

                this.selectionButtons = {
                    gender: document.querySelectorAll('.gender-btn'),
                    branch: document.querySelectorAll('.branch-btn'),
                    gameType: document.querySelectorAll('.game-type-btn'),
                    games: document.querySelectorAll('.game-btn')
                };
            }

            bindEvents() {
                this.elements.progressDots.forEach((dot, index) => {
                    dot.addEventListener('click', () => this.navigateToStep(index));
                });

                this.elements.nextBtn.addEventListener('click', () => this.moveToNextStep());
                this.elements.prevBtn.addEventListener('click', () => this.moveToPreviousStep());

                this.setupSelectionListeners('gender', 'gender');
                this.setupSelectionListeners('branch', 'branch');
                this.setupGameTypeSelectionListeners();
                this.setupGameSelectionListeners();

                this.elements.registrationForm.addEventListener('submit', (e) => this.handleRegistration(e));
            }

            setupSelectionListeners(buttonType, dataKey) {
                this.selectionButtons[buttonType].forEach(btn => {
                    btn.addEventListener('click', () => {
                        this.selectionButtons[buttonType].forEach(b => b.classList.remove('selected'));
                        btn.classList.add('selected');
                        this.state.selectedData[dataKey] = btn.dataset[dataKey];

                        if (dataKey === 'gender' || dataKey === 'branch') {
                            this.updateGameLimits();
                        }
                    });
                });
            }

            setupGameTypeSelectionListeners() {
                this.selectionButtons.gameType.forEach(btn => {
                    btn.addEventListener('click', () => {
                        this.selectionButtons.gameType.forEach(b => b.classList.remove('selected'));
                        btn.classList.add('selected');
                        this.state.selectedData.gameType = btn.dataset.gameType;

                        if (btn.dataset.gameType === 'Indoor') {
                            this.elements.indoorGameStep.classList.add('active');
                            this.elements.outdoorGameStep.classList.remove('active');
                        } else {
                            this.elements.outdoorGameStep.classList.add('active');
                            this.elements.indoorGameStep.classList.remove('active');
                        }

                        this.state.currentStep = 3;
                        this.updateProgressBar();
                        this.updateNavigationButtons();
                    });
                });
            }

            setupGameSelectionListeners() {
                this.selectionButtons.games.forEach(btn => {
                    btn.addEventListener('click', () => {
                        const gameName = btn.dataset.game;
                        const selectedBranch = this.state.selectedData.branch;
                        const selectedGender = this.state.selectedData.gender;

                        if (!selectedBranch) {
                            this.showError('Please select a branch first');
                            return;
                        }

                        if (!selectedGender) {
                            this.showError('Please select your gender first');
                            return;
                        }

                        const gameLimit = this.state.remainingLimits[selectedBranch][selectedGender][gameName];

                        if (gameLimit <= 0) {
                            this.showError(`Sorry, ${gameName} has reached its registration limit for ${selectedGender}s in ${selectedBranch} branch`);
                            return;
                        }

                        this.selectionButtons.games.forEach(b => b.classList.remove('selected'));
                        btn.classList.add('selected');
                        this.state.selectedData.game = gameName;

                        this.state.currentStep = this.config.steps.length - 1;
                        this.showStep(this.state.currentStep);

                        this.elements.selectedGameDisplay.value = `${gameName} (Remaining: ${gameLimit})`;
                    });
                });
            }

            moveToNextStep() {
                const currentStepId = this.config.steps[this.state.currentStep];
                const requiredKeys = {
                    'genderStep': 'gender',
                    'branchStep': 'branch',
                    'gameTypeStep': 'gameType'
                };

                if (requiredKeys[currentStepId] && !this.state.selectedData[requiredKeys[currentStepId]]) {
                    this.showError('Please make a selection before proceeding');
                    return;
                }

                if (this.state.currentStep < this.config.steps.length - 1) {
                    this.state.currentStep++;
                    this.showStep(this.state.currentStep);
                }
            }

            moveToPreviousStep() {
                if (this.state.currentStep > 0) {
                    this.state.currentStep--;
                    this.showStep(this.state.currentStep);
                }
            }

            navigateToStep(stepIndex) {
                if (stepIndex <= this.state.currentStep) {
                    this.state.currentStep = stepIndex;
                    this.showStep(this.state.currentStep);
                }
            }

            showStep(stepIndex) {
                this.elements.steps.forEach(step => step.classList.remove('active'));
                this.elements.steps[stepIndex].classList.add('active');
                this.updateNavigationButtons();
                this.updateProgressBar();
            }

            updateNavigationButtons() {
                this.elements.prevBtn.style.display = this.state.currentStep > 0 ? 'block' : 'none';
                this.elements.nextBtn.textContent =
                    this.state.currentStep === this.config.steps.length - 1 ? 'Submit' : 'Next';
            }

            updateProgressBar() {
                this.elements.progressDots.forEach((dot, index) => {
                    dot.classList.toggle('active', index <= this.state.currentStep);
                });
            }

            updateGameLimits() {
                const selectedBranch = this.state.selectedData.branch;
                const selectedGender = this.state.selectedData.gender;

                if (!selectedBranch || !selectedGender) return;

                this.selectionButtons.games.forEach(btn => {
                    const gameName = btn.dataset.game;
                    const limitSpan = btn.querySelector('.game-limit');
                    const currentLimit = this.state.remainingLimits[selectedBranch][selectedGender][gameName];

                    if (limitSpan) {
                        limitSpan.textContent = currentLimit;
                        btn.disabled = currentLimit <= 0;
                        btn.classList.toggle('disabled', currentLimit <= 0);
                    }
                });
            }

            handleRegistration(e) {
                e.preventDefault();

                const inputs = e.target.querySelectorAll('input[required], select[required]');
                const allFieldsFilled = Array.from(inputs).every(input => input.value.trim() !== '');

                if (!allFieldsFilled) {
                    this.showError('Please fill in all required fields');
                    return;
                }

                if (!this.state.selectedData.game) {
                    this.showError('Please select a game before submitting');
                    return;
                }

                const selectedGame = this.state.selectedData.game;
                const selectedBranch = this.state.selectedData.branch;
                const selectedGender = this.state.selectedData.gender;

                if (this.state.remainingLimits[selectedBranch][selectedGender][selectedGame] > 0) {
                    document.getElementById('selectedGender').value = this.state.selectedData.gender;
                    document.getElementById('selectedBranch').value = this.state.selectedData.branch;
                    document.getElementById('selectedGame').value = this.state.selectedData.game;

                    const formData = new FormData(e.target);

                    fetch('sport_registration.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {

                                if (data.remaining_slots) {
                                    this.state.remainingLimits = data.remaining_slots;
                                    this.updateGameLimits();
                                }

                                const modalContent = document.getElementById('registrationDetails');
                                modalContent.innerHTML = Object.entries(data.details)
                                    .map(([key, value]) => `<p><strong>${key}:</strong> ${value}</p>`)
                                    .join('');

                                document.getElementById('successModal').style.display = 'flex';

                                let timeLeft = 5;
                                const countdownElement = document.getElementById('countdown');
                                const countdownInterval = setInterval(() => {
                                    timeLeft--;
                                    countdownElement.textContent = timeLeft;

                                    if (timeLeft <= 0) {
                                        clearInterval(countdownInterval);
                                        window.location.href = 'index.php';
                                    }
                                }, 1000);
                            } else {
                                this.showError(data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            this.showError('An unexpected error occurred. Please try again.');
                        });
                } else {
                    this.showError(`Game registration limit reached for ${selectedGender}s in ${selectedBranch} branch`);
                }
            }

            showSuccessModalWithCountdown(details) {
                const modalContent = this.elements.registrationDetails;
                const countdownElement = this.elements.countdownElement;
                const successModal = this.elements.successModal;

                modalContent.innerHTML = Object.entries(details)
                    .map(([key, value]) => `<p><strong>${key}:</strong> ${value}</p>`)
                    .join('');

                successModal.style.display = 'flex';

                let timeLeft = 5;
                const countdownInterval = setInterval(() => {
                    timeLeft--;
                    countdownElement.textContent = timeLeft;

                    if (timeLeft <= 0) {
                        clearInterval(countdownInterval);
                        this.redirectToHomepage();
                    }
                }, 1000);
            }

            redirectToHomepage() {
                window.location.href = 'index.php';
            }

            showError(message) {
                this.elements.errorMessage.textContent = message;
                this.elements.errorMessage.style.display = 'block';

                setTimeout(() => {
                    this.elements.errorMessage.style.display = 'none';
                }, 3000);
            }

            resetPortal() {
                this.state = {
                    currentStep: 0,
                    selectedData: {},
                    registeredGames: this.state.registeredGames,
                    remainingLimits: {
                        ...this.config.gameLimits
                    }
                };

                this.elements.steps.forEach(step => step.classList.remove('active'));
                this.elements.steps[0].classList.add('active');
                this.elements.registrationForm.reset();
                this.elements.selectedGameDisplay.value = '';

                Object.values(this.selectionButtons).forEach(buttons =>
                    buttons.forEach(btn => btn.classList.remove('selected'))
                );

                this.updateProgressBar();
                this.updateNavigationButtons();
                this.updateGameLimits();
            }

            closeSuccessModal() {
                this.elements.successModal.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const portal = new GameRegistrationPortal();
            window.closeSuccessModal = () => portal.closeSuccessModal();
        });
    </script>
</body>

</html>