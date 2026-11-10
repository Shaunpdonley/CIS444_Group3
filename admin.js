const monthNames = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December"
];

const now = new Date();
const year = now.getFullYear();
const month = monthNames[now.getMonth()];
const day = now.getDate();
const output = document.getElementById("date");
output.textContent = "Welcome! Today is " + month + " " + day + ", " + year + ".";
