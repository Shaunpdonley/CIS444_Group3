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

// Default the trigger date to today in YYYY-MM-DD format
const paddedMonth = String(now.getMonth() + 1).padStart(2, "0");
const paddedDay = String(day).padStart(2, "0");
var trigger_date = document.getElementById("trigger-date");
trigger_date.value = `${year}-${paddedMonth}-${paddedDay}`;
