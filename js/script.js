const loginForm = document.getElementById('loginForm');

if (loginForm) {
    loginForm.addEventListener('submit', function(event) {
        event.preventDefault();
        
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value; 
        const message = document.getElementById('loginMessage');

        if (username === '' || password === " ") {
            message.textContent = "Please enter your username and password.";
            return;
        }
        // Temporary front end logic
        window.location.href = "dashboard.html";
    });
}

const registerForm = document.getElementById('registerForm');

if (registerForm) {
    registerForm.addEventListener('submit', function(event) {
        event.preventDefault();

      const password = document.getElementById('newPassword').value;
      const confirmPassword = document.getElementById('confirmPassword').value;

      const message = document.getElementById('registerMessage');

      if (password !== confirmPassword) {
          message.textContent = "Passwords do not match.";
          message.className = "error-message";
          return;
      }
      message.textContent = "Account created successfully.";
      message.className = "success-message";

      setTimeout(function() {
          window.location.href = "login.html";
      }, 1000);

     
    });
}
// DAILY CHECK-IN DATE

const dateOutput = document.getElementById("date");

if (dateOutput) {

    const now = new Date();

    const formattedDate = now.toLocaleDateString(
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
            // in the next project phase.
        }
    );

}