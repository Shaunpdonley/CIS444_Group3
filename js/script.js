// LOGIN FORM

const loginForm = document.getElementById("loginForm");

if (loginForm) {
    loginForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const username = document.getElementById("username").value.trim();
        const password = document.getElementById("password").value.trim();
        const message = document.getElementById("loginMessage");

        if (username === "" || password === "") {
            message.textContent =
                "Please enter your username and password.";

            message.className = "error-message";
            return;
        }

        // Temporary front-end login logic for this phase.
        window.location.href = "dashboard.html";
    });
}


// REGISTER FORM

const registerForm = document.getElementById("registerForm");

if (registerForm) {
    registerForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const password =
            document.getElementById("newPassword").value;

        const confirmPassword =
            document.getElementById("confirmPassword").value;

        const message =
            document.getElementById("registerMessage");

        if (password !== confirmPassword) {
            message.textContent =
                "Passwords do not match.";

            message.className =
                "error-message";

            return;
        }

        message.textContent =
            "Account created successfully.";

        message.className =
            "success-message";

        setTimeout(function () {
            window.location.href =
                "login.html";
        }, 1000);
    });
}


// CURRENT DATE

const dateOutput = document.getElementById("date");

if (dateOutput) {
    const now = new Date();

    const formattedDate =
        now.toLocaleDateString(
            "en-US",
            {
                weekday: "long",
                year: "numeric",
                month: "long",
                day: "numeric"
            }
        );

    dateOutput.textContent =
        "Today is " + formattedDate;
}


// DAILY CHECK-IN FORM

const checkinForm =
    document.getElementById("checkinForm");

if (checkinForm) {
    checkinForm.addEventListener(
        "submit",
        function (event) {
            event.preventDefault();

            const mood =
                document.getElementById("mood").value;

            const craving =
                document.getElementById("craving").value;

            const behavior =
                document.getElementById("behavior").value;

            const message =
                document.getElementById("checkinMessage");

            if (
                mood === "" ||
                craving === "" ||
                behavior === ""
            ) {
                message.textContent =
                    "Please complete all required fields.";

                message.className =
                    "error-message";

                return;
            }

            message.textContent =
                "Check-in saved successfully!";

            message.className =
                "success-message";

            // Database storage will be added
            // during the next project phase.
        }
    );
}


// DEFAULT TRIGGER DATE TO TODAY

const triggerDate =
    document.getElementById("trigger-date");

if (triggerDate) {
    const today = new Date();

    const year =
        today.getFullYear();

    const month =
        String(
            today.getMonth() + 1
        ).padStart(2, "0");

    const day =
        String(
            today.getDate()
        ).padStart(2, "0");

    triggerDate.value =
        `${year}-${month}-${day}`;
}


// ADMIN RESOURCE FORM

const resourceForm =
    document.getElementById("resourceForm");

if (resourceForm) {
    resourceForm.addEventListener(
        "submit",
        function (event) {
            event.preventDefault();

            const message =
                document.getElementById("resourceMessage");

            message.textContent =
                "Resource added successfully!";

            message.className =
                "success-message";
        }
    );
}